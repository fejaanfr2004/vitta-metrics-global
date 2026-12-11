<?php

namespace App\Http\Middleware;

use App\Models\Unit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class SetActiveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        // Get the authenticated user.
        $user = $request->user();

        abort_unless($user, 401);

        // Retrieve the clinic ID from the route.
        $unitParameter = $request->route('unit');

        if ($unitParameter instanceof Unit) {
            $unit = $unitParameter->loadMissing('network');
        } elseif (is_numeric($unitParameter)) {
            $unit = Unit::with('network')
                ->findOrFail((int) $unitParameter);
        } else {
            abort(404, 'Clinic not found.');
        }

        // Check whether the clinic is active.
        abort_unless(
            $unit->status === 'active',
            403,
            'This clinic is currently suspended.'
        );

        // Check whether the parent network is active.
        $network = $unit->network;

        if ($network) {
            abort_unless(
                $network->status === 'active',
                403,
                'The parent healthcare network is suspended.'
            );
        }

        // Verify active clinic membership.
        $hasClinicMembership = DB::table('unit_user')
            ->where('unit_id', $unit->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        abort_unless(
            $hasClinicMembership,
            403,
            'You are not authorized to access this clinic.'
        );

        // Verify active network membership when applicable.
        if ($network) {
            $hasNetworkMembership = DB::table('network_user')
                ->where('network_id', $network->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->exists();

            abort_unless(
                $hasNetworkMembership,
                403,
                'You are not authorized to access this network.'
            );
        }

        // Activate the selected clinic as the Spatie tenant.
        $registrar = app(PermissionRegistrar::class);

        $previousTenantId = $registrar->getPermissionsTeamId();

        $registrar->setPermissionsTeamId($unit->id);

        // Clear previously loaded team-specific relationships.
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        // Make the active clinic available to downstream controllers.
        $request->attributes->set('activeUnit', $unit);
        $request->attributes->set('activeNetwork', $network);

        // Capture clinic-specific staff management permission.
        $request->attributes->set(
            'canManageStaff',
            $user->can('clinic_users.manage')
        );

        try {
            return $next($request);

        } finally {
            // Clear tenant-specific user relationships.
            $user->unsetRelation('roles');
            $user->unsetRelation('permissions');

            // Restore the previous tenant context.
            $registrar->setPermissionsTeamId($previousTenantId);
        }
    }
}
