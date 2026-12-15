<?php

namespace Tests\Feature;

use App\Models\FinancialCategory;
use App\Models\FinancialEntry;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FinancialEntryControllerTest extends TestCase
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
            'name' => 'Financial Entry Test Network',
            'slug' => 'financial-entry-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Financial Entry Test Clinic',
            'slug' => 'financial-entry-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Financial Entry Clinic',
            'slug' => 'other-financial-entry-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        foreach (['finance.view', 'finance.create'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'finance-entry-admin',
            ['finance.view', 'finance.create'],
            'Financial Entry Administrator'
        );
    }

    public function test_transaction_list_only_displays_entries_from_the_active_clinic(): void
    {
        $category = $this->createCategory($this->unit, 'Consultations', 'income');
        $foreignCategory = $this->createCategory($this->otherUnit, 'Foreign Income', 'income');

        // The creator must also belong to the clinic that owns the entry.
        $this->otherUnit->users()->syncWithoutDetaching([
            $this->administrator->id => [
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);

        $ownEntry = $this->createEntry(
            $this->unit,
            $this->administrator,
            $category,
            'Clinic consultation revenue'
        );

        $this->createEntry(
            $this->otherUnit,
            $this->administrator,
            $foreignCategory,
            'Other clinic private revenue'
        );

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.entries.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/Entries/Index')
                ->where('unit.id', $this->unit->id)
                ->has('entries.data', 1)
                ->where('entries.data.0.id', $ownEntry->id)
                ->where('entries.data.0.description', 'Clinic consultation revenue')
                ->where('canCreateEntry', true)
            );
    }

    public function test_transaction_list_supports_type_and_search_filters(): void
    {
        $incomeCategory = $this->createCategory($this->unit, 'Consultations', 'income');
        $expenseCategory = $this->createCategory($this->unit, 'Staff Salaries', 'expense');

        $this->createEntry(
            $this->unit,
            $this->administrator,
            $incomeCategory,
            'General consultation'
        );

        $matchingExpense = $this->createEntry(
            $this->unit,
            $this->administrator,
            $expenseCategory,
            'Monthly staff salary',
            'expense'
        );

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.entries.index', [
                'unit' => $this->unit->id,
                'type' => 'expense',
                'search' => 'staff',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.id', $matchingExpense->id)
                ->where('filters.type', 'expense')
                ->where('filters.search', 'staff')
            );
    }

    public function test_create_page_only_displays_active_categories_from_the_active_clinic(): void
    {
        $activeCategory = $this->createCategory($this->unit, 'Consultations', 'income');

        $inactiveCategory = $this->createCategory($this->unit, 'Old Consultations', 'income');
        $inactiveCategory->update(['is_active' => false]);

        $this->createCategory($this->otherUnit, 'Other Clinic Income', 'income');

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.entries.create', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/Entries/Create')
                ->has('categories', 1)
                ->where('categories.0.id', $activeCategory->id)
                ->where('categories.0.name', 'Consultations')
                ->where('unit.id', $this->unit->id)
                ->has('today')
            );
    }

    public function test_administrator_can_create_income_entry_with_audit_event_and_encrypted_notes(): void
    {
        $category = $this->createCategory($this->unit, 'Consultations', 'income');

        $response = $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), [
                'entry_type' => 'income',
                'category_id' => $category->id,
                'description' => '  General consultation  ',
                'counterparty' => 'Test Patient',
                'reference' => 'INV-TEST-001',
                'amount' => '1500.50',
                'currency' => 'INR',
                'entry_date' => '2026-12-15',
                'due_date' => '2026-12-20',
                'notes' => 'Confidential finance note',
            ]);

        $response
            ->assertRedirect(route('clinic.finance.entries.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertSessionHas('success');

        $entry = FinancialEntry::query()
            ->where('unit_id', $this->unit->id)
            ->where('reference', 'INV-TEST-001')
            ->firstOrFail();

        $this->assertSame('General consultation', $entry->description);
        $this->assertSame('1500.50', $entry->amount);
        $this->assertSame('INR', $entry->currency);
        $this->assertSame('income', $entry->entry_type);
        $this->assertSame('posted', $entry->status);
        $this->assertSame('Confidential finance note', $entry->notes);

        $this->assertDatabaseHas('financial_entries', [
            'id' => $entry->id,
            'unit_id' => $this->unit->id,
            'category_id' => $category->id,
            'created_by' => $this->administrator->id,
            'amount' => '1500.50',
        ]);

        $this->assertDatabaseHas('financial_audit_events', [
            'unit_id' => $this->unit->id,
            'financial_entry_id' => $entry->id,
            'recorded_by' => $this->administrator->id,
            'action' => 'created',
        ]);

        $storedNotes = $entry->getRawOriginal('notes');

        $this->assertNotSame('Confidential finance note', $storedNotes);
        $this->assertSame(
            'Confidential finance note',
            $entry->fresh()->notes
        );

        $this->assertSame(1, $entry->auditEvents()->count());
    }

    public function test_expense_entry_can_be_created(): void
    {
        $category = $this->createCategory($this->unit, 'Staff Salaries', 'expense');

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), [
                'entry_type' => 'expense',
                'category_id' => $category->id,
                'description' => 'Monthly staff salary',
                'amount' => '25000.00',
                'currency' => 'INR',
                'entry_date' => '2026-12-15',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('financial_entries', [
            'unit_id' => $this->unit->id,
            'category_id' => $category->id,
            'entry_type' => 'expense',
            'description' => 'Monthly staff salary',
            'amount' => '25000.00',
            'currency' => 'INR',
        ]);

        $this->assertDatabaseHas('financial_audit_events', [
            'unit_id' => $this->unit->id,
            'action' => 'created',
        ]);
    }

    public function test_foreign_clinic_category_is_rejected_when_creating_an_entry(): void
    {
        $foreignCategory = $this->createCategory(
            $this->otherUnit,
            'Other Clinic Income',
            'income'
        );

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), [
                'entry_type' => 'income',
                'category_id' => $foreignCategory->id,
                'description' => 'Attempted foreign category entry',
                'amount' => '1000.00',
                'currency' => 'INR',
                'entry_date' => '2026-12-15',
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('financial_entries', 0);
        $this->assertDatabaseCount('financial_audit_events', 0);
    }

    public function test_inactive_or_wrong_type_category_is_rejected(): void
    {
        $inactiveCategory = $this->createCategory(
            $this->unit,
            'Inactive Income',
            'income'
        );

        $inactiveCategory->update(['is_active' => false]);

        $expenseCategory = $this->createCategory(
            $this->unit,
            'Staff Salaries',
            'expense'
        );

        $payload = [
            'entry_type' => 'income',
            'description' => 'Invalid category transaction',
            'amount' => '1000.00',
            'currency' => 'INR',
            'entry_date' => '2026-12-15',
        ];

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), $payload + [
                'category_id' => $inactiveCategory->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), $payload + [
                'category_id' => $expenseCategory->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('financial_entries', 0);
    }

    public function test_invalid_amount_currency_and_due_date_are_rejected(): void
    {
        $category = $this->createCategory($this->unit, 'Consultations', 'income');

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), [
                'entry_type' => 'income',
                'category_id' => $category->id,
                'description' => 'Invalid financial entry',
                'amount' => '-100',
                'currency' => 'inr',
                'entry_date' => '2026-12-15',
                'due_date' => '2026-12-14',
            ])
            ->assertSessionHasErrors([
                'amount',
                'currency',
                'due_date',
            ]);

        $this->assertDatabaseCount('financial_entries', 0);
    }

    public function test_user_without_finance_create_permission_cannot_create_entries(): void
    {
        $viewer = $this->createClinicUser(
            'finance-entry-viewer',
            ['finance.view'],
            'Financial Entry Viewer'
        );

        $category = $this->createCategory($this->unit, 'Consultations', 'income');

        $this->actingAs($viewer)
            ->get(route('clinic.finance.entries.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canCreateEntry', false)
            );

        $this->actingAs($viewer)
            ->get(route('clinic.finance.entries.create', [
                'unit' => $this->unit->id,
            ]))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post(route('clinic.finance.entries.store', [
                'unit' => $this->unit->id,
            ]), [
                'entry_type' => 'income',
                'category_id' => $category->id,
                'description' => 'Unauthorised transaction',
                'amount' => '1000.00',
                'currency' => 'INR',
                'entry_date' => '2026-12-15',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('financial_entries', 0);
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
        User $creator,
        FinancialCategory $category,
        string $description,
        string $type = 'income'
    ): FinancialEntry {
        return FinancialEntry::create([
            'unit_id' => $unit->id,
            'category_id' => $category->id,
            'created_by' => $creator->id,
            'entry_type' => $type,
            'description' => $description,
            'amount' => '1000.00',
            'currency' => 'INR',
            'entry_date' => '2026-12-15',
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
