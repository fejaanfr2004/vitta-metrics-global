<?php

namespace App\Support;

use App\Models\Unit;
use App\Models\User;

class UserDashboardRedirector
{
    // Determine the correct dashboard for an authenticated user.
    public static function destinationFor(User $user): string
    {
        // Platform Administrators go to the platform dashboard.
        if ($user->isPlatformAdministrator()) {
            return route('dashboard');
        }

        // Find active clinic memberships.
        $eligibleUnits = $user->units()
            ->wherePivot('status', 'active')
            ->where('units.status', 'active')
            ->with('network')
            ->get()
            ->filter(function (Unit $unit) use ($user) {

                // Independent clinics do not need network membership.
                if ($unit->network_id === null) {
                    return true;
                }

                // Parent network must exist and be active.
                if (
                    ! $unit->network ||
                    $unit->network->status !== 'active'
                ) {
                    return false;
                }

                // Verify active membership in the parent network.
                return $user->networks()
                    ->where('networks.id', $unit->network_id)
                    ->where('networks.status', 'active')
                    ->wherePivot('status', 'active')
                    ->exists();
            })
            ->values();

        // A single eligible clinic can be opened directly.
        if ($eligibleUnits->count() === 1) {
            return route('clinic.dashboard', [
                'unit' => $eligibleUnits->first()->id,
            ]);
        }

        // No eligible clinic.
        if ($eligibleUnits->isEmpty()) {
            abort(
                403,
                'Your account has no active clinic membership.'
            );
        }

        // Multiple clinics require a selection workflow.
        abort(
            403,
            'Your account has multiple active clinic memberships. Clinic selection is required.'
        );
    }
}
