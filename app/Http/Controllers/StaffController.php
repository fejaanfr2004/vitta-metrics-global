<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    // Get the clinic established by SetActiveTenant.
    private function activeUnit(Request $request): Unit
    {
        $unit = $request->attributes->get('activeUnit');

        abort_unless($unit instanceof Unit, 404, 'Active clinic not found.');

        return $unit;
    }

    // Only clinic administrators with this permission can manage staff.
    private function authorizeManager(Request $request): void
    {
        abort_unless(
            $request->user()->can('clinic_users.manage'),
            403,
            'You cannot manage clinic staff.'
        );
    }

    // Only Doctor and Receptionist roles can be assigned through this module.
    private function assignableRoles(Unit $unit)
    {
        return Role::query()
            ->where('tenant_id', $unit->id)
            ->where('guard_name', 'web')
            ->whereIn('name', ['Doctor', 'Receptionist'])
            ->orderBy('name')
            ->get();
    }

    // Retrieve a staff member through the active clinic relationship.
    private function staffMember(Unit $unit, int $staffId): User
    {
        return $unit->users()
            ->where('users.id', $staffId)
            ->firstOrFail();
    }

    // Format staff information for the Vue pages.
    private function staffData(User $staff): array
    {
        $staff->unsetRelation('roles');
        $roles = $staff->getRoleNames()->values();

        return [
            'id' => $staff->id,
            'name' => $staff->name,
            'email' => $staff->email,
            'role' => $roles->first() ?? 'Unassigned',
            'status' => $staff->pivot?->status,
            'joined_at' => $staff->pivot?->joined_at,
        ];
    }

    // Display clinic staff.
    public function index(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $search = trim((string) $request->query('search', ''));
        $roleFilter = $request->query('role');
        $statusFilter = $request->query('status');

        $query = $unit->users()
            ->orderBy('users.name');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('users.name', 'like', "%{$search}%")
                    ->orWhere('users.email', 'like', "%{$search}%");
            });
        }

        if (in_array($statusFilter, ['active', 'inactive'], true)) {
            $query->wherePivot('status', $statusFilter);
        }

        if (is_string($roleFilter) && $roleFilter !== '') {
            $query->whereHas('roles', function ($roles) use ($unit, $roleFilter) {
                $roles->where('roles.tenant_id', $unit->id)
                    ->where('roles.name', $roleFilter);
            });
        }

        $staff = $query->paginate(10)->withQueryString();

        $staff->getCollection()->transform(
            fn (User $member) => $this->staffData($member)
        );

        return Inertia::render('Clinic/Staff/Index', [
            'unit' => $unit->only(['id', 'name']),
            'staff' => $staff,
            'roles' => $this->assignableRoles($unit)
                ->pluck('name')
                ->values(),
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    // Display the staff registration form.
    public function create(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $roles = $this->assignableRoles($unit);

        abort_if(
            $roles->isEmpty(),
            409,
            'No Doctor or Receptionist roles are configured for this clinic.'
        );

        return Inertia::render('Clinic/Staff/Create', [
            'unit' => $unit->only(['id', 'name']),
            'roles' => $roles->pluck('name')->values(),
        ]);
    }

    // Register a new staff account for the active clinic.
    public function store(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $roles = $this->assignableRoles($unit);
        $allowedRoleNames = $roles->pluck('name')->all();

        abort_if(
            empty($allowedRoleNames),
            409,
            'No staff roles are configured for this clinic.'
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', Rule::in($allowedRoleNames)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($unit, $validated, $roles) {
            $staff = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            // Add membership to the parent network when applicable.
            if ($unit->network) {
                $unit->network->users()->attach($staff->id, [
                    'status' => 'active',
                    'joined_at' => now(),
                ]);
            }

            // Add membership to this clinic.
            $unit->users()->attach($staff->id, [
                'status' => 'active',
                'joined_at' => now(),
            ]);

            // Assign only a role belonging to this clinic.
            $role = $roles->firstWhere('name', $validated['role']);

            abort_unless($role, 422, 'Selected clinic role is unavailable.');

            $staff->assignRole($role);
        });

        return redirect()
            ->route('clinic.staff.index', ['unit' => $unit->id])
            ->with('success', 'Staff account registered successfully.');
    }

    // Display a clinic staff profile.
    public function show(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $staffId = (int) $request->route('staff');
        $staff = $this->staffMember($unit, $staffId);

        $data = $this->staffData($staff);

        return Inertia::render('Clinic/Staff/Show', [
            'unit' => $unit->only(['id', 'name']),
            'staff' => $data,
            'canEditRole' => in_array(
                $data['role'],
                ['Doctor', 'Receptionist'],
                true
            ),
            'isCurrentUser' => $staff->id === $request->user()->id,
        ]);
    }

    // Display the staff role editing form.
    public function edit(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $staffId = (int) $request->route('staff');
        $staff = $this->staffMember($unit, $staffId);

        $data = $this->staffData($staff);

        abort_unless(
            in_array($data['role'], ['Doctor', 'Receptionist'], true),
            403,
            'Clinic administrator roles cannot be changed here.'
        );

        return Inertia::render('Clinic/Staff/Edit', [
            'unit' => $unit->only(['id', 'name']),
            'staff' => $data,
            'roles' => $this->assignableRoles($unit)
                ->pluck('name')
                ->values(),
        ]);
    }

    // Update a staff member's clinic-specific role.
    public function update(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $staffId = (int) $request->route('staff');
        $staff = $this->staffMember($unit, $staffId);

        $currentRole = $this->staffData($staff)['role'];

        abort_unless(
            in_array($currentRole, ['Doctor', 'Receptionist'], true),
            403,
            'Clinic administrator roles cannot be changed here.'
        );

        $allowedRoleNames = $this->assignableRoles($unit)
            ->pluck('name')
            ->all();

        $validated = $request->validate([
            'role' => ['required', Rule::in($allowedRoleNames)],
        ]);

        $role = $this->assignableRoles($unit)
            ->firstWhere('name', $validated['role']);

        abort_unless($role, 422, 'Selected clinic role is unavailable.');

        $staff->syncRoles([$role]);

        return redirect()
            ->route('clinic.staff.show', [
                'unit' => $unit->id,
                'staff' => $staff->id,
            ])
            ->with('success', 'Staff role updated successfully.');
    }

    // Activate or deactivate a staff member's clinic membership.
    public function updateStatus(Request $request)
    {
        $unit = $this->activeUnit($request);
        $this->authorizeManager($request);

        $staffId = (int) $request->route('staff');
        $staff = $this->staffMember($unit, $staffId);

        abort_if(
            $staff->id === $request->user()->id,
            403,
            'You cannot change your own clinic membership status.'
        );

        $currentRole = $this->staffData($staff)['role'];

        abort_unless(
            in_array($currentRole, ['Doctor', 'Receptionist'], true),
            403,
            'Clinic administrator membership cannot be changed here.'
        );

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $unit->users()->updateExistingPivot($staff->id, [
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('clinic.staff.show', [
                'unit' => $unit->id,
                'staff' => $staff->id,
            ])
            ->with(
                'success',
                $validated['status'] === 'active'
                    ? 'Staff clinic access activated.'
                    : 'Staff clinic access deactivated.'
            );
    }
}
