<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Network;
use App\Models\Patient;
use App\Models\PatientSurveyInvitation;
use App\Models\PatientSurveyResponse;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientSurveyControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $administrator;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.ensure_pages_exist' => false]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Survey Test Network',
            'slug' => 'survey-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Survey Test Clinic',
            'slug' => 'survey-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach (['crm.view', 'appointments.manage'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser();

        $this->patient = new Patient([
            'first_name' => 'Survey',
            'last_name' => 'Patient',
        ]);

        $this->patient->network_id = $this->network->id;
        $this->patient->owner_unit_id = null;
        $this->patient->status = 'active';
        $this->patient->save();

        $this->unit->patients()->attach($this->patient->id, [
            'status' => 'active',
        ]);
    }

    public function test_completing_appointment_automatically_creates_one_feedback_invitation(): void
    {
        $appointment = $this->createAppointment('in_consultation');

        $this->actingAs($this->administrator)
            ->patch(route('clinic.appointments.status', [
                'unit' => $this->unit->id,
                'appointment' => $appointment->id,
            ]), [
                'status' => 'completed',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'unit_id' => $this->unit->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseCount('patient_survey_invitations', 1);

        $invitation = PatientSurveyInvitation::where(
            'appointment_id',
            $appointment->id
        )->firstOrFail();

        $this->assertSame('pending', $invitation->status);
        $this->assertNotNull($invitation->token);
        $this->assertSame(
            hash('sha256', $invitation->token),
            $invitation->token_hash
        );

        $this->get(route('patient-feedback.show', [
            'token' => $invitation->token,
        ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('PatientFeedback/Show')
                ->where('clinicName', $this->unit->name)
                ->where('status', 'pending')
            );
    }

    public function test_patient_can_submit_one_nps_and_satisfaction_response(): void
    {
        $invitation = $this->createInvitation();

        $url = route('patient-feedback.show', [
            'token' => $invitation->token,
        ]);

        $this->get($url)->assertOk();

        $this->post(route('patient-feedback.submit', [
            'token' => $invitation->token,
        ]), [
            'nps_score' => 10,
            'satisfaction_score' => 5,
            'feedback' => 'Excellent experience.',
        ])
            ->assertRedirect($url);

        $this->assertDatabaseHas('patient_survey_responses', [
            'unit_id' => $this->unit->id,
            'invitation_id' => $invitation->id,
            'patient_id' => $this->patient->id,
            'nps_score' => 10,
            'satisfaction_score' => 5,
        ]);

        $this->assertSame(
            'Excellent experience.',
            $invitation->response()->firstOrFail()->feedback
        );

        $this->assertDatabaseHas('patient_survey_invitations', [
            'id' => $invitation->id,
            'status' => 'responded',
        ]);

        $this->post(route('patient-feedback.submit', [
            'token' => $invitation->token,
        ]), [
            'nps_score' => 10,
            'satisfaction_score' => 5,
        ])->assertStatus(410);

        $this->assertDatabaseCount('patient_survey_responses', 1);
    }

    public function test_survey_dashboard_calculates_nps_and_satisfaction_correctly(): void
    {
        $scores = [
            [10, 5],
            [8, 4],
            [3, 2],
        ];

        foreach ($scores as [$nps, $satisfaction]) {
            $invitation = $this->createInvitation();

            PatientSurveyResponse::create([
                'unit_id' => $this->unit->id,
                'invitation_id' => $invitation->id,
                'patient_id' => $this->patient->id,
                'nps_score' => $nps,
                'satisfaction_score' => $satisfaction,
                'submitted_at' => now(),
            ]);

            $invitation->update([
                'status' => 'responded',
                'responded_at' => now(),
            ]);
        }

        $this->actingAs($this->administrator)
            ->get(route('clinic.crm.surveys.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinic/CRM/Surveys')
                ->where('metrics.total_responses', 3)
                ->where('metrics.promoters', 1)
                ->where('metrics.passives', 1)
                ->where('metrics.detractors', 1)
                ->where('metrics.nps', 0)
                ->where('metrics.average_satisfaction', 3.7)
            );
    }

    public function test_user_without_crm_view_permission_cannot_view_survey_dashboard(): void
    {
        $viewer = User::create([
            'name' => 'Survey Viewer',
            'email' => 'survey-viewer@example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($viewer->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->unit->users()->attach($viewer->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($this->unit->id);

        $role = Role::create([
            'tenant_id' => $this->unit->id,
            'name' => 'Survey No Permission',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions([]);
        $viewer->assignRole($role);

        $registrar->setPermissionsTeamId(null);

        $this->actingAs($viewer)
            ->get(route('clinic.crm.surveys.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertForbidden();
    }

    private function createInvitation(): PatientSurveyInvitation
    {
        $token = bin2hex(random_bytes(32));

        $appointment = $this->createAppointment('completed');

        return PatientSurveyInvitation::create([
            'unit_id' => $this->unit->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'token_hash' => hash('sha256', $token),
            'token' => $token,
            'status' => 'pending',
            'expires_at' => now()->addDays(30),
        ]);
    }

    private function createAppointment(string $status): Appointment
    {
        $start = now('UTC')->subMinutes(45);

        return Appointment::create([
            'unit_id' => $this->unit->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->administrator->id,
            'created_by' => $this->administrator->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addMinutes(30),
            'status' => $status,
        ]);
    }

    private function createClinicUser(): User
    {
        $user = User::create([
            'name' => 'Survey Administrator',
            'email' => 'survey-admin@example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->unit->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($this->unit->id);

        $role = Role::create([
            'tenant_id' => $this->unit->id,
            'name' => 'Survey Clinic Administrator',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions([
            'crm.view',
            'appointments.manage',
        ]);

        $user->assignRole($role);
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);

        return $user;
    }
}
