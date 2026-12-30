<?php

namespace Tests\Feature;

use App\Models\DailyCashClosing;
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

class DailyCashClosingControllerTest extends TestCase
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
            'name' => 'Daily Cash Test Network',
            'slug' => 'daily-cash-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Daily Cash Test Clinic',
            'slug' => 'daily-cash-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Daily Cash Clinic',
            'slug' => 'other-daily-cash-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.view',
            'guard_name' => 'web',
        ]);

        Permission::firstOrCreate([
            'name' => 'finance.close_cash',
            'guard_name' => 'web',
        ]);

        $this->administrator = User::create([
            'name' => 'Daily Cash Administrator',
            'email' => 'daily-cash-admin@example.test',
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
            'name' => 'Daily Cash Administrator',
            'guard_name' => 'web',
        ]);

        $role->givePermissionTo([
            'finance.view',
            'finance.close_cash',
        ]);

        $this->administrator->assignRole($role);
        $this->administrator->unsetRelation('roles');
        $this->administrator->unsetRelation('permissions');

        $registrar->setPermissionsTeamId(null);
    }

    public function test_daily_cash_closing_counts_only_cash_payments_for_the_selected_clinic_date_and_currency(): void
    {
        $date = now('Asia/Kolkata')->toDateString();

        $incomeCategory = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $expenseCategory = $this->createCategory(
            $this->unit,
            'Clinic Expenses',
            'expense'
        );

        $inrIncome = $this->createEntry(
            $this->unit,
            $incomeCategory,
            'INR cash income',
            'income',
            'INR'
        );

        $inrExpense = $this->createEntry(
            $this->unit,
            $expenseCategory,
            'INR cash expense',
            'expense',
            'INR'
        );

        $usdIncome = $this->createEntry(
            $this->unit,
            $incomeCategory,
            'USD income',
            'income',
            'USD'
        );

        $otherClinicIncome = $this->createEntry(
            $this->otherUnit,
            $this->createCategory(
                $this->otherUnit,
                'Foreign Clinic Income',
                'income'
            ),
            'Other clinic income',
            'income',
            'INR'
        );

        $this->createPayment($inrIncome, '100.25', $date, 'cash');
        $this->createPayment($inrIncome, '500.00', $date, 'card');
        $this->createPayment($inrExpense, '20.10', $date, 'cash');
        $this->createPayment($usdIncome, '75.00', $date, 'cash');
        $this->createPayment($otherClinicIncome, '9000.00', $date, 'cash');

        $yesterdayIncome = $this->createEntry(
            $this->unit,
            $incomeCategory,
            'Previous day income',
            'income',
            'INR'
        );

        $this->createPayment(
            $yesterdayIncome,
            '300.00',
            now('Asia/Kolkata')->subDay()->toDateString(),
            'cash'
        );

        $this->actingAs($this->administrator)
            ->get($this->indexUrl() . '?date=' . $date . '&currency=INR')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/DailyCashClosing')
                ->where('date', $date)
                ->where('currency', 'INR')
                ->where('cashReceived', '100.25')
                ->where('cashPaidOut', '20.10')
                ->where('expectedClosingCash', '80.15')
            );
    }

    public function test_daily_cash_closing_records_expected_cash_variance_and_audit_event(): void
    {
        $date = now('Asia/Kolkata')->toDateString();

        $incomeCategory = $this->createCategory(
            $this->unit,
            'Consultation Income',
            'income'
        );

        $expenseCategory = $this->createCategory(
            $this->unit,
            'Clinic Expenses',
            'expense'
        );

        $income = $this->createEntry(
            $this->unit,
            $incomeCategory,
            'Cash consultation',
            'income'
        );

        $expense = $this->createEntry(
            $this->unit,
            $expenseCategory,
            'Cash supplies',
            'expense'
        );

        $this->createPayment($income, '50.00', $date, 'cash');
        $this->createPayment($expense, '10.00', $date, 'cash');

        $response = $this->actingAs($this->administrator)
            ->post($this->storeUrl(), [
                'closing_date' => $date,
                'currency' => 'INR',
                'opening_cash' => '100.00',
                'counted_closing_cash' => '138.50',
                'notes' => 'End of day cash count.',
            ]);

        $response->assertRedirect($this->indexUrl() . '?date=' . $date . '&currency=INR');

        $this->assertDatabaseHas('daily_cash_closings', [
            'unit_id' => $this->unit->id,
            'closed_by' => $this->administrator->id,
            'currency' => 'INR',
            'opening_cash' => '100.00',
            'cash_received' => '50.00',
            'cash_paid_out' => '10.00',
            'expected_closing_cash' => '140.00',
            'counted_closing_cash' => '138.50',
            'variance' => '-1.50',
        ]);

        $closing = DailyCashClosing::query()
            ->where('unit_id', $this->unit->id)
            ->whereDate('closing_date', $date)
            ->where('currency', 'INR')
            ->firstOrFail();

        $this->assertSame($date, $closing->closing_date->toDateString());

        $this->assertDatabaseHas('daily_cash_closing_audit_events', [
            'unit_id' => $this->unit->id,
            'daily_cash_closing_id' => $closing->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'closed',
        ]);

        $this->assertSame(
            'End of day cash count.',
            $closing->notes
        );
    }

    public function test_duplicate_daily_cash_closing_is_rejected(): void
    {
        $date = now('Asia/Kolkata')->toDateString();

        $payload = [
            'closing_date' => $date,
            'currency' => 'INR',
            'opening_cash' => '100.00',
            'counted_closing_cash' => '100.00',
            'notes' => null,
        ];

        $this->actingAs($this->administrator)
            ->post($this->storeUrl(), $payload)
            ->assertRedirect();

        $this->actingAs($this->administrator)
            ->post($this->storeUrl(), $payload)
            ->assertSessionHasErrors('closing_date');

        $this->assertDatabaseCount('daily_cash_closings', 1);
        $this->assertDatabaseCount('daily_cash_closing_audit_events', 1);
    }

    public function test_user_without_finance_close_cash_permission_cannot_record_a_closing(): void
    {
        $user = User::create([
            'name' => 'Cash Closing Unauthorized User',
            'email' => 'daily-cash-unauthorized@example.test',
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
            ->post($this->storeUrl(), [
                'closing_date' => now('Asia/Kolkata')->toDateString(),
                'currency' => 'INR',
                'opening_cash' => '0.00',
                'counted_closing_cash' => '0.00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('daily_cash_closings', 0);
    }

    public function test_user_without_finance_view_permission_cannot_view_daily_cash_closing(): void
    {
        $user = User::create([
            'name' => 'Daily Cash View Unauthorized User',
            'email' => 'daily-cash-no-view@example.test',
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
        string $currency = 'INR'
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
            'due_date' => null,
            'status' => 'posted',
        ]);
    }

    private function createPayment(
        FinancialEntry $entry,
        string $amount,
        string $paidOn,
        string $method
    ): FinancialPayment {
        return FinancialPayment::create([
            'unit_id' => $entry->unit_id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => $amount,
            'paid_on' => $paidOn,
            'payment_method' => $method,
        ]);
    }

    private function indexUrl(): string
    {
        return route('clinic.finance.daily-cash-closing.index', [
            'unit' => $this->unit->id,
        ]);
    }

    private function storeUrl(): string
    {
        return route('clinic.finance.daily-cash-closing.store', [
            'unit' => $this->unit->id,
        ]);
    }
}
