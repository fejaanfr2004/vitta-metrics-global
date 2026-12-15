<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Network;
use App\Models\Patient;
use App\Models\PatientRecallEvent;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientRecallControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Recall Test Network',
            'slug' => 'recall-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Recall Test Clinic',
            'slug' => 'recall-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach (['crm.view', 'crm.manage_recall'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'recall-admin',
            ['crm.view', 'crm.manage_recall'],
            'Recall Clinic Administrator'
        );
    }

    public function test_recall_list_only_includes_inactive_patients_without_upcoming_appointments(): void
    {
        $inactive = $this->createPatient('Inactive Patient');
        $this->createAppointment($inactive, -120, 'completed');

        $recent = $this->createPatient('Recent Patient');
        $this->createAppointment($recent, -20, 'completed');

        $withoutVisits = $this->createPatient('Patient Without Visits');

        $upcoming = $this->createPatient('Upcoming Patient');
        $this->createAppointment($upcoming, -120, 'completed');
        $this->createAppointment($upcoming, 10, 'confirmed');

        $this->actingAs($this->administrator)
            ->get(route('clinic.crm.recall.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinic/CRM/Recall')
                ->has('patients.data', 1)
                ->where('patients.data.0.id', $inactive->id)
            );
    }

    public function test_authorized_user_can_record_patient_outreach(): void
    {
        $patient = $this->createPatient('Outreach Patient');
        $this->createAppointment($patient, 120, 'completed');

        $followUp = now('Asia/Kolkata')->addDays(3)->startOfMinute();

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.recall.outreach.store', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]), [
                'contact_method' => 'phone',
                'outcome' => 'no_answer',
                'notes' => 'No answer. Follow-up planned.',
                'follow_up_at' => $followUp->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $event = PatientRecallEvent::where('unit_id', $this->unit->id)
            ->where('patient_id', $patient->id)
            ->firstOrFail();

        $this->assertSame('phone', $event->contact_method);
        $this->assertSame('no_answer', $event->outcome);
        $this->assertSame(
            'No answer. Follow-up planned.',
            $event->notes
        );
        $this->assertSame(
            $followUp->copy()->utc()->timestamp,
            $event->follow_up_at->timestamp
        );
        $this->assertSame($this->administrator->id, $event->recorded_by);
    }

    public function test_user_without_recall_management_permission_cannot_record_outreach(): void
    {
        $viewer = $this->createClinicUser(
            'recall-viewer',
            ['crm.view'],
            'Recall Viewer'
        );

        $patient = $this->createPatient('Restricted Outreach Patient');

        $this->actingAs($viewer)
            ->post(route('clinic.crm.recall.outreach.store', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]), [
                'contact_method' => 'phone',
                'outcome' => 'no_answer',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('patient_recall_events', 0);
    }

    public function test_patient_from_another_clinic_cannot_receive_outreach(): void
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Recall Clinic',
            'slug' => 'other-recall-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Private',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $otherUnit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.recall.outreach.store', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]), [
                'contact_method' => 'phone',
                'outcome' => 'no_answer',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('patient_recall_events', 0);
    }

    private function createPatient(string $name): Patient
    {
        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => $name,
            'last_name' => 'Test',
            'email' => strtolower(str_replace(' ', '.', $name)) . '@example.test',
            'phone' => '9876543210',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        return $patient;
    }

    private function createAppointment(
        Patient $patient,
        int $daysFromNow,
        string $status
    ): Appointment {
        $startsAt = now('UTC')->addDays($daysFromNow);

        return Appointment::create([
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'doctor_id' => $this->administrator->id,
            'created_by' => $this->administrator->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(30),
            'status' => $status,
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@recall-tests.example.test',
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
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($permissions);
        $user->assignRole($role);

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);

        return $user;
    }
}
