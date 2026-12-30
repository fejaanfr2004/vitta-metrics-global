<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\BankStatementImport;
use App\Models\FinancialPayment;
use App\Models\FinancialEntry;
use App\Models\FinancialCategory;
use App\Models\BankStatementTransaction;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankStatementControllerTest extends TestCase
{
    use RefreshDatabase;

    private Network $network;
    private Unit $unit;
    private Unit $otherUnit;
    private User $administrator;
    private BankAccount $account;

    protected function setUp(): void
    {
        parent::setUp();

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(null);

        $this->network = Network::create([
            'name' => 'Statement Test Network',
            'slug' => 'statement-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Statement Test Clinic',
            'slug' => 'statement-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Statement Clinic',
            'slug' => 'other-statement-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        foreach ([
            'finance.view',
            'finance.import_bank_statements',
            'finance.manage_bank_accounts',
            'finance.reconcile_bank_statements',
        ] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'statement-admin',
            [
                'finance.view',
                'finance.import_bank_statements',
                'finance.manage_bank_accounts',
                'finance.reconcile_bank_statements',
            ],
            'Statement Clinic Administrator'
        );

        $this->account = $this->createBankAccount(
            $this->unit,
            $this->administrator,
            'Main Statement Account'
        );
    }

    public function test_statement_page_displays_only_the_selected_clinic_account(): void
    {
        $this->actingAs($this->administrator)
            ->get($this->statementUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/BankStatements')
                ->where('unit.id', $this->unit->id)
                ->where('account.id', $this->account->id)
                ->where('account.account_name', 'Main Statement Account')
                ->where('account.currency', 'INR')
                ->has('imports', 0)
                ->has('transactions', 0)
                ->where('canImportStatements', true)
                ->where('canReconcileStatements', true)
            );
    }

    public function test_administrator_can_import_valid_csv_transactions(): void
    {
        $csv = implode("\n", [
            'date,description,reference,debit,credit',
            '2026-12-28,Clinic supplies,INV-100,1250.50,',
            '2026-12-29,Patient payment,PAY-200,,2500.00',
        ]);

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'statement.csv',
                    $csv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bank_statement_imports', [
            'unit_id' => $this->unit->id,
            'bank_account_id' => $this->account->id,
            'imported_by' => $this->administrator->id,
            'original_filename' => 'statement.csv',
            'total_rows' => 2,
            'imported_rows' => 2,
            'duplicate_rows' => 0,
            'failed_rows' => 0,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('bank_statement_transactions', [
            'unit_id' => $this->unit->id,
            'bank_account_id' => $this->account->id,
            'description' => 'Clinic supplies',
            'reference' => 'INV-100',
            'amount' => '1250.50',
            'transaction_type' => 'debit',
            'match_status' => 'unmatched',
        ]);

        $this->assertDatabaseHas('bank_statement_transactions', [
            'unit_id' => $this->unit->id,
            'bank_account_id' => $this->account->id,
            'description' => 'Patient payment',
            'reference' => 'PAY-200',
            'amount' => '2500.00',
            'transaction_type' => 'credit',
            'match_status' => 'unmatched',
        ]);
    }

    public function test_duplicate_transactions_in_a_different_file_are_skipped(): void
    {
        $csv = implode("\n", [
            'date,description,reference,debit,credit',
            '2026-12-28,Clinic supplies,INV-100,1250.50,',
        ]);

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'first.csv',
                    $csv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $secondCsv = $csv . "\n2026-12-29,New payment,PAY-300,,500.00";

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'second.csv',
                    $secondCsv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('bank_statement_transactions', 2);

        $secondImport = BankStatementImport::query()
            ->where('original_filename', 'second.csv')
            ->firstOrFail();

        $this->assertSame(1, $secondImport->imported_rows);
        $this->assertSame(1, $secondImport->duplicate_rows);
        $this->assertSame(0, $secondImport->failed_rows);
    }

    public function test_identical_statement_file_cannot_be_imported_twice(): void
    {
        $csv = implode("\n", [
            'date,description,reference,debit,credit',
            '2026-12-28,Clinic supplies,INV-100,1250.50,',
        ]);

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'first.csv',
                    $csv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'duplicate.csv',
                    $csv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('statement');

        $this->assertDatabaseCount('bank_statement_imports', 1);
        $this->assertDatabaseCount('bank_statement_transactions', 1);
    }

    public function test_invalid_rows_are_counted_and_valid_rows_are_imported(): void
    {
        $csv = implode("\n", [
            'date,description,reference,debit,credit',
            '2026-12-28,Valid transaction,REF-1,100.00,',
            'not-a-date,Invalid date,REF-2,200.00,',
            '2026-12-29,Both amounts,REF-3,100.00,200.00',
            '2026-12-30,Missing amount,REF-4,,',
        ]);

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'mixed.csv',
                    $csv
                ),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $import = BankStatementImport::query()
            ->where('original_filename', 'mixed.csv')
            ->firstOrFail();

        $this->assertSame(4, $import->total_rows);
        $this->assertSame(1, $import->imported_rows);
        $this->assertSame(0, $import->duplicate_rows);
        $this->assertSame(3, $import->failed_rows);
        $this->assertSame('completed_with_errors', $import->status);

        $this->assertDatabaseCount('bank_statement_transactions', 1);
    }

    public function test_user_without_import_permission_can_view_but_cannot_import(): void
    {
        $viewer = $this->createClinicUser(
            'statement-viewer',
            ['finance.view'],
            'Statement Viewer'
        );

        $this->actingAs($viewer)
            ->get($this->statementUrl())
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canImportStatements', false)
            );

        $this->actingAs($viewer)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'blocked.csv',
                    "date,description,reference,debit,credit\n2026-12-28,Test,REF,100.00,"
                ),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('bank_statement_imports', 0);
        $this->assertDatabaseCount('bank_statement_transactions', 0);
    }

    public function test_user_without_finance_view_permission_cannot_access_statement_page(): void
    {
        $user = $this->createClinicUser(
            'statement-no-view',
            ['finance.manage_bank_accounts'],
            'Statement User Without View'
        );

        $this->actingAs($user)
            ->get($this->statementUrl())
            ->assertForbidden();
    }

    public function test_foreign_clinic_bank_account_cannot_be_viewed_or_imported(): void
    {
        $foreignUser = $this->createClinicUserForUnit(
            $this->otherUnit,
            'statement-foreign',
            'Foreign Clinic User'
        );

        $foreignAccount = $this->createBankAccount(
            $this->otherUnit,
            $foreignUser,
            'Foreign Private Account'
        );

        $foreignUrl = route('clinic.finance.bank-statements.index', [
            'unit' => $this->unit->id,
            'account' => $foreignAccount->id,
        ]);

        $foreignStoreUrl = route('clinic.finance.bank-statements.store', [
            'unit' => $this->unit->id,
            'account' => $foreignAccount->id,
        ]);

        $this->actingAs($this->administrator)
            ->get($foreignUrl)
            ->assertNotFound();

        $this->actingAs($this->administrator)
            ->post($foreignStoreUrl, [
                'statement' => UploadedFile::fake()->createWithContent(
                    'foreign.csv',
                    "date,description,reference,debit,credit\n2026-12-28,Test,REF,100.00,"
                ),
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('bank_statement_imports', 0);
    }

    public function test_inactive_bank_account_cannot_receive_statement_imports(): void
    {
        $this->account->update(['is_active' => false]);

        $this->actingAs($this->administrator)
            ->post($this->statementUrl(), [
                'statement' => UploadedFile::fake()->createWithContent(
                    'inactive.csv',
                    "date,description,reference,debit,credit\n2026-12-28,Test,REF,100.00,"
                ),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('bank_statement_imports', 0);
    }


    public function test_administrator_can_match_an_exact_bank_transfer_payment(): void
    {
        $transaction = $this->createStatementTransaction(
            '2026-12-28',
            'PAY-RECON-1',
            'credit',
            '2500.00'
        );

        $payment = $this->createFinancialPayment(
            'income',
            '2500.00',
            '2026-12-28',
            'PAY-RECON-1'
        );

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.bank-statements.match', [
                'unit' => $this->unit->id,
                'account' => $this->account->id,
                'transaction' => $transaction->id,
            ]), [
                'payment_id' => $payment->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bank_statement_transactions', [
            'id' => $transaction->id,
            'unit_id' => $this->unit->id,
            'matched_payment_id' => $payment->id,
            'matched_by' => $this->administrator->id,
            'match_status' => 'matched',
        ]);

        $this->assertDatabaseHas('bank_statement_reconciliation_events', [
            'unit_id' => $this->unit->id,
            'bank_statement_transaction_id' => $transaction->id,
            'financial_payment_id' => $payment->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'matched',
        ]);

        $this->assertDatabaseHas('financial_payments', [
            'id' => $payment->id,
            'unit_id' => $this->unit->id,
            'amount' => '2500.00',
            'payment_method' => 'bank_transfer',
        ]);
    }

    public function test_administrator_can_undo_a_match_without_changing_the_payment(): void
    {
        $transaction = $this->createStatementTransaction(
            '2026-12-28',
            'PAY-RECON-2',
            'credit',
            '1800.00'
        );

        $payment = $this->createFinancialPayment(
            'income',
            '1800.00',
            '2026-12-28',
            'PAY-RECON-2'
        );

        $transaction->update([
            'matched_payment_id' => $payment->id,
            'matched_by' => $this->administrator->id,
            'matched_at' => now(),
            'match_status' => 'matched',
        ]);

        $this->actingAs($this->administrator)
            ->delete(route('clinic.finance.bank-statements.unmatch', [
                'unit' => $this->unit->id,
                'account' => $this->account->id,
                'transaction' => $transaction->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bank_statement_transactions', [
            'id' => $transaction->id,
            'matched_payment_id' => null,
            'matched_by' => null,
            'match_status' => 'unmatched',
        ]);

        $this->assertDatabaseHas('bank_statement_reconciliation_events', [
            'unit_id' => $this->unit->id,
            'bank_statement_transaction_id' => $transaction->id,
            'financial_payment_id' => $payment->id,
            'action' => 'unmatched',
        ]);

        $this->assertDatabaseHas('financial_payments', [
            'id' => $payment->id,
            'amount' => '1800.00',
            'payment_method' => 'bank_transfer',
        ]);
    }

    public function test_reconciliation_rejects_a_payment_with_wrong_amount(): void
    {
        $transaction = $this->createStatementTransaction(
            '2026-12-28',
            'PAY-WRONG-AMOUNT',
            'credit',
            '2500.00'
        );

        $payment = $this->createFinancialPayment(
            'income',
            '2499.00',
            '2026-12-28',
            'PAY-WRONG-AMOUNT'
        );

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.bank-statements.match', [
                'unit' => $this->unit->id,
                'account' => $this->account->id,
                'transaction' => $transaction->id,
            ]), [
                'payment_id' => $payment->id,
            ])
            ->assertSessionHasErrors('payment_id');

        $this->assertDatabaseHas('bank_statement_transactions', [
            'id' => $transaction->id,
            'match_status' => 'unmatched',
            'matched_payment_id' => null,
        ]);
    }

    public function test_user_without_reconciliation_permission_cannot_match(): void
    {
        $viewer = $this->createClinicUser(
            'statement-reconcile-viewer',
            ['finance.view'],
            'Statement Reconciliation Viewer'
        );

        $transaction = $this->createStatementTransaction(
            '2026-12-28',
            'PAY-NO-PERMISSION',
            'credit',
            '500.00'
        );

        $payment = $this->createFinancialPayment(
            'income',
            '500.00',
            '2026-12-28',
            'PAY-NO-PERMISSION'
        );

        $this->actingAs($viewer)
            ->post(route('clinic.finance.bank-statements.match', [
                'unit' => $this->unit->id,
                'account' => $this->account->id,
                'transaction' => $transaction->id,
            ]), [
                'payment_id' => $payment->id,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('bank_statement_transactions', [
            'id' => $transaction->id,
            'match_status' => 'unmatched',
            'matched_payment_id' => null,
        ]);
    }

    private function createStatementTransaction(
        string $date,
        string $reference,
        string $type,
        string $amount
    ): BankStatementTransaction {
        $import = BankStatementImport::create([
            'unit_id' => $this->unit->id,
            'bank_account_id' => $this->account->id,
            'imported_by' => $this->administrator->id,
            'original_filename' => 'reconciliation-test.csv',
            'file_hash' => hash('sha256', uniqid('', true)),
            'total_rows' => 1,
            'imported_rows' => 1,
            'duplicate_rows' => 0,
            'failed_rows' => 0,
            'status' => 'completed',
        ]);

        return BankStatementTransaction::create([
            'unit_id' => $this->unit->id,
            'bank_account_id' => $this->account->id,
            'bank_statement_import_id' => $import->id,
            'transaction_date' => $date,
            'description' => 'Reconciliation test transaction',
            'reference' => $reference,
            'amount' => $amount,
            'transaction_type' => $type,
            'fingerprint' => hash('sha256', uniqid('', true)),
            'match_status' => 'unmatched',
        ]);
    }

    private function createFinancialPayment(
        string $entryType,
        string $amount,
        string $paidOn,
        string $reference
    ): FinancialPayment {
        $category = FinancialCategory::create([
            'unit_id' => $this->unit->id,
            'name' => 'Reconciliation ' . ucfirst($entryType),
            'entry_type' => $entryType,
            'is_active' => true,
        ]);

        $entry = FinancialEntry::create([
            'unit_id' => $this->unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'entry_type' => $entryType,
            'description' => 'Reconciliation test entry',
            'counterparty' => 'Test counterparty',
            'reference' => $reference,
            'amount' => $amount,
            'currency' => 'INR',
            'entry_date' => $paidOn,
            'due_date' => $paidOn,
            'status' => 'posted',
        ]);

        return FinancialPayment::create([
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'amount' => $amount,
            'paid_on' => $paidOn,
            'payment_method' => 'bank_transfer',
            'reference' => $reference,
        ]);
    }

    private function statementUrl(): string
    {
        return route('clinic.finance.bank-statements.index', [
            'unit' => $this->unit->id,
            'account' => $this->account->id,
        ]);
    }

    private function createBankAccount(
        Unit $unit,
        User $creator,
        string $name
    ): BankAccount {
        return BankAccount::create([
            'unit_id' => $unit->id,
            'created_by' => $creator->id,
            'account_name' => $name,
            'bank_name' => 'Test Bank',
            'account_holder_name' => 'Test Clinic',
            'account_number_encrypted' => '123456789',
            'account_number_last4' => '6789',
            'account_type' => 'checking',
            'currency' => 'INR',
            'opening_balance' => '1000.00',
            'is_active' => true,
        ]);
    }

    private function createClinicUser(
        string $suffix,
        array $permissions,
        string $roleName
    ): User {
        return $this->createClinicUserForUnit(
            $this->unit,
            $suffix,
            $roleName,
            $permissions
        );
    }

    private function createClinicUserForUnit(
        Unit $unit,
        string $suffix,
        string $roleName,
        array $permissions = [
            'finance.view',
            'finance.import_bank_statements',
            'finance.manage_bank_accounts',
        ]
    ): User {
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@statement-tests.example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $unit->users()->attach($user->id, [
            'status' => 'active',
            'joined_at' => now(),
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

        return $user;
    }
}
