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

class FinancialPositionControllerTest extends TestCase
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
            'name' => 'Financial Position Test Network',
            'slug' => 'financial-position-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Financial Position Test Clinic',
            'slug' => 'financial-position-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Financial Position Clinic',
            'slug' => 'other-financial-position-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.view',
            'guard_name' => 'web',
        ]);

        $this->administrator = User::create([
            'name' => 'Financial Position Administrator',
            'email' => 'financial-position-admin@example.test',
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
            'name' => 'Financial Position Administrator',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo('finance.view');
        $this->administrator->assignRole($role);

        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);
    }

    public function test_receivables_are_clinic_scoped_and_show_partial_payment_balance(): void
    {
        $category = $this->createCategory($this->unit, 'Consultation Income', 'income');

        $entry = $this->createEntry(
            $this->unit,
            $category,
            'Local patient consultation',
            'income'
        );

        FinancialPayment::create([
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => '400.00',
            'paid_on' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $foreignCategory = $this->createCategory(
            $this->otherUnit,
            'Foreign Clinic Income',
            'income'
        );

        $this->createEntry(
            $this->otherUnit,
            $foreignCategory,
            'Foreign clinic transaction',
            'income'
        );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/ReceivablesPayables')
                ->where('type', 'receivable')
                ->has('entries.data', 1)
                ->where('entries.data.0.description', 'Local patient consultation')
                ->where('entries.data.0.amount', '1000.00')
                ->where('entries.data.0.total_paid', '400.00')
                ->where('entries.data.0.outstanding', '600.00')
                ->where('entries.data.0.payment_status', 'partially_paid')
            );
    }

    public function test_payables_only_show_outstanding_expense_entries(): void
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

        $this->createEntry(
            $this->unit,
            $incomeCategory,
            'Patient consultation income',
            'income'
        );

        $expense = $this->createEntry(
            $this->unit,
            $expenseCategory,
            'Medical supplies invoice',
            'expense'
        );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?type=payable')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/ReceivablesPayables')
                ->where('type', 'payable')
                ->has('entries.data', 1)
                ->where('entries.data.0.id', $expense->id)
                ->where('entries.data.0.description', 'Medical supplies invoice')
            );
    }

    public function test_overdue_filter_uses_clinic_date_and_excludes_paid_entries(): void
    {
        $category = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $overdue = $this->createEntry(
            $this->unit,
            $category,
            'Overdue consultation',
            'income',
            'INR',
            now('Asia/Kolkata')->subDays(2)->toDateString()
        );

        $paid = $this->createEntry(
            $this->unit,
            $category,
            'Paid consultation',
            'income',
            'INR',
            now('Asia/Kolkata')->subDays(2)->toDateString()
        );

        FinancialPayment::create([
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $paid->id,
            'recorded_by' => $this->administrator->id,
            'amount' => '1000.00',
            'paid_on' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?status=overdue')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/ReceivablesPayables')
                ->where('status', 'overdue')
                ->has('entries.data', 1)
                ->where('entries.data.0.id', $overdue->id)
                ->where('entries.data.0.is_overdue', true)
            );
    }

    public function test_currency_summaries_are_kept_separate(): void
    {
        $category = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $this->createEntry(
            $this->unit,
            $category,
            'INR consultation',
            'income',
            'INR'
        );

        $this->createEntry(
            $this->unit,
            $category,
            'USD consultation',
            'income',
            'USD'
        );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/ReceivablesPayables')
                ->has('currencySummaries', 2)
                ->where('currencySummaries.0.currency', 'INR')
                ->where('currencySummaries.0.outstanding', '1000.00')
                ->where('currencySummaries.1.currency', 'USD')
                ->where('currencySummaries.1.outstanding', '1000.00')
            );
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
        ?string $dueDate = null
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
            'entry_date' => now()->toDateString(),
            'due_date' => $dueDate,
            'status' => 'posted',
        ]);
    }

    private function indexUrl(): string
    {
        return route('clinic.finance.receivables-payables.index', [
            'unit' => $this->unit->id,
        ]);
    }
}
