<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Network;
use App\Models\Patient;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AppointmentStatusTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $administrator;
    private User $doctor;
    private Appointment $appointment;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->network = Network::create([
            'name' => 'Test Healthcare Network',
            'slug' => 'test-healthcare-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Test Clinic',
            'slug' => 'test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach (['appointments.view', 'appointments.manage'] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'Clinic Administrator',
            ['appointments.view', 'appointments.manage'],
            'administrator'
        );

        $this->doctor = $this->createClinicUser(
            'Doctor',
            ['appointments.view'],
            'doctor'
        );

        $patient = Patient::create([
            'network_id' => $this->network->id,
            'owner_unit_id' => $this->unit->id,
            'first_name' => 'Test',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        $this->unit->patients()->attach($patient->id, [
            'status' => 'active',
        ]);

        $this->appointment = $this->unit->appointments()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $this->doctor->id,
            'created_by' => $this->administrator->id,
            'starts_at' => now()->addDay()->startOfHour(),
            'ends_at' => now()->addDay()->startOfHour()->addMinutes(30),
            'status' => 'scheduled',
            'appointment_type' => 'Consultation',
        ]);

        $this->appointment->statusHistories()->create([
            'unit_id' => $this->unit->id,
            'from_status' => null,
            'to_status' => 'scheduled',
            'changed_by' => $this->administrator->id,
        ]);
    }

    public function test_clinic_administrator_can_confirm_appointment_and_history_is_recorded(): void
    {
        $this->actingAs($this->administrator)
            ->from(route('clinic.appointments.index', ['unit' => $this->unit->id]))
            ->patch(route('clinic.appointments.status', [
                'unit' => $this->unit->id,
                'appointment' => $this->appointment->id,
            ]), [
                'status' => 'confirmed',
            ])
            ->assertRedirect(route('clinic.appointments.index', ['unit' => $this->unit->id]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('appointments', [
            'id' => $this->appointment->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('appointment_status_histories', [
            'unit_id' => $this->unit->id,
            'appointment_id' => $this->appointment->id,
            'from_status' => 'scheduled',
            'to_status' => 'confirmed',
            'changed_by' => $this->administrator->id,
        ]);
    }

    public function test_invalid_status_transition_is_rejected_without_changing_appointment_or_history(): void
    {
        $this->actingAs($this->administrator)
            ->from(route('clinic.appointments.index', ['unit' => $this->unit->id]))
            ->patch(route('clinic.appointments.status', [
                'unit' => $this->unit->id,
                'appointment' => $this->appointment->id,
            ]), [
                'status' => 'in_consultation',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('appointments', [
            'id' => $this->appointment->id,
            'status' => 'scheduled',
        ]);

        $this->assertDatabaseCount('appointment_status_histories', 1);
    }

    public function test_doctor_cannot_change_appointment_status(): void
    {
        $this->actingAs($this->doctor)
            ->patch(route('clinic.appointments.status', [
                'unit' => $this->unit->id,
                'appointment' => $this->appointment->id,
            ]), [
                'status' => 'confirmed',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('appointments', [
            'id' => $this->appointment->id,
            'status' => 'scheduled',
        ]);

        $this->assertDatabaseCount('appointment_status_histories', 1);
    }

    public function test_user_cannot_update_an_appointment_from_another_clinic(): void
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Clinic',
            'slug' => 'other-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        // Give the same administrator valid membership in the second clinic.
        $otherUnit->users()->attach($this->administrator->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        // Grant appointment-management permission specifically in that clinic.
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($otherUnit->id);

        $otherClinicRole = Role::create([
            'tenant_id' => $otherUnit->id,
            'name' => 'Other Clinic Administrator',
            'guard_name' => 'web',
        ]);

        $otherClinicRole->syncPermissions([
            'appointments.view',
            'appointments.manage',
        ]);

        $this->administrator->assignRole($otherClinicRole);
        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        // Attempt to use the second clinic URL with the first clinic's appointment ID.
        $this->actingAs($this->administrator)
            ->patch(route('clinic.appointments.status', [
                'unit' => $otherUnit->id,
                'appointment' => $this->appointment->id,
            ]), [
                'status' => 'confirmed',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('appointments', [
            'id' => $this->appointment->id,
            'unit_id' => $this->unit->id,
            'status' => 'scheduled',
        ]);

        $this->assertDatabaseCount('appointment_status_histories', 1);
    }

    private function createClinicUser(
        string $roleName,
        array $permissions,
        string $suffix
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@appointment-tests.example.test',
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
}
