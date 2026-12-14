<?php

namespace Tests\Feature;

use App\Models\Network;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientConsentControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private Patient $patient;
    private User $administrator;
    private User $receptionist;
    private User $doctor;
    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.ensure_pages_exist' => false]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Consent Controller Test Network',
            'slug' => 'consent-controller-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Consent Controller Test Clinic',
            'slug' => 'consent-controller-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach ([
            'patient_consents.view',
            'patient_consents.manage',
        ] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'Consent Administrator',
            [
                'patient_consents.view',
                'patient_consents.manage',
            ],
            'administrator'
        );

        $this->receptionist = $this->createClinicUser(
            'Consent Receptionist',
            [
                'patient_consents.view',
                'patient_consents.manage',
            ],
            'receptionist'
        );

        $this->doctor = $this->createClinicUser(
            'Consent Doctor',
            ['patient_consents.view'],
            'doctor'
        );

        $this->viewer = $this->createClinicUser(
            'Consent Viewer',
            [],
            'viewer'
        );

        $this->patient = new Patient([
            'first_name' => 'Consent',
            'last_name' => 'Test Patient',
        ]);

        $this->patient->network_id = $this->network->id;
        $this->patient->owner_unit_id = null;
        $this->patient->status = 'active';
        $this->patient->save();

        $this->unit->patients()->attach($this->patient->id, [
            'status' => 'active',
        ]);
    }

    public function test_administrator_can_view_patient_consent_history(): void
    {
        $this->actingAs($this->administrator)
            ->get($this->consentIndexUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinic/Patients/Consents/Index')
                ->where('patient.id', $this->patient->id)
                ->where('canManage', true)
            );
    }

    public function test_receptionist_can_view_and_record_consent(): void
    {
        $this->actingAs($this->receptionist)
            ->get($this->consentIndexUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canManage', true)
            );

        $this->actingAs($this->receptionist)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertRedirect($this->consentIndexUrl())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('patient_consent_events', [
            'unit_id' => $this->unit->id,
            'patient_id' => $this->patient->id,
            'recorded_by' => $this->receptionist->id,
            'action' => 'granted',
        ]);
    }

    public function test_doctor_can_view_consent_history_but_cannot_record_consent(): void
    {
        $this->actingAs($this->doctor)
            ->get($this->consentIndexUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canManage', false)
            );

        $this->actingAs($this->doctor)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertForbidden();

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_user_without_consent_view_permission_cannot_view_history(): void
    {
        $this->actingAs($this->viewer)
            ->get($this->consentIndexUrl())
            ->assertForbidden();
    }

    public function test_user_without_consent_manage_permission_cannot_record_consent(): void
    {
        $this->actingAs($this->viewer)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertForbidden();

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_grant_withdrawal_and_regrant_are_preserved_as_three_events(): void
    {
        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertRedirect($this->consentIndexUrl());

        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData([
                'action' => 'withdrawn',
            ]))
            ->assertRedirect($this->consentIndexUrl());

        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertRedirect($this->consentIndexUrl());

        $this->assertDatabaseCount('patient_consent_events', 3);

        $this->assertSame(
            ['granted', 'withdrawn', 'granted'],
            $this->patient->consentEvents()
                ->orderBy('id')
                ->pluck('action')
                ->all()
        );

        $this->assertDatabaseHas('patient_consent_events', [
            'unit_id' => $this->unit->id,
            'patient_id' => $this->patient->id,
            'recorded_by' => $this->administrator->id,
            'consent_type' => 'treatment',
            'action' => 'withdrawn',
            'policy_version' => '1.0',
        ]);
    }

    public function test_withdrawal_without_previous_grant_is_rejected(): void
    {
        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData([
                'action' => 'withdrawn',
            ]))
            ->assertStatus(422);

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_duplicate_consecutive_grant_is_rejected(): void
    {
        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertRedirect($this->consentIndexUrl());

        $this->actingAs($this->administrator)
            ->post($this->consentStoreUrl(), $this->validConsentData())
            ->assertStatus(422);

        $this->assertDatabaseCount('patient_consent_events', 1);
    }

    public function test_invalid_consent_type_and_action_are_rejected(): void
    {
        $this->actingAs($this->administrator)
            ->from($this->consentIndexUrl())
            ->post($this->consentStoreUrl(), $this->validConsentData([
                'consent_type' => 'unknown_type',
            ]))
            ->assertSessionHasErrors('consent_type');

        $this->actingAs($this->administrator)
            ->from($this->consentIndexUrl())
            ->post($this->consentStoreUrl(), $this->validConsentData([
                'action' => 'approved',
            ]))
            ->assertSessionHasErrors('action');

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_user_cannot_view_another_clinics_patient_consent_history(): void
    {
        $otherUnit = $this->createOtherClinicFor($this->administrator);

        $this->actingAs($this->administrator)
            ->get(route('clinic.patient-consents.index', [
                'unit' => $otherUnit->id,
                'patient' => $this->patient->id,
            ]))
            ->assertNotFound();
    }

    public function test_user_cannot_record_consent_for_another_clinics_patient(): void
    {
        $otherUnit = $this->createOtherClinicFor($this->administrator);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patient-consents.store', [
                'unit' => $otherUnit->id,
                'patient' => $this->patient->id,
            ]), $this->validConsentData())
            ->assertNotFound();

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    public function test_patient_with_inactive_clinic_membership_cannot_access_consent_history(): void
    {
        $inactivePatient = new Patient([
            'first_name' => 'Inactive',
            'last_name' => 'Membership',
        ]);

        $inactivePatient->network_id = $this->network->id;
        $inactivePatient->owner_unit_id = null;
        $inactivePatient->status = 'active';
        $inactivePatient->save();

        $this->unit->patients()->attach($inactivePatient->id, [
            'status' => 'inactive',
        ]);

        $this->assertDatabaseHas('unit_patient', [
            'unit_id' => $this->unit->id,
            'patient_id' => $inactivePatient->id,
            'status' => 'inactive',
        ]);

        // An inactive membership must not appear in the active clinic relationship.
        $this->assertFalse(
            $this->unit->patients()
                ->where('unit_patient.status', 'active')
                ->where('patients.id', $inactivePatient->id)
                ->exists(),
            'An inactive patient membership must not appear in the active clinic patient relationship.'
        );

        $url = route('clinic.patient-consents.index', [
            'unit' => $this->unit->id,
            'patient' => $inactivePatient->id,
        ]);

        $this->actingAs($this->administrator)
            ->get($url)
            ->assertNotFound();

        $this->actingAs($this->administrator)
            ->post(route('clinic.patient-consents.store', [
                'unit' => $this->unit->id,
                'patient' => $inactivePatient->id,
            ]), $this->validConsentData())
            ->assertNotFound();

        $this->assertDatabaseCount('patient_consent_events', 0);
    }

    private function createClinicUser(
        string $roleName,
        array $permissions,
        string $suffix
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@consent-tests.example.test',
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

        return $user;
    }

    private function createOtherClinicFor(User $user): Unit
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Consent Test Clinic',
            'slug' => 'other-consent-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $otherUnit->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($otherUnit->id);

        $role = Role::create([
            'tenant_id' => $otherUnit->id,
            'name' => 'Other Consent Administrator',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions([
            'patient_consents.view',
            'patient_consents.manage',
        ]);

        $user->assignRole($role);
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        return $otherUnit;
    }

    private function validConsentData(array $overrides = []): array
    {
        return array_merge([
            'consent_type' => 'treatment',
            'action' => 'granted',
            'policy_version' => '1.0',
            'notes' => 'Consent test record.',
        ], $overrides);
    }

    private function consentIndexUrl(): string
    {
        return route('clinic.patient-consents.index', [
            'unit' => $this->unit->id,
            'patient' => $this->patient->id,
        ]);
    }

    private function consentStoreUrl(): string
    {
        return route('clinic.patient-consents.store', [
            'unit' => $this->unit->id,
            'patient' => $this->patient->id,
        ]);
    }
}
