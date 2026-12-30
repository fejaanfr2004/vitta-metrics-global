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

class CashFlowStatementControllerTest extends TestCase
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
            'name' => 'DFC Test Network',
            'slug' => 'dfc-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'DFC Test Clinic',
            'slug' => 'dfc-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other DFC Clinic',
            'slug' => 'other-dfc-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.view',
            'guard_name' => 'web',
        ]);

        $this->administrator = User::create([
            'name' => 'DFC Administrator',
            'email' => 'dfc-admin@example.test',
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
            'name' => 'DFC Administrator',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo('finance.view');
        $this->administrator->assignRole($role);
        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);
    }

    public function test_statement_calculates_operating_investing_financing_and_unclassified_cash(): void
    {
        $operatingIncome = $this->createCategory($this->unit, 'Consultation income', 'income', 'operating');
        $operatingExpense = $this->createCategory($this->unit, 'Clinic rent', 'expense', 'operating');
        $investingExpense = $this->createCategory($this->unit, 'Equipment', 'expense', 'investing');
        $financingIncome = $this->createCategory($this->unit, 'Loan received', 'income', 'financing');
        $unclassified = $this->createCategory($this->unit, 'Other income', 'income');

        $this->createPayment($this->createEntry($operatingIncome, 'income'), '1000.00', '2026-12-10');
        $this->createPayment($this->createEntry($operatingExpense, 'expense'), '200.00', '2026-12-10');
        $this->createPayment($this->createEntry($investingExpense, 'expense'), '300.00', '2026-12-10');
        $this->createPayment($this->createEntry($financingIncome, 'income'), '500.00', '2026-12-10');
        $this->createPayment($this->createEntry($unclassified, 'income'), '50.00', '2026-12-10');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/CashFlowStatement')
                ->where('currencySummaries.0.currency', 'INR')
                ->where('currencySummaries.0.operating_inflows', '1000.00')
                ->where('currencySummaries.0.operating_outflows', '200.00')
                ->where('currencySummaries.0.operating_net', '800.00')
                ->where('currencySummaries.0.investing_net', '-300.00')
                ->where('currencySummaries.0.financing_net', '500.00')
                ->where('currencySummaries.0.unclassified_inflows', '50.00')
                ->where('currencySummaries.0.net_cash_movement', '1050.00')
                ->where('openingBalanceAvailable', false)
                ->where('closingBalanceAvailable', false)
            );
    }

    public function test_subcategory_inherits_parent_dfc_classification(): void
    {
        $parent = $this->createCategory($this->unit, 'Operating income', 'income', 'operating');

        $child = $this->unit->financialCategories()->create([
            'parent_id' => $parent->id,
            'name' => 'General consultation',
            'entry_type' => 'income',
            'is_active' => true,
            'dfc_classification' => null,
        ]);

        $this->createPayment($this->createEntry($child, 'income'), '275.25', '2026-12-11');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currencySummaries.0.operating_inflows', '275.25')
                ->where('currencySummaries.0.operating_net', '275.25')
                ->where('currencySummaries.0.net_cash_movement', '275.25')
            );
    }

    public function test_statement_uses_payment_date_and_keeps_clinic_and_currency_data_separate(): void
    {
        $inrCategory = $this->createCategory($this->unit, 'INR operating income', 'income', 'operating');
        $usdCategory = $this->createCategory($this->unit, 'USD operating income', 'income', 'operating');
        $foreignCategory = $this->createCategory($this->otherUnit, 'Foreign income', 'income', 'operating');

        $inrEntry = $this->createEntry($inrCategory, 'income', 'INR');
        $usdEntry = $this->createEntry($usdCategory, 'income', 'USD');
        $foreignEntry = $this->createEntry($foreignCategory, 'income', 'INR', $this->otherUnit);

        $this->createPayment($inrEntry, '400.00', '2026-12-10');
        $this->createPayment($usdEntry, '80.00', '2026-12-10');
        $this->createPayment($foreignEntry, '9000.00', '2026-12-10');

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('currencySummaries', 2)
                ->where('currencySummaries.0.currency', 'INR')
                ->where('currencySummaries.0.net_cash_movement', '400.00')
                ->where('currencySummaries.1.currency', 'USD')
                ->where('currencySummaries.1.net_cash_movement', '80.00')
            );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?from=2026-12-11&to=2026-12-31')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('currencySummaries', 0));
    }

    public function test_user_without_finance_view_permission_cannot_view_statement(): void
    {
        $user = User::create([
            'name' => 'Unauthorized DFC User',
            'email' => 'dfc-unauthorized@example.test',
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
        string $type,
        ?string $classification = null
    ): FinancialCategory {
        return $unit->financialCategories()->create([
            'name' => $name,
            'entry_type' => $type,
            'is_active' => true,
            'dfc_classification' => $classification,
        ]);
    }

    private function createEntry(
        FinancialCategory $category,
        string $type,
        string $currency = 'INR',
        ?Unit $unit = null
    ): FinancialEntry {
        $unit ??= $this->unit;

        return FinancialEntry::create([
            'unit_id' => $unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'entry_type' => $type,
            'description' => 'DFC test transaction',
            'counterparty' => 'Test Counterparty',
            'amount' => '1000.00',
            'currency' => $currency,
            'entry_date' => '2026-11-01',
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
        return route('clinic.finance.cash-flow-statement.index', [
            'unit' => $this->unit->id,
        ]);
    }
}
