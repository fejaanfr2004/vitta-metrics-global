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

class CashFlowControllerTest extends TestCase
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
            'name' => 'Cash Flow Test Network',
            'slug' => 'cash-flow-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Cash Flow Test Clinic',
            'slug' => 'cash-flow-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Cash Flow Clinic',
            'slug' => 'other-cash-flow-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.view',
            'guard_name' => 'web',
        ]);

        $this->administrator = User::create([
            'name' => 'Cash Flow Administrator',
            'email' => 'cash-flow-admin@example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($this->administrator->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        foreach ([$this->unit, $this->otherUnit] as $unit) {
            $unit->users()->syncWithoutDetaching([
                $this->administrator->id => [
                    'status' => 'active',
                    'joined_at' => now(),
                ],
            ]);
        }

        $registrar->setPermissionsTeamId($this->unit->id);

        $role = Role::create([
            'tenant_id' => $this->unit->id,
            'name' => 'Cash Flow Administrator',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo('finance.view');
        $this->administrator->assignRole($role);

        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);
    }

    public function test_cash_flow_uses_actual_payment_amount_and_payment_date(): void
    {
        $incomeCategory = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $expenseCategory = $this->createCategory(
            $this->unit,
            'Clinic Supplies',
            'expense'
        );

        $income = $this->createEntry(
            $this->unit,
            $incomeCategory,
            'Patient consultation',
            'income',
            'INR',
            '2026-11-01'
        );

        $expense = $this->createEntry(
            $this->unit,
            $expenseCategory,
            'Medical supplies',
            'expense',
            'INR',
            '2026-11-02'
        );

        $this->createPayment($income, '125.50', '2026-12-02');
        $this->createPayment($expense, '25.25', '2026-12-02');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31&period=daily')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlow')
                ->where('currencySummaries.0.currency', 'INR')
                ->where('currencySummaries.0.income_received', '125.50')
                ->where('currencySummaries.0.expenses_paid', '25.25')
                ->where('currencySummaries.0.net_cash_flow', '100.25')
                ->has('rows', 1)
                ->where('rows.0.period_key', '2026-12-02')
                ->where('rows.0.income_received', '125.50')
                ->where('rows.0.expenses_paid', '25.25')
                ->where('rows.0.net_cash_flow', '100.25')
            );
    }

    public function test_cash_flow_supports_weekly_and_monthly_grouping(): void
    {
        $category = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $entry = $this->createEntry(
            $this->unit,
            $category,
            'Consultation payments',
            'income'
        );

        $this->createPayment($entry, '100.00', '2026-12-01');
        $this->createPayment($entry, '150.00', '2026-12-03');
        $this->createPayment($entry, '200.00', '2026-12-08');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31&period=weekly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlow')
                ->has('rows', 2)
                ->where('rows.0.period_key', '2026-11-30')
                ->where('rows.0.income_received', '250.00')
                ->where('rows.1.period_key', '2026-12-07')
                ->where('rows.1.income_received', '200.00')
            );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31&period=monthly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlow')
                ->has('rows', 1)
                ->where('rows.0.period_key', '2026-12')
                ->where('rows.0.income_received', '450.00')
            );
    }

    public function test_cash_flow_is_clinic_scoped_and_keeps_currencies_separate(): void
    {
        $inrCategory = $this->createCategory(
            $this->unit,
            'INR Income',
            'income'
        );

        $usdCategory = $this->createCategory(
            $this->unit,
            'USD Income',
            'income'
        );

        $foreignCategory = $this->createCategory(
            $this->otherUnit,
            'Foreign Clinic Income',
            'income'
        );

        $inrEntry = $this->createEntry(
            $this->unit,
            $inrCategory,
            'INR consultation',
            'income',
            'INR'
        );

        $usdEntry = $this->createEntry(
            $this->unit,
            $usdCategory,
            'USD consultation',
            'income',
            'USD'
        );

        $foreignEntry = $this->createEntry(
            $this->otherUnit,
            $foreignCategory,
            'Other clinic consultation',
            'income',
            'INR'
        );

        $this->createPayment($inrEntry, '500.00', '2026-12-10');
        $this->createPayment($usdEntry, '75.00', '2026-12-10');
        $this->createPayment($foreignEntry, '9000.00', '2026-12-10');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlow')
                ->has('currencySummaries', 2)
                ->where('currencySummaries.0.currency', 'INR')
                ->where('currencySummaries.0.income_received', '500.00')
                ->where('currencySummaries.1.currency', 'USD')
                ->where('currencySummaries.1.income_received', '75.00')
            );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31&currency=USD')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlow')
                ->has('currencySummaries', 1)
                ->where('currencySummaries.0.currency', 'USD')
                ->where('currencySummaries.0.income_received', '75.00')
            );
    }

    public function test_user_without_finance_view_permission_cannot_view_cash_flow(): void
    {
        $user = User::create([
            'name' => 'Unauthorized Cash Flow User',
            'email' => 'cash-flow-unauthorized@example.test',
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

        $this->actingAs($user)
            ->get($this->indexUrl())
            ->assertForbidden();
    }

    private function createCategory(
        Unit $unit,
        string $name,
        string $type
    ): FinancialCategory {
        return $unit->financialCategories()->create([
            'name' => $name,
            'entry_type' => $type,
            'is_active' => true,
        ]);
    }

    private function createEntry(
        Unit $unit,
        FinancialCategory $category,
        string $description,
        string $type,
        string $currency = 'INR',
        ?string $entryDate = null
    ): FinancialEntry {
        return FinancialEntry::create([
            'unit_id' => $unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'entry_type' => $type,
            'description' => $description,
            'counterparty' => 'Test Counterparty',
            'amount' => '1000.00',
            'currency' => $currency,
            'entry_date' => $entryDate ?? '2026-12-01',
            'due_date' => null,
            'status' => 'posted',
        ]);
    }

    private function createPayment(
        FinancialEntry $entry,
        string $amount,
        string $paidOn
    ): FinancialPayment {
        return FinancialPayment::create([
            'unit_id' => $entry->unit_id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => $amount,
            'paid_on' => $paidOn,
            'payment_method' => 'cash',
        ]);
    }

    private function indexUrl(): string
    {
        return route('clinic.finance.cash-flow.index', [
            'unit' => $this->unit->id,
        ]);
    }
}
