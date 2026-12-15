<?php

namespace Tests\Feature;

use App\Models\Network;
use App\Models\Patient;
use App\Models\PatientConsentEvent;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientMarketingControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.ensure_pages_exist' => false]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Marketing Test Network',
            'slug' => 'marketing-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Marketing Test Clinic',
            'slug' => 'marketing-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach (['crm.view', 'crm.manage_campaigns'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'marketing-admin',
            ['crm.view', 'crm.manage_campaigns'],
            'Marketing Administrator'
        );
    }

    public function test_birthday_list_only_includes_patients_with_current_marketing_consent(): void
    {
        $birthday = now('Asia/Kolkata')->addDays(5)->format('Y-m-d');

        $eligible = $this->createPatient(
            'Eligible Birthday',
            $birthday,
            'eligible@example.test',
            '9000000001'
        );

        $this->recordMarketingConsent($eligible, 'granted');

        $withdrawn = $this->createPatient(
            'Withdrawn Birthday',
            $birthday,
            'withdrawn@example.test',
            '9000000002'
        );

        $this->recordMarketingConsent($withdrawn, 'granted');
        $this->recordMarketingConsent($withdrawn, 'withdrawn');

        $withoutConsent = $this->createPatient(
            'No Consent Birthday',
            $birthday,
            'no-consent@example.test',
            '9000000003'
        );

        $withoutDob = $this->createPatient(
            'No DOB Patient',
            null,
            'no-dob@example.test',
            '9000000004'
        );

        $this->recordMarketingConsent($withoutDob, 'granted');

        $this->actingAs($this->administrator)
            ->get(route('clinic.crm.marketing.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinic/CRM/Campaigns')
                ->has('birthdays', 1)
                ->where('birthdays.0.id', $eligible->id)
            );
    }

    public function test_email_campaign_only_includes_patients_with_latest_marketing_consent_and_email(): void
    {
        $eligible = $this->createPatient(
            'Eligible Email',
            null,
            'eligible-email@example.test',
            '9000000001'
        );
        $this->recordMarketingConsent($eligible, 'granted');

        $withdrawn = $this->createPatient(
            'Withdrawn Email',
            null,
            'withdrawn-email@example.test',
            '9000000002'
        );
        $this->recordMarketingConsent($withdrawn, 'granted');
        $this->recordMarketingConsent($withdrawn, 'withdrawn');

        $noConsent = $this->createPatient(
            'No Consent Email',
            null,
            'no-consent-email@example.test',
            '9000000003'
        );

        $noEmail = $this->createPatient(
            'No Email',
            null,
            null,
            '9000000004'
        );
        $this->recordMarketingConsent($noEmail, 'granted');

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.campaigns.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Test Email Campaign',
                'audience' => 'all_marketing_opted_in',
                'channel' => 'email',
                'subject' => 'Clinic News',
                'message' => 'A test campaign message.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('crm_campaigns', 1);
        $this->assertDatabaseCount('crm_campaign_recipients', 1);

        $this->assertDatabaseHas('crm_campaign_recipients', [
            'unit_id' => $this->unit->id,
            'patient_id' => $eligible->id,
            'delivery_status' => 'pending',
        ]);

        $this->assertDatabaseMissing('crm_campaign_recipients', [
            'patient_id' => $withdrawn->id,
        ]);

        $this->assertDatabaseMissing('crm_campaign_recipients', [
            'patient_id' => $noConsent->id,
        ]);

        $this->assertDatabaseMissing('crm_campaign_recipients', [
            'patient_id' => $noEmail->id,
        ]);
    }

    public function test_birthday_campaign_targets_only_eligible_upcoming_birthdays(): void
    {
        $birthday = now('Asia/Kolkata')->addDays(7)->format('Y-m-d');

        $eligible = $this->createPatient(
            'Birthday Campaign Patient',
            $birthday,
            'birthday@example.test',
            '9000000001'
        );
        $this->recordMarketingConsent($eligible, 'granted');

        $notBirthday = $this->createPatient(
            'Other Date Patient',
            now('Asia/Kolkata')->addDays(60)->format('Y-m-d'),
            'other-date@example.test',
            '9000000002'
        );
        $this->recordMarketingConsent($notBirthday, 'granted');

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.campaigns.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Birthday Campaign',
                'audience' => 'upcoming_birthdays',
                'channel' => 'sms',
                'message' => 'Happy birthday from our clinic!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('crm_campaign_recipients', [
            'unit_id' => $this->unit->id,
            'patient_id' => $eligible->id,
        ]);

        $this->assertDatabaseMissing('crm_campaign_recipients', [
            'patient_id' => $notBirthday->id,
        ]);
    }

    public function test_user_without_campaign_permission_cannot_create_campaign(): void
    {
        $viewer = $this->createClinicUser(
            'marketing-viewer',
            ['crm.view'],
            'Marketing Viewer'
        );

        $this->actingAs($viewer)
            ->post(route('clinic.crm.marketing.campaigns.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Unauthorized Campaign',
                'audience' => 'all_marketing_opted_in',
                'channel' => 'email',
                'subject' => 'Test',
                'message' => 'Test message',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('crm_campaigns', 0);
    }

    public function test_patient_from_another_clinic_is_not_added_to_campaign(): void
    {
        $localPatient = $this->createPatient(
            'Local Patient',
            null,
            'local@example.test',
            '9000000001'
        );
        $this->recordMarketingConsent($localPatient, 'granted');

        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Marketing Clinic',
            'slug' => 'other-marketing-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        $otherPatient = new Patient([
            'first_name' => 'Other Clinic',
            'last_name' => 'Patient',
            'email' => 'other@example.test',
            'phone' => '9000000002',
        ]);
        $otherPatient->network_id = $this->network->id;
        $otherPatient->owner_unit_id = null;
        $otherPatient->status = 'active';
        $otherPatient->save();

        $otherUnit->patients()->attach($otherPatient->id, [
            'status' => 'active',
        ]);

        PatientConsentEvent::create([
            'unit_id' => $otherUnit->id,
            'patient_id' => $otherPatient->id,
            'consent_type' => 'marketing',
            'action' => 'granted',
            'policy_version' => '1.0',
            'recorded_by' => $this->administrator->id,
            'occurred_at' => now(),
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.campaigns.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Local Campaign',
                'audience' => 'all_marketing_opted_in',
                'channel' => 'email',
                'subject' => 'Local',
                'message' => 'Local message',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('crm_campaign_recipients', 1);

        $this->assertDatabaseHas('crm_campaign_recipients', [
            'unit_id' => $this->unit->id,
            'patient_id' => $localPatient->id,
        ]);

        $this->assertDatabaseMissing('crm_campaign_recipients', [
            'patient_id' => $otherPatient->id,
        ]);
    }

    private function createPatient(
        string $name,
        ?string $dateOfBirth,
        ?string $email,
        ?string $phone
    ): Patient {
        $patient = new Patient([
            'first_name' => $name,
            'last_name' => 'Test',
            'date_of_birth' => $dateOfBirth,
            'email' => $email,
            'phone' => $phone,
        ]);

        $patient->network_id = $this->network->id;
        $patient->owner_unit_id = null;
        $patient->status = 'active';
        $patient->save();

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        return $patient;
    }

    private function recordMarketingConsent(
        Patient $patient,
        string $action
    ): void {
        PatientConsentEvent::create([
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'consent_type' => 'marketing',
            'action' => $action,
            'policy_version' => '1.0',
            'recorded_by' => $this->administrator->id,
            'occurred_at' => now()->addSeconds(
                PatientConsentEvent::where('unit_id', $this->unit->id)
                    ->where('patient_id', $patient->id)
                    ->count()
            ),
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@marketing-tests.example.test',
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
