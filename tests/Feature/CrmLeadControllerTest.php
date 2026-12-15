<?php

namespace Tests\Feature;

use App\Models\CrmLead;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CrmLeadControllerTest extends TestCase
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
            'name' => 'CRM Test Network',
            'slug' => 'crm-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'CRM Test Clinic',
            'slug' => 'crm-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $permissions = [
            'crm.view',
            'crm.create',
            'crm.update',
            'crm.assign',
            'crm.manage_tags',
            'crm.manage_activities',
            'crm.convert',
            'crm.delete',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'crm-administrator',
            $permissions,
            'CRM Clinic Administrator'
        );
    }

    public function test_authorized_user_can_create_lead_and_initial_stage_history(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.leads.store', [
                'unit' => $this->unit->id,
            ]), [
                'first_name' => 'Aarav',
                'last_name' => 'Sharma',
                'email' => 'aarav@example.test',
                'phone' => '9876543210',
                'source' => 'Website',
                'source_details' => 'Website enquiry',
                'notes' => 'Requested a consultation.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $lead = CrmLead::where('unit_id', $this->unit->id)
            ->where('email', 'aarav@example.test')
            ->firstOrFail();

        $this->assertSame('new_lead', $lead->stage);
        $this->assertSame($this->administrator->id, $lead->created_by);

        $this->assertDatabaseHas('crm_lead_stage_histories', [
            'unit_id' => $this->unit->id,
            'crm_lead_id' => $lead->id,
            'changed_by' => $this->administrator->id,
            'from_stage' => null,
            'to_stage' => 'new_lead',
        ]);
    }

    public function test_user_without_crm_view_permission_cannot_open_crm(): void
    {
        $viewer = $this->createClinicUser(
            'crm-no-permission',
            [],
            'CRM No Permission Role'
        );

        $this->actingAs($viewer)
            ->get(route('clinic.crm.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertForbidden();
    }

    public function test_stage_change_updates_lead_and_records_history(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Mira',
            'last_name' => 'Patel',
            'email' => 'mira@example.test',
            'stage' => CrmLead::STAGE_NEW,
        ]);

        $lead->stageHistories()->create([
            'unit_id' => $this->unit->id,
            'changed_by' => $this->administrator->id,
            'from_stage' => null,
            'to_stage' => CrmLead::STAGE_NEW,
            'changed_at' => now()->utc(),
        ]);

        $this->actingAs($this->administrator)
            ->patch(route('clinic.crm.leads.stage', [
                'unit' => $this->unit->id,
                'lead' => $lead->id,
            ]), [
                'stage' => 'contacted',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('crm_leads', [
            'id' => $lead->id,
            'unit_id' => $this->unit->id,
            'stage' => 'contacted',
        ]);

        $this->assertDatabaseHas('crm_lead_stage_histories', [
            'unit_id' => $this->unit->id,
            'crm_lead_id' => $lead->id,
            'from_stage' => 'new_lead',
            'to_stage' => 'contacted',
            'changed_by' => $this->administrator->id,
        ]);

        $this->assertNotNull($lead->fresh()->last_contacted_at);
    }

    public function test_lead_cannot_be_accessed_through_another_clinic(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Private',
            'last_name' => 'Lead',
            'email' => 'private@example.test',
            'stage' => CrmLead::STAGE_NEW,
        ]);

        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other CRM Clinic',
            'slug' => 'other-crm-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->grantClinicAccess(
            $this->administrator,
            $otherUnit,
            ['crm.view', 'crm.update'],
            'Other CRM Administrator'
        );

        $this->actingAs($this->administrator)
            ->put(route('clinic.crm.leads.update', [
                'unit' => $otherUnit->id,
                'lead' => $lead->id,
            ]), [
                'first_name' => 'Unauthorized Change',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('crm_leads', [
            'id' => $lead->id,
            'unit_id' => $this->unit->id,
            'first_name' => 'Private',
        ]);
    }

    public function test_authorized_user_can_convert_lead_into_patient(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Riya',
            'last_name' => 'Verma',
            'email' => 'riya@example.test',
            'phone' => '9876501234',
            'source' => 'Referral',
            'stage' => CrmLead::STAGE_INTERESTED,
        ]);

        $response = $this->actingAs($this->administrator)
            ->post(route('clinic.crm.leads.convert', [
                'unit' => $this->unit->id,
                'lead' => $lead->id,
            ]), [
                'create_patient' => true,
            ]);

        $patient = \App\Models\Patient::where(
            'email',
            'riya@example.test'
        )->firstOrFail();

        $response->assertRedirect(route('clinic.patients.show', [
            'unit' => $this->unit->id,
            'patient' => $patient->id,
        ]));

        $this->assertDatabaseHas('unit_patient', [
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('crm_leads', [
            'id' => $lead->id,
            'unit_id' => $this->unit->id,
            'converted_patient_id' => $patient->id,
            'stage' => 'converted',
            'source' => 'Referral',
        ]);

        $this->assertDatabaseHas('crm_lead_stage_histories', [
            'unit_id' => $this->unit->id,
            'crm_lead_id' => $lead->id,
            'from_stage' => 'interested',
            'to_stage' => 'converted',
        ]);

        $this->assertDatabaseHas('patient_audit_events', [
            'unit_id' => $this->unit->id,
            'patient_id' => $patient->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'created',
        ]);
    }

    public function test_authorized_administrator_can_soft_delete_lead_and_preserve_stage_history(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Delete',
            'last_name' => 'Preserve History',
            'email' => 'preserve-history@example.test',
            'stage' => CrmLead::STAGE_NEW,
        ]);

        $lead->stageHistories()->create([
            'unit_id' => $this->unit->id,
            'changed_by' => $this->administrator->id,
            'from_stage' => null,
            'to_stage' => CrmLead::STAGE_NEW,
            'changed_at' => now()->utc(),
        ]);

        $this->actingAs($this->administrator)
            ->delete(route('clinic.crm.leads.destroy', [
                'unit' => $this->unit->id,
                'lead' => $lead->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('crm_leads', [
            'id' => $lead->id,
            'unit_id' => $this->unit->id,
        ]);

        $this->assertDatabaseHas('crm_lead_stage_histories', [
            'unit_id' => $this->unit->id,
            'crm_lead_id' => $lead->id,
            'to_stage' => CrmLead::STAGE_NEW,
        ]);

        $this->assertNull(CrmLead::find($lead->id));
    }

    public function test_user_without_crm_delete_permission_cannot_delete_lead(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Protected',
            'last_name' => 'Lead',
            'stage' => CrmLead::STAGE_NEW,
        ]);

        $user = $this->createClinicUser(
            'crm-delete-denied',
            ['crm.view'],
            'CRM Delete Denied Role'
        );

        $this->actingAs($user)
            ->delete(route('clinic.crm.leads.destroy', [
                'unit' => $this->unit->id,
                'lead' => $lead->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseHas('crm_leads', [
            'id' => $lead->id,
            'deleted_at' => null,
        ]);
    }

    public function test_converted_lead_cannot_be_deleted(): void
    {
        $lead = $this->unit->crmLeads()->create([
            'created_by' => $this->administrator->id,
            'first_name' => 'Converted',
            'last_name' => 'Patient Lead',
            'stage' => CrmLead::STAGE_CONVERTED,
        ]);

        $this->actingAs($this->administrator)
            ->delete(route('clinic.crm.leads.destroy', [
                'unit' => $this->unit->id,
                'lead' => $lead->id,
            ]))
            ->assertStatus(422);

        $this->assertDatabaseHas('crm_leads', [
            'id' => $lead->id,
            'deleted_at' => null,
            'stage' => CrmLead::STAGE_CONVERTED,
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@crm-tests.example.test',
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
            $roleName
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
