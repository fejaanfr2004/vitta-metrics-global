<?php

namespace Tests\Feature;

use App\Models\FinancialCategory;
use App\Models\Network;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FinanceCategoryControllerTest extends TestCase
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
            'name' => 'Finance Test Network',
            'slug' => 'finance-test-network',
            'status' => 'active',
        ]);

        $this->unit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Finance Test Clinic',
            'slug' => 'finance-test-clinic',
            'status' => 'active',
            'timezone' => 'Asia/Kolkata',
        ]);

        $this->otherUnit = Unit::create([
            'network_id' => $this->network->id,
            'name' => 'Other Finance Clinic',
            'slug' => 'other-finance-clinic',
            'status' => 'active',
            'timezone' => 'UTC',
        ]);

        foreach (['finance.view', 'finance.manage_categories'] as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $this->administrator = $this->createClinicUser(
            'finance-admin',
            ['finance.view', 'finance.manage_categories'],
            'Finance Clinic Administrator'
        );
    }

    public function test_category_page_displays_clinic_categories_and_subcategories(): void
    {
        $parent = $this->unit->financialCategories()->create([
            'name' => 'Consultations',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $parent->children()->create([
            'unit_id' => $this->unit->id,
            'name' => 'General Consultation',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->get(route('clinic.finance.categories.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clinic/Finance/Categories')
                ->where('unit.id', $this->unit->id)
                ->has('categories', 1)
                ->where('categories.0.name', 'Consultations')
                ->where('categories.0.children.0.name', 'General Consultation')
                ->where('canManageCategories', true)
            );
    }

    public function test_administrator_can_create_parent_and_subcategory(): void
    {
        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Consultations',
                'entry_type' => 'income',
                'description' => 'Clinical consultation revenue',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $parent = FinancialCategory::query()
            ->where('unit_id', $this->unit->id)
            ->where('name', 'Consultations')
            ->firstOrFail();

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'General Consultation',
                'entry_type' => 'income',
                'parent_id' => $parent->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('financial_categories', [
            'unit_id' => $this->unit->id,
            'parent_id' => $parent->id,
            'name' => 'General Consultation',
            'entry_type' => 'income',
        ]);
    }

    public function test_duplicate_category_name_and_type_are_rejected(): void
    {
        $this->unit->financialCategories()->create([
            'name' => 'Consultations',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'consultations',
                'entry_type' => 'income',
            ])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('financial_categories', 1);
    }

    public function test_subcategory_must_have_a_valid_parent_from_the_same_clinic_and_type(): void
    {
        $foreignParent = $this->otherUnit->financialCategories()->create([
            'name' => 'Foreign Income Category',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $expenseParent = $this->unit->financialCategories()->create([
            'name' => 'Clinic Expenses',
            'entry_type' => 'expense',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Foreign Child',
                'entry_type' => 'income',
                'parent_id' => $foreignParent->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Wrong Type Child',
                'entry_type' => 'income',
                'parent_id' => $expenseParent->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseCount('financial_categories', 2);
    }

    public function test_subcategories_cannot_have_their_own_subcategories(): void
    {
        $parent = $this->unit->financialCategories()->create([
            'name' => 'Consultations',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $child = $parent->children()->create([
            'unit_id' => $this->unit->id,
            'name' => 'General Consultation',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Nested Category',
                'entry_type' => 'income',
                'parent_id' => $child->id,
            ])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseCount('financial_categories', 2);
    }

    public function test_user_without_category_management_permission_cannot_create_categories(): void
    {
        $viewer = $this->createClinicUser(
            'finance-viewer',
            ['finance.view'],
            'Finance Viewer'
        );

        $this->actingAs($viewer)
            ->get(route('clinic.finance.categories.index', [
                'unit' => $this->unit->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canManageCategories', false)
            );

        $this->actingAs($viewer)
            ->post(route('clinic.finance.categories.store', [
                'unit' => $this->unit->id,
            ]), [
                'name' => 'Unauthorised Category',
                'entry_type' => 'income',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('financial_categories', 0);
    }

    public function test_foreign_clinic_category_cannot_be_updated(): void
    {
        $foreignCategory = $this->otherUnit->financialCategories()->create([
            'name' => 'Private Other Clinic Category',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->put(route('clinic.finance.categories.update', [
                'unit' => $this->unit->id,
                'category' => $foreignCategory->id,
            ]), [
                'name' => 'Changed Category',
                'entry_type' => 'income',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('financial_categories', [
            'id' => $foreignCategory->id,
            'unit_id' => $this->otherUnit->id,
            'name' => 'Private Other Clinic Category',
        ]);
    }

    public function test_parent_with_active_subcategories_cannot_be_deactivated(): void
    {
        $parent = $this->unit->financialCategories()->create([
            'name' => 'Consultations',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $child = $parent->children()->create([
            'unit_id' => $this->unit->id,
            'name' => 'General Consultation',
            'entry_type' => 'income',
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.categories.status', [
                'unit' => $this->unit->id,
                'category' => $parent->id,
            ]))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('financial_categories', [
            'id' => $parent->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.categories.status', [
                'unit' => $this->unit->id,
                'category' => $child->id,
            ]))
            ->assertRedirect();

        $this->actingAs($this->administrator)
            ->patch(route('clinic.finance.categories.status', [
                'unit' => $this->unit->id,
                'category' => $parent->id,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('financial_categories', [
            'id' => $parent->id,
            'is_active' => false,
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
