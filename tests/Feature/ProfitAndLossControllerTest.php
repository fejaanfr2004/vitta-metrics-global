<?php

namespace Tests\Feature;

use App\Models\FinancialCategory;
use App\Models\FinancialEntry;
use App\Models\FinancialPayment;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ProfitAndLossControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private Unit $otherUnit;
    private User $administrator;

    protected function setUp(): void
    {
        parent::setUp();

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Profit Loss Test Network',
            'slug' => 'profit-loss-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Profit Loss Test Clinic',
            'slug' => 'profit-loss-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Profit Loss Clinic',
            'slug' => 'other-profit-loss-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.view',
            'guard_name' => 'web',
        ]);

        $this->administrator = $this->createClinicUser(
            'profit-loss-admin',
            ['finance.view'],
            'Profit Loss Administrator'
        );
    }

    public function test_profit_and_loss_calculates_financial_results_correctly(): void
    {
        $entries = [
            ['Revenue', 'income', 'revenue', '10000.00'],
            ['Discounts', 'expense', 'discount', '500.00'],
            ['Variable costs', 'expense', 'variable_cost', '2000.00'],
            ['Operating costs', 'expense', 'operating_expense', '1000.00'],
            ['Depreciation', 'expense', 'depreciation_amortization', '300.00'],
            ['Other income', 'income', 'other_income', '100.00'],
            ['Financial costs', 'expense', 'financial_expense', '50.00'],
            ['Taxes', 'expense', 'tax', '100.00'],
        ];

        foreach ($entries as [$name, $type, $classification, $amount]) {
            $category = $this->createCategory(
                $this->unit,
                $name,
                $type,
                $classification
            );

            $this->createEntry(
                $this->unit,
                $category,
                $name,
                $type,
                $amount
            );
        }

        $this->actingAs($this->administrator)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/ProfitAndLoss')
                ->has('reports', 1)
                ->where('reports.0.currency', 'INR')
                ->where('reports.0.lines.0.amount', '10000.00')
                ->where('reports.0.lines.1.amount', '500.00')
                ->where('reports.0.lines.2.amount', '9500.00')
                ->where('reports.0.lines.3.amount', '2000.00')
                ->where('reports.0.lines.4.amount', '7500.00')
                ->where('reports.0.lines.5.amount', '1000.00')
                ->where('reports.0.lines.6.amount', '300.00')
                ->where('reports.0.lines.7.amount', '6200.00')
                ->where('reports.0.lines.8.amount', '6500.00')
                ->where('reports.0.lines.9.amount', '100.00')
                ->where('reports.0.lines.10.amount', '50.00')
                ->where('reports.0.lines.11.amount', '100.00')
                ->where('reports.0.lines.12.amount', '6150.00')
            );
    }

    public function test_child_category_inherits_parent_classification_and_can_override_it(): void
    {
        $parent = $this->createCategory(
            $this->unit,
            'Consultation revenue',
            'income',
            'revenue'
        );

        $inheritedChild = $this->createCategory(
            $this->unit,
            'General consultations',
            'income',
            null,
            $parent
        );

        $overrideChild = $this->createCategory(
            $this->unit,
            'Other services',
            'income',
            'other_income',
            $parent
        );

        $this->createEntry(
            $this->unit,
            $inheritedChild,
            'General consultation',
            'income',
            '800.00'
        );

        $this->createEntry(
            $this->unit,
            $overrideChild,
            'Other service',
            'income',
            '200.00'
        );

        $this->actingAs($this->administrator)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reports.0.lines.0.amount', '800.00')
                ->where('reports.0.lines.9.amount', '200.00')
                ->has('reports.0.breakdown', 2)
                ->where('reports.0.breakdown.0.classification', 'revenue')
                ->where('reports.0.breakdown.1.classification', 'other_income')
            );
    }

    public function test_unclassified_entries_are_reported_separately_and_excluded_from_profit(): void
    {
        $income = $this->createCategory(
            $this->unit,
            'Unclassified income',
            'income'
        );

        $expense = $this->createCategory(
            $this->unit,
            'Unclassified expense',
            'expense'
        );

        $this->createEntry(
            $this->unit,
            $income,
            'Unclassified consultation',
            'income',
            '500.00'
        );

        $this->createEntry(
            $this->unit,
            $expense,
            'Unclassified purchase',
            'expense',
            '200.00'
        );

        $this->actingAs($this->administrator)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reports.0.lines.0.amount', '0.00')
                ->where('reports.0.lines.12.amount', '0.00')
                ->where('reports.0.unclassified.income', '500.00')
                ->where('reports.0.unclassified.expenses', '200.00')
                ->where('reports.0.has_unclassified', true)
            );
    }

    public function test_report_uses_entry_date_and_keeps_clinics_and_currencies_separate(): void
    {
        $income = $this->createCategory(
            $this->unit,
            'Consultation revenue',
            'income',
            'revenue'
        );

        $localInr = $this->createEntry(
            $this->unit,
            $income,
            'Local INR consultation',
            'income',
            '1000.00',
            'INR',
            '2026-12-15'
        );

        $this->createEntry(
            $this->unit,
            $income,
            'Local USD consultation',
            'income',
            '200.00',
            'USD',
            '2026-12-15'
        );

        $this->createEntry(
            $this->unit,
            $income,
            'Outside date range',
            'income',
            '900.00',
            'INR',
            '2026-11-30'
        );

        $foreignCategory = $this->createCategory(
            $this->otherUnit,
            'Foreign clinic revenue',
            'income',
            'revenue'
        );

        $this->otherUnit->users()->syncWithoutDetaching([
            $this->administrator->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);

        $this->createEntry(
            $this->otherUnit,
            $foreignCategory,
            'Foreign clinic revenue',
            'income',
            '5000.00',
            'INR',
            '2026-12-15'
        );

        // A payment made on a different date must not change the
        // accrual-based report date or revenue amount.
        FinancialPayment::create([
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $localInr->id,
            'recorded_by' => $this->administrator->id,
            'amount' => '1000.00',
            'paid_on' => '2026-12-16',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($this->administrator)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('reports', 2)
                ->where('reports.0.currency', 'INR')
                ->where('reports.0.lines.0.amount', '1000.00')
                ->where('reports.1.currency', 'USD')
                ->where('reports.1.lines.0.amount', '200.00')
                ->where('reports.0.breakdown.0.date', '2026-12-15')
                ->where('filters.from', '2026-12-01')
                ->where('filters.to', '2026-12-31')
            );

        $this->actingAs($this->administrator)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31&currency=USD')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('reports', 1)
                ->where('reports.0.currency', 'USD')
                ->where('reports.0.lines.0.amount', '200.00')
            );
    }

    public function test_user_without_finance_view_permission_cannot_view_report(): void
    {
        $viewer = $this->createClinicUser(
            'profit-loss-no-view',
            [],
            'Profit Loss Restricted User'
        );

        $this->actingAs($viewer)
            ->get($this->reportUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertForbidden();
    }

    private function createCategory(
        Unit $unit,
        string $name,
        string $type,
        ?string $classification = null,
        ?FinancialCategory $parent = null
    ): FinancialCategory {
        return $unit->financialCategories()->create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'entry_type' => $type,
            'dre_classification' => $classification,
            'is_active' => true,
        ]);
    }

    private function createEntry(
        Unit $unit,
        FinancialCategory $category,
        string $description,
        string $type,
        string $amount = '1000.00',
        string $currency = 'INR',
        string $date = '2026-12-15'
    ): FinancialEntry {
        return FinancialEntry::create([
            'unit_id' => $unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'entry_type' => $type,
            'description' => $description,
            'amount' => $amount,
            'currency' => $currency,
            'entry_date' => $date,
            'status' => 'posted',
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@profit-loss-tests.example.test',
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

    private function reportUrl(): string
    {
        return route('clinic.finance.profit-and-loss.index', [
            'unit' => $this->unit->id,
        ]);
    }
}
