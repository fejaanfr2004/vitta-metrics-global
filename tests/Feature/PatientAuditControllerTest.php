<?php

namespace Tests\Feature;

use App\Models\Network;
use App\Models\Patient;
use App\Models\PatientAuditEvent;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PatientAuditControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private Patient $patient;
    private User $administrator;
    private User $doctor;
    private User $receptionist;

    protected function setUp(): void
    {
        parent::setUp();

        config(['inertia.testing.ensure_pages_exist' => false]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Audit Test Network',
            'slug' => 'audit-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Audit Test Clinic',
            'slug' => 'audit-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        foreach ([
            'patients.view',
            'patients.create',
            'patients.update',
            'patient_audit.view',
        ] as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'Audit Administrator',
            [
                'patients.view',
                'patients.create',
                'patients.update',
                'patient_audit.view',
            ],
            'administrator'
        );

        $this->doctor = $this->createClinicUser(
            'Audit Doctor',
            ['patients.view'],
            'doctor'
        );

        $this->receptionist = $this->createClinicUser(
            'Audit Receptionist',
            ['patients.view'],
            'receptionist'
        );

        $this->patient = new Patient([
            'first_name' => 'Audit',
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

    public function test_patient_registration_creates_privacy_safe_audit_event(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.patients.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'New',
                'last_name' => 'Audit Patient',
                'email' => 'private.audit@example.test',
                'phone' => '9876543210',
                'sex' => 'prefer_not_to_say',
            ])
            ->assertRedirect(route('clinic.patients.index', [
                'unit' => $this->unit->id,
            ]));

        $patient = Patient::where(
            'email',
            'private.audit@example.test'
        )->firstOrFail();

        $event = PatientAuditEvent::where('patient_id', $patient->id)
            ->firstOrFail();

        $this->assertSame($this->unit->id, $event->unit_id);
        $this->assertSame($this->administrator->id, $event->recorded_by);
        $this->assertSame('created', $event->action);

        $this->assertSame([
            'first_name',
            'last_name',
            'sex',
            'email',
            'phone',
        ], $event->changed_fields);

        $this->assertDatabaseHas('patient_audit_events', [
            'id' => $event->id,
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'created',
        ]);

        $this->assertStringNotContainsString(
            'private.audit@example.test',
            json_encode($event->getAttributes())
        );

        $this->assertStringNotContainsString(
            '9876543210',
            json_encode($event->getAttributes())
        );
    }

    public function test_patient_update_records_only_changed_field_names(): void
    {
        $this->actingAs($this->administrator)
            ->put($this->patientUpdateUrl(), [
                'first_name' => 'Updated',
                'last_name' => 'Test Patient',
                'email' => 'updated.audit@example.test',
            ])
            ->assertRedirect(route('clinic.patients.show', [
                'unit' => $this->unit->id,
                'patient' => $this->patient->id,
            ]));

        $event = PatientAuditEvent::where(
            'patient_id',
            $this->patient->id
        )->firstOrFail();

        $this->assertSame('updated', $event->action);
        $this->assertSame($this->unit->id, $event->unit_id);
        $this->assertSame($this->administrator->id, $event->recorded_by);
        $this->assertSame(['first_name', 'email'], $event->changed_fields);

        $this->assertStringNotContainsString(
            'updated.audit@example.test',
            json_encode($event->getAttributes())
        );
    }

    public function test_unchanged_patient_update_does_not_create_an_audit_event(): void
    {
        $this->actingAs($this->administrator)
            ->put($this->patientUpdateUrl(), [
                'first_name' => 'Audit',
                'last_name' => 'Test Patient',
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('patient_audit_events', 0);
    }

    public function test_administrator_can_view_patient_audit_history(): void
    {
        $this->createAuditEvent();

        $this->actingAs($this->administrator)
            ->get($this->auditIndexUrl())
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clinic/Patients/AuditHistory/Index')
                ->where('patient.id', $this->patient->id)
                ->has('events.data', 1)
                ->where('events.data.0.action', 'updated')
                ->where('events.data.0.recorded_by', $this->administrator->name)
                ->where('events.data.0.changed_fields.0', 'email')
            );
    }

    public function test_doctor_cannot_view_patient_audit_history(): void
    {
        $this->actingAs($this->doctor)
            ->get($this->auditIndexUrl())
            ->assertForbidden();
    }

    public function test_receptionist_cannot_view_patient_audit_history(): void
    {
        $this->actingAs($this->receptionist)
            ->get($this->auditIndexUrl())
            ->assertForbidden();
    }

    public function test_user_cannot_view_another_clinics_patient_audit_history(): void
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Audit Clinic',
            'slug' => 'other-audit-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        $otherUnit->users()->attach($this->administrator->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($otherUnit->id);

        $role = Role::create([
            'tenant_id' => $otherUnit->id,
            'name' => 'Other Audit Administrator',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions([
            'patient_audit.view',
        ]);

        $this->administrator->assignRole($role);
        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);

        $this->actingAs($this->administrator)
            ->get(route('clinic.patient-audit.index', [
                'unit' => $otherUnit->id,
                'patient' => $this->patient->id,
            ]))
            ->assertNotFound();
    }

    public function test_patient_with_inactive_clinic_membership_cannot_access_audit_history(): void
    {
        $inactivePatient = new Patient([
            'first_name' => 'Inactive',
            'last_name' => 'Audit Patient',
        ]);

        $inactivePatient->network_id = $this->network->id;
        $inactivePatient->owner_unit_id = null;
        $inactivePatient->status = 'active';
        $inactivePatient->save();

        $this->unit->patients()->attach($inactivePatient->id, [
            'status' => 'inactive',
        ]);

        $this->actingAs($this->administrator)
            ->get(route('clinic.patient-audit.index', [
                'unit' => $this->unit->id,
                'patient' => $inactivePatient->id,
            ]))
            ->assertNotFound();
    }

    private function createClinicUser(
        string $name,
        array $permissions,
        string $suffix
    ): User {
        $user = User::create([
            'name' => $name,
            'email' => $suffix . '@audit-tests.example.test',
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
            'name' => $name . ' Role',
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($permissions);
        $user->assignRole($role);

        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);

        return $user;
    }

    private function createAuditEvent(): PatientAuditEvent
    {
        return PatientAuditEvent::create([
            'unit_id' => $this->unit->id,
            'patient_id' => $this->patient->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'updated',
            'changed_fields' => ['email', 'phone'],
            'occurred_at' => now()->utc(),
        ]);
    }

    private function patientUpdateUrl(): string
    {
        return route('clinic.patients.update', [
            'unit' => $this->unit->id,
            'patient' => $this->patient->id,
        ]);
    }

    private function auditIndexUrl(): string
    {
        return route('clinic.patient-audit.index', [
            'unit' => $this->unit->id,
            'patient' => $this->patient->id,
        ]);
    }
}
