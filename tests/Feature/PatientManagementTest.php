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

class PatientManagementTest extends TestCase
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
            'name' => 'Patient Test Network',
            'slug' => 'patient-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Patient Test Clinic',
            'slug' => 'patient-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach ([
            'patients.view',
            'patients.create',
            'patients.update',
        ] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'administrator',
            [
                'patients.view',
                'patients.create',
                'patients.update',
            ]
        );
    }

    public function test_authorized_clinic_user_can_view_patient_list(): void
    {
        $this->actingAs($this->administrator)
            ->get(route('clinic.patients.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk();
    }

    public function test_authorized_clinic_user_can_open_patient_registration_form(): void
    {
        $this->actingAs($this->administrator)
            ->get(route('clinic.patients.create', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk();
    }

    public function test_authorized_clinic_user_can_register_patient(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Test',
                'last_name' => 'Patient',
                'email' => 'test.patient@example.test',
                'phone' => '9876543210',
                'sex' => 'prefer_not_to_say',
            ])
            ->assertRedirect(route('clinic.patients.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertSessionHas('success');

        $patient = Patient::where(
            'email',
            'test.patient@example.test'
        )->firstOrFail();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Test',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('unit_patient', [
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'status' => 'active',
        ]);
    }

    public function test_user_without_patient_create_permission_cannot_register_patient(): void
    {
        $viewer = $this->createClinicUser(
            'viewer',
            ['patients.view']
        );

        $this->actingAs($viewer)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Unauthorized',
                'last_name' => 'Patient',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('patients', [
            'first_name' => 'Unauthorized',
            'last_name' => 'Patient',
        ]);
    }

    public function test_patient_is_not_visible_from_another_clinic_even_when_user_has_access_to_both_clinics(): void
    {
        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Private',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Second Patient Test Clinic',
            'slug' => 'second-patient-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->grantClinicAccess(
            $this->administrator,
            $otherUnit,
            ['patients.view'],
            'Second Clinic Administrator'
        );

        $this->actingAs($this->administrator)
            ->get(route('clinic.patients.show', [
                'unit' => $otherUnit->id,
                'patient' => $patient->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'first_name' => 'Private',
        ]);
    }

    public function test_authorized_clinic_user_can_update_patient(): void
    {
        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Original',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->put(route('clinic.patients.update', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]), [
                'first_name' => 'Updated',
                'last_name' => 'Patient',
                'email' => 'updated.patient@example.test',
            ])
            ->assertRedirect(route('clinic.patients.show', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'first_name' => 'Updated',
            'email' => 'updated.patient@example.test',
        ]);
    }

    public function test_user_without_patient_update_permission_cannot_modify_patient(): void
    {
        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Original',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $viewer = $this->createClinicUser(
            'update-viewer',
            ['patients.view']
        );

        $this->actingAs($viewer)
            ->put(route('clinic.patients.update', [
                'unit' => $this->unit->id,
                'patient' => $patient->id,
            ]), [
                'first_name' => 'Unauthorized Change',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'first_name' => 'Original',
        ]);
    }

    public function test_patient_cannot_be_updated_through_another_clinic_url(): void
    {
        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Original',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Third Patient Test Clinic',
            'slug' => 'third-patient-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->grantClinicAccess(
            $this->administrator,
            $otherUnit,
            ['patients.view', 'patients.update'],
            'Third Clinic Administrator'
        );

        $this->actingAs($this->administrator)
            ->put(route('clinic.patients.update', [
                'unit' => $otherUnit->id,
                'patient' => $patient->id,
            ]), [
                'first_name' => 'Unauthorized Cross Clinic Change',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'first_name' => 'Original',
        ]);
    }

    public function test_registration_warns_when_email_matches_existing_clinic_patient(): void
    {
        $existingPatient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Existing',
            'last_name' => 'Patient',
            'email' => 'shared.patient@example.test',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($existingPatient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'New',
                'last_name' => 'Patient',
                'email' => 'shared.patient@example.test',
            ])
            ->assertSessionHasErrors('duplicate_confirmation');

        $this->assertDatabaseCount('patients', 1);
    }

    public function test_registration_warns_when_phone_matches_existing_clinic_patient(): void
    {
        $existingPatient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Existing',
            'last_name' => 'Patient',
            'phone' => '9876543210',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($existingPatient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Different',
                'last_name' => 'Person',
                'phone' => '9876543210',
            ])
            ->assertSessionHasErrors('duplicate_confirmation');

        $this->assertDatabaseCount('patients', 1);
    }

    public function test_registration_warns_when_name_and_date_of_birth_match(): void
    {
        $existingPatient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Same',
            'last_name' => 'Person',
            'date_of_birth' => '1995-05-10',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($existingPatient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Same',
                'last_name' => 'Person',
                'date_of_birth' => '1995-05-10',
            ])
            ->assertSessionHasErrors('duplicate_confirmation');

        $this->assertDatabaseCount('patients', 1);
    }

    public function test_staff_can_confirm_registration_after_duplicate_warning(): void
    {
        $existingPatient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Existing',
            'last_name' => 'Patient',
            'email' => 'shared.patient@example.test',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($existingPatient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Different',
                'last_name' => 'Person',
                'email' => 'shared.patient@example.test',
                'confirm_duplicate' => '1',
            ])
            ->assertRedirect(route('clinic.patients.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('patients', 2);
    }

    public function test_duplicate_detection_does_not_reveal_patients_from_another_clinic(): void
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Private Duplicate Test Clinic',
            'slug' => 'private-duplicate-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $otherPatient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => null,
            'first_name' => 'Private',
            'last_name' => 'Patient',
            'email' => 'private.patient@example.test',
            'status' => 'active',
        ]);

        $otherUnit->patients()->attach($otherPatient->id, [
            'status' => 'active',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'New',
                'last_name' => 'Patient',
                'email' => 'private.patient@example.test',
            ])
            ->assertRedirect(route('clinic.patients.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('patients', 2);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions
    ): User {
        $user = User::create([
            'name' => ucfirst($suffix),
            'email' => $suffix . '@patient-tests.example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->grantClinicAccess(
            $user,
            $this->unit,
            $permissions,
            ucfirst($suffix) . ' Role'
        );

        return $user;
    }

    private function grantClinicAccess(
        User $user,
        Unit $unit,
        array $permissions,
        string $roleName
    ): void {
        $unit->users()->syncWithoutDetaching([
            $user->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($unit->id);

        $role = Role::create([
            'tenant_id' => $unit->id,
            'name' => $roleName,
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($permissions);
        $user->assignRole($role);

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);
    }
}
