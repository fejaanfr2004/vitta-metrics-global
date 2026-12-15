<?php

namespace Tests\Feature;

use App\Models\CrmCampaign;
use App\Models\CrmLead;
use App\Models\CrmMarketingExpense;
use App\Models\CrmMarketingRevenue;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MarketingPerformanceControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private User $administrator;
    private CrmCampaign $campaign;

    protected function setUp(): void
    {
        parent::setUp();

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

        $permissions = [
            'crm.view',
            'crm.create',
            'crm.manage_marketing_spend',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'marketing-admin',
            $permissions,
            'Marketing Clinic Administrator'
        );

        $this->campaign = $this->unit->crmCampaigns()->create([
            'created_by' => $this->administrator->id,
            'name' => 'Winter Patient Campaign',
            'audience' => 'all_eligible',
            'channel' => 'email',
            'subject' => 'Winter health check',
            'message' => 'Book your winter health check.',
            'status' => 'draft',
        ]);
    }

    public function test_dashboard_calculates_campaign_leads_cac_and_roi(): void
    {
        $this->unit->crmLeads()->create([
            'crm_campaign_id' => $this->campaign->id,
            'created_by' => $this->administrator->id,
            'first_name' => 'Aarav',
            'last_name' => 'Sharma',
            'email' => 'aarav-marketing@example.test',
            'source' => 'Email Campaign',
            'stage' => CrmLead::STAGE_CONVERTED,
        ]);

        $this->unit->crmLeads()->create([
            'crm_campaign_id' => $this->campaign->id,
            'created_by' => $this->administrator->id,
            'first_name' => 'Mira',
            'last_name' => 'Patel',
            'email' => 'mira-marketing@example.test',
            'source' => 'Email Campaign',
            'stage' => CrmLead::STAGE_NEW,
        ]);

        CrmMarketingExpense::create([
            'unit_id' => $this->unit->id,
            'crm_campaign_id' => $this->campaign->id,
            'amount' => 200,
            'currency' => 'INR',
            'spent_on' => '2026-12-10',
            'recorded_by' => $this->administrator->id,
        ]);

        CrmMarketingRevenue::create([
            'unit_id' => $this->unit->id,
            'crm_campaign_id' => $this->campaign->id,
            'amount' => 500,
            'currency' => 'INR',
            'received_on' => '2026-12-12',
            'recorded_by' => $this->administrator->id,
        ]);

        $this->actingAs($this->administrator)
            ->get(route('clinic.crm.marketing.performance', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/CRM/MarketingPerformance')
                ->where('performance.0.lead_count', 2)
                ->where('performance.0.converted_count', 1)
                ->where('performance.0.financials.0.currency', 'INR')
                ->where('performance.0.financials.0.spend', 200)
                ->where('performance.0.financials.0.revenue', 500)
                ->where('performance.0.financials.0.cac', 200)
                ->where('performance.0.financials.0.roi', 150)
            );
    }

    public function test_administrator_can_record_campaign_expense_and_revenue(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.expenses.store', [
                'unit' => $this->unit->id,
            ]), [
                'crm_campaign_id' => $this->campaign->id,
                'amount' => 1250,
                'currency' => 'INR',
                'spent_on' => '2026-12-14',
                'notes' => 'Online advertising expense',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('crm_marketing_expenses', [
            'unit_id' => $this->unit->id,
            'crm_campaign_id' => $this->campaign->id,
            'amount' => '1250.00',
            'currency' => 'INR',
            'recorded_by' => $this->administrator->id,
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.revenues.store', [
                'unit' => $this->unit->id,
            ]), [
                'crm_campaign_id' => $this->campaign->id,
                'amount' => 4500,
                'currency' => 'INR',
                'received_on' => '2026-12-15',
                'notes' => 'Manually attributed campaign revenue',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('crm_marketing_revenues', [
            'unit_id' => $this->unit->id,
            'crm_campaign_id' => $this->campaign->id,
            'amount' => '4500.00',
            'currency' => 'INR',
            'recorded_by' => $this->administrator->id,
        ]);
    }

    public function test_user_without_marketing_spend_permission_cannot_record_financial_data(): void
    {
        $viewer = $this->createClinicUser(
            'marketing-viewer',
            ['crm.view'],
            'Marketing Viewer'
        );

        $this->actingAs($viewer)
            ->post(route('clinic.crm.marketing.expenses.store', [
                'unit' => $this->unit->id,
            ]), [
                'crm_campaign_id' => $this->campaign->id,
                'amount' => 100,
                'currency' => 'INR',
                'spent_on' => '2026-12-15',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('crm_marketing_expenses', 0);
    }

    public function test_campaign_from_another_clinic_cannot_receive_expense_or_revenue(): void
    {
        $otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Marketing Clinic',
            'slug' => 'other-marketing-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $foreignCampaign = $otherUnit->crmCampaigns()->create([
            'created_by' => null,
            'name' => 'Private Other Clinic Campaign',
            'audience' => 'all_eligible',
            'channel' => 'email',
            'subject' => 'Private campaign',
            'message' => 'Private message.',
            'status' => 'draft',
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.expenses.store', [
                'unit' => $this->unit->id,
            ]), [
                'crm_campaign_id' => $foreignCampaign->id,
                'amount' => 100,
                'currency' => 'INR',
                'spent_on' => '2026-12-15',
            ])
            ->assertSessionHasErrors('crm_campaign_id');

        $this->actingAs($this->administrator)
            ->post(route('clinic.crm.marketing.revenues.store', [
                'unit' => $this->unit->id,
            ]), [
                'crm_campaign_id' => $foreignCampaign->id,
                'amount' => 500,
                'currency' => 'INR',
                'received_on' => '2026-12-15',
            ])
            ->assertSessionHasErrors('crm_campaign_id');

        $this->assertDatabaseCount('crm_marketing_expenses', 0);
        $this->assertDatabaseCount('crm_marketing_revenues', 0);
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

        $this->unit->users()->syncWithoutDetaching([
            $user->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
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
