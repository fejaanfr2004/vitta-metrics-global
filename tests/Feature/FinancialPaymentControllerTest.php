<?php

namespace Tests\Feature;

use App\Models\FinancialCategory;
use App\Models\FinancialEntry;
use App\Models\FinancialPayment;
use App\Models\BankAccount;
use App\Models\BankStatementImport;
use App\Models\BankStatementTransaction;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FinancialPaymentControllerTest extends TestCase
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
            'name' => 'Financial Payment Test Network',
            'slug' => 'financial-payment-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Financial Payment Test Clinic',
            'slug' => 'financial-payment-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Financial Payment Clinic',
            'slug' => 'other-financial-payment-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        foreach (['finance.view', 'finance.record_payments'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'finance-payment-admin',
            ['finance.view', 'finance.record_payments'],
            'Financial Payment Administrator'
        );
    }

    public function test_administrator_can_record_a_partial_payment_and_audit_event(): void
    {
        $entry = $this->createEntry();

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '400.00',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
                'reference' => 'RECEIPT-001',
                'notes' => 'First partial payment',
            ])
            ->assertRedirect(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $entry->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('financial_payments', [
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => '400.00',
            'payment_method' => 'cash',
            'reference' => 'RECEIPT-001',
        ]);

        $this->assertDatabaseHas('financial_audit_events', [
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'payment_recorded',
        ]);

        $this->assertSame('1000.00', $entry->fresh()->amount);
    }

    public function test_administrator_can_record_the_full_remaining_payment(): void
    {
        $entry = $this->createEntry();

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '1000.00',
                'paid_on' => '2026-12-15',
                'payment_method' => 'bank_transfer',
            ])
            ->assertRedirect(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $entry->id,
            ]));

        $this->assertDatabaseHas('financial_payments', [
            'financial_entry_id' => $entry->id,
            'amount' => '1000.00',
        ]);

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $entry->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/Entries/Show')
                ->where('entry.amount', '1000.00')
                ->where('entry.total_paid', '1000.00')
                ->where('entry.outstanding', '0.00')
                ->where('entry.payment_status', 'paid')
                ->where('canRecordPayments', false)
                ->has('payments', 1)
            );
    }

    public function test_payment_cannot_exceed_the_outstanding_balance(): void
    {
        $entry = $this->createEntry();

        $this->recordPayment($entry, '700.00');

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '300.01',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('financial_payments', 1);
        $this->assertDatabaseCount('financial_audit_events', 1);
    }

    public function test_payment_cannot_be_recorded_again_after_full_payment(): void
    {
        $entry = $this->createEntry();

        $this->recordPayment($entry, '1000.00');

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '1.00',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('financial_payments', 1);
    }

    public function test_invalid_payment_amount_and_method_are_rejected(): void
    {
        $entry = $this->createEntry();

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '0',
                'paid_on' => '2026-12-15',
                'payment_method' => 'bitcoin',
            ])
            ->assertSessionHasErrors([
                'amount',
                'payment_method',
            ]);

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => '10.999',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('financial_payments', 0);
    }

    public function test_user_without_payment_permission_cannot_record_payments(): void
    {
        $viewer = $this->createClinicUser(
            'finance-payment-viewer',
            ['finance.view'],
            'Financial Payment Viewer'
        );

        $entry = $this->createEntry();

        $this->actingAs($viewer)
            ->get(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $entry->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canRecordPayments', false)
            );

        $this->actingAs($viewer)
            ->post($this->paymentUrl($entry), [
                'amount' => '100.00',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('financial_payments', 0);
    }

    public function test_transaction_details_and_payments_are_limited_to_the_active_clinic(): void
    {
        $foreignCategory = $this->otherUnit->financialCategories()->create([
            'name' => 'Other Clinic Income',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->otherUnit->users()->syncWithoutDetaching([
            $this->administrator->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);

        $foreignEntry = FinancialEntry::create([
            'unit_id' => $this->otherUnit->id,
            'category_id' => $foreignCategory->id,
            'created_by' => $this->administrator->id,
            'entry_type' => 'income',
            'description' => 'Private other clinic transaction',
            'amount' => '500.00',
            'currency' => 'INR',
            'entry_date' => '2026-12-15',
            'status' => 'posted',
        ]);

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $foreignEntry->id,
            ]))
            ->assertNotFound();

        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($foreignEntry), [
                'amount' => '100.00',
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('financial_payments', 0);
    }

    public function test_administrator_can_correct_payment_details_without_changing_amount(): void
    {
        $entry = $this->createEntry();
        $payment = $this->createPayment($entry);

        $this->actingAs($this->administrator)
            ->put($this->paymentUpdateUrl($entry, $payment), [
                'paid_on' => '2026-12-29',
                'payment_method' => 'bank_transfer',
                'reference' => 'PAY-200',
                'notes' => 'Corrected bank transfer details',
                'amount' => '1.00',
            ])
            ->assertRedirect(route('clinic.finance.entries.show', [
                'unit' => $this->unit->id,
                'entry' => $entry->id,
            ]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('financial_payments', [
            'id' => $payment->id,
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'amount' => '1000.00',
            'payment_method' => 'bank_transfer',
            'reference' => 'PAY-200',
        ]);

        $this->assertSame('2026-12-29', $payment->fresh()->paid_on->toDateString());

        $this->assertDatabaseHas('financial_audit_events', [
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'payment_updated',
        ]);
    }

    public function test_user_without_payment_permission_cannot_edit_payment(): void
    {
        $entry = $this->createEntry();
        $payment = $this->createPayment($entry);

        $viewer = $this->createClinicUser(
            'finance-payment-edit-viewer',
            ['finance.view'],
            'Financial Payment Edit Viewer'
        );

        $this->actingAs($viewer)
            ->put($this->paymentUpdateUrl($entry, $payment), [
                'paid_on' => '2026-12-29',
                'payment_method' => 'bank_transfer',
                'reference' => 'PAY-200',
            ])
            ->assertForbidden();

        $this->assertSame('2026-12-15', $payment->fresh()->paid_on->toDateString());
        $this->assertSame('cash', $payment->fresh()->payment_method);
    }

    public function test_reconciled_payment_cannot_be_edited(): void
    {
        $entry = $this->createEntry();
        $payment = $this->createPayment($entry);

        $account = BankAccount::create([
            'unit_id' => $this->unit->id,
            'created_by' => $this->administrator->id,
            'account_name' => 'Test Bank Account',
            'bank_name' => 'Test Bank',
            'account_holder_name' => 'Test Administrator',
            'account_number' => 'TEST123456',
            'account_type' => 'current',
            'currency' => 'INR',
            'opening_balance' => '0.00',
            'is_active' => true,
        ]);

        $import = BankStatementImport::create([
            'unit_id' => $this->unit->id,
            'bank_account_id' => $account->id,
            'imported_by' => $this->administrator->id,
            'original_filename' => 'test-statement.csv',
            'file_hash' => hash('sha256', 'test-statement'),
            'total_rows' => 1,
            'imported_rows' => 1,
            'duplicate_rows' => 0,
            'failed_rows' => 0,
            'status' => 'completed',
        ]);

        BankStatementTransaction::create([
            'unit_id' => $this->unit->id,
            'bank_account_id' => $account->id,
            'bank_statement_import_id' => $import->id,
            'transaction_date' => '2026-12-15',
            'description' => 'Reconciled payment',
            'reference' => 'ORIGINAL-REF',
            'amount' => '1000.00',
            'transaction_type' => 'credit',
            'fingerprint' => hash('sha256', 'reconciled-payment'),
            'match_status' => 'matched',
            'matched_payment_id' => $payment->id,
            'matched_by' => $this->administrator->id,
            'matched_at' => now(),
        ]);

        $this->actingAs($this->administrator)
            ->put($this->paymentUpdateUrl($entry, $payment), [
                'paid_on' => '2026-12-29',
                'payment_method' => 'bank_transfer',
                'reference' => 'PAY-200',
            ])
            ->assertSessionHasErrors('payment');

        $this->assertSame('2026-12-15', $payment->fresh()->paid_on->toDateString());
        $this->assertSame('cash', $payment->fresh()->payment_method);
        $this->assertSame('ORIGINAL-REF', $payment->fresh()->reference);
    }

    public function test_payment_edit_cannot_access_another_clinics_transaction(): void
    {
        $foreignCategory = $this->otherUnit->financialCategories()->create([
            'name' => 'Other Clinic Income',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->otherUnit->users()->syncWithoutDetaching([
            $this->administrator->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);

        $foreignEntry = FinancialEntry::create([
            'unit_id' => $this->otherUnit->id,
            'category_id' => $foreignCategory->id,
            'created_by' => $this->administrator->id,
            'entry_type' => 'income',
            'description' => 'Private other clinic transaction',
            'amount' => '500.00',
            'currency' => 'INR',
            'entry_date' => '2026-12-15',
            'status' => 'posted',
        ]);

        $this->actingAs($this->administrator)
            ->put($this->paymentUpdateUrl($foreignEntry, 999999), [
                'paid_on' => '2026-12-29',
                'payment_method' => 'bank_transfer',
                'reference' => 'PAY-200',
            ])
            ->assertNotFound();
    }

    private function createEntry(): FinancialEntry
    {
        $category = $this->unit->financialCategories()->create([
            'name' => 'Consultations',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        return FinancialEntry::create([
            'unit_id' => $this->unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'entry_type' => 'income',
            'description' => 'Clinic consultation revenue',
            'amount' => '1000.00',
            'currency' => 'INR',
            'entry_date' => '2026-12-15',
            'status' => 'posted',
        ]);
    }

    private function recordPayment(FinancialEntry $entry, string $amount): void
    {
        $this->actingAs($this->administrator)
            ->post($this->paymentUrl($entry), [
                'amount' => $amount,
                'paid_on' => '2026-12-15',
                'payment_method' => 'cash',
            ])
            ->assertRedirect();
    }

    private function createPayment(FinancialEntry $entry): FinancialPayment
    {
        return FinancialPayment::create([
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => '1000.00',
            'paid_on' => '2026-12-15',
            'payment_method' => 'cash',
            'reference' => 'ORIGINAL-REF',
            'notes' => 'Original payment note',
        ]);
    }

    private function paymentUpdateUrl(FinancialEntry $entry, FinancialPayment|int $payment): string
    {
        return route('clinic.finance.entries.payments.update', [
            'unit' => $this->unit->id,
            'entry' => $entry->id,
            'payment' => $payment instanceof FinancialPayment ? $payment->id : $payment,
        ]);
    }

    private function paymentUrl(FinancialEntry $entry): string
    {
        return route('clinic.finance.entries.payments.store', [
            'unit' => $this->unit->id,
            'entry' => $entry->id,
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@finance-tests.example.test',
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
