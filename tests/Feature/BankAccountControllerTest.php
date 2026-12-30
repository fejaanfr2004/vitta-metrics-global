<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BankAccountControllerTest extends TestCase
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
            'name' => 'Bank Test Network',
            'slug' => 'bank-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Bank Test Clinic',
            'slug' => 'bank-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Bank Clinic',
            'slug' => 'other-bank-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        foreach ([
            'finance.view',
            'finance.manage_bank_accounts',
        ] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'bank-admin',
            ['finance.view', 'finance.manage_bank_accounts'],
            'Bank Clinic Administrator'
        );
    }

    public function test_bank_account_page_displays_only_masked_clinic_accounts(): void
    {
        $account = $this->createBankAccount($this->unit, 'Clinic Operating');

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.bank-accounts.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/BankAccounts')
                ->where('unit.id', $this->unit->id)
                ->has('accounts', 1)
                ->where('accounts.0.account_name', 'Clinic Operating')
                ->where('accounts.0.masked_account_number', '•••• 6789')
                ->where('canManageBankAccounts', true)
            );

        $this->assertDatabaseMissing('bank_accounts', [
            'id' => $account->id,
            'account_number_encrypted' => '123456789',
        ]);
    }

    public function test_administrator_can_create_account_with_encrypted_number_and_audit_event(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.bank-accounts.store', [
                'unit' => $this->unit->id,
            ]), [
                'account_name' => 'Main Operating Account',
                'bank_name' => 'Example International Bank',
                'account_holder_name' => 'Test Clinic',
                'account_number' => 'GB29 NWBK 6016 1331 9268 19',
                'account_type' => 'current',
                'currency' => 'gbp',
                'opening_balance' => '1250.50',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $account = BankAccount::query()
            ->where('unit_id', $this->unit->id)
            ->where('account_name', 'Main Operating Account')
            ->firstOrFail();

        $this->assertSame(
            'GB29NWBK60161331926819',
            $account->account_number_encrypted
        );

        $this->assertSame('6819', $account->account_number_last4);
        $this->assertSame('GBP', $account->currency);

        $storedValue = DB::table('bank_accounts')
            ->where('id', $account->id)
            ->value('account_number_encrypted');

        $this->assertNotSame('GB29NWBK60161331926819', $storedValue);
        $this->assertNotSame(
            'GB29NWBK60161331926819',
            $account->auditEvents()->firstOrFail()->toJson()
        );

        $audit = $account->auditEvents()->firstOrFail();

        $this->assertSame('created', $audit->action);
        $this->assertContains('account_number', $audit->changed_fields);
        $this->assertStringNotContainsString(
            'GB29NWBK60161331926819',
            json_encode($audit->changed_fields)
        );
    }

    public function test_administrator_can_update_account_without_replacing_number_when_omitted(): void
    {
        $account = $this->createBankAccount($this->unit, 'Original Account');

        $this->actingAs($this->administrator)
            ->put(route('clinic.finance.bank-accounts.update', [
                'unit' => $this->unit->id,
                'account' => $account->id,
            ]), [
                'account_name' => 'Updated Operating Account',
                'bank_name' => 'Updated Bank',
                'account_holder_name' => 'Clinic Holder',
                'account_type' => 'savings',
                'currency' => 'INR',
                'opening_balance' => '500.00',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $account->refresh();

        $this->assertSame('Updated Operating Account', $account->account_name);
        $this->assertSame('123456789', $account->account_number_encrypted);
        $this->assertSame('6789', $account->account_number_last4);

        $this->assertDatabaseHas('bank_account_audit_events', [
            'bank_account_id' => $account->id,
            'action' => 'updated',
        ]);
    }

    public function test_administrator_can_deactivate_and_reactivate_account(): void
    {
        $account = $this->createBankAccount($this->unit, 'Status Account');

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.bank-accounts.status', [
                'unit' => $this->unit->id,
                'account' => $account->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('bank_accounts', [
            'id' => $account->id,
            'unit_id' => $this->unit->id,
            'is_active' => false,
        ]);

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.bank-accounts.status', [
                'unit' => $this->unit->id,
                'account' => $account->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('bank_accounts', [
            'id' => $account->id,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('bank_account_audit_events', [
            'bank_account_id' => $account->id,
            'action' => 'deactivated',
        ]);

        $this->assertDatabaseHas('bank_account_audit_events', [
            'bank_account_id' => $account->id,
            'action' => 'activated',
        ]);
    }

    public function test_user_without_bank_management_permission_can_view_but_cannot_create(): void
    {
        $viewer = $this->createClinicUser(
            'bank-viewer',
            ['finance.view'],
            'Bank Viewer'
        );

        $this->actingAs($viewer)
            ->get(route('clinic.finance.bank-accounts.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageBankAccounts', false)
            );

        $this->actingAs($viewer)
            ->post(route('clinic.finance.bank-accounts.store', [
                'unit' => $this->unit->id,
            ]), [
                'account_name' => 'Not Allowed',
                'bank_name' => 'Example Bank',
                'account_type' => 'checking',
                'currency' => 'INR',
                'opening_balance' => '0.00',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('bank_accounts', 0);
    }

    public function test_user_without_finance_view_permission_cannot_view_bank_accounts(): void
    {
        $user = $this->createClinicUser(
            'bank-no-view',
            ['finance.manage_bank_accounts'],
            'Bank Manager Without View'
        );

        $this->actingAs($user)
            ->get(route('clinic.finance.bank-accounts.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertForbidden();
    }

    public function test_foreign_clinic_account_cannot_be_updated_or_deactivated(): void
    {
        $foreignUser = User::create([
            'name' => 'Other Clinic User',
            'email' => 'other-bank-user@example.test',
            'password' => 'test-password',
        ]);

        $this->network->users()->attach($foreignUser->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->otherUnit->users()->attach($foreignUser->id, [
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $foreignAccount = BankAccount::create([
            'unit_id' => $this->otherUnit->id,
            'created_by' => $foreignUser->id,
            'account_name' => 'Private Other Clinic Account',
            'bank_name' => 'Other Bank',
            'account_number_encrypted' => '987654321',
            'account_number_last4' => '4321',
            'account_type' => 'checking',
            'currency' => 'USD',
            'opening_balance' => '100.00',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->put(route('clinic.finance.bank-accounts.update', [
                'unit' => $this->unit->id,
                'account' => $foreignAccount->id,
            ]), [
                'account_name' => 'Attempted Update',
                'bank_name' => 'Attempted Bank',
                'account_type' => 'checking',
                'currency' => 'INR',
                'opening_balance' => '0.00',
            ])
            ->assertNotFound();

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.bank-accounts.status', [
                'unit' => $this->unit->id,
                'account' => $foreignAccount->id,
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('bank_accounts', [
            'id' => $foreignAccount->id,
            'unit_id' => $this->otherUnit->id,
            'account_name' => 'Private Other Clinic Account',
            'is_active' => true,
        ]);
    }

    private function createBankAccount(Unit $unit, string $name): BankAccount
    {
        return BankAccount::create([
            'unit_id' => $unit->id,
            'created_by' => $this->administrator->id,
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
        $user = User::create([
            'name' => $roleName,
            'email' => $suffix . '@bank-tests.example.test',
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
