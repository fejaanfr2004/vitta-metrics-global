<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = $request->user();

        $isPlatformAdministrator = $user
            ? $user->isPlatformAdministrator()
            : false;

        return [
            ...parent::share($request),

            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_platform_administrator' => $isPlatformAdministrator,
                ] : null,
            ],

            // Load workspace information after clinic middleware runs.
            'workspace' => fn () => $this->workspaceData(
                $request,
                $user,
                $isPlatformAdministrator
            ),
        ];
    }

    private function workspaceData(
        Request $request,
        $user,
        bool $isPlatformAdministrator
    ): array {
        $activeUnit = $request->attributes->get('activeUnit');

        $dashboardUrl = null;

        if ($user) {
            if ($isPlatformAdministrator) {
                $dashboardUrl = route('dashboard');
            } elseif ($activeUnit) {
                $dashboardUrl = route('clinic.dashboard', [
                    'unit' => $activeUnit->id,
                ]);
            }
        }

        return [
            'unit' => $activeUnit ? [
                'id' => $activeUnit->id,
                'name' => $activeUnit->name,
            ] : null,

            'dashboard_url' => $dashboardUrl,
            'can_manage_staff' => (bool) $request->attributes->get('canManageStaff', false),
            'can_view_appointments' => $user ? $user->can('appointments.view') : false,
            'can_manage_appointments' => $user ? $user->can('appointments.manage') : false,
            'can_view_crm' => $user ? $user->can('crm.view') : false,
            'can_view_finance' => $user ? $user->can('finance.view') : false,
            'can_manage_recall' => $user ? $user->can('crm.manage_recall') : false,
            'can_manage_campaigns' => $user ? $user->can('crm.manage_campaigns') : false,
        ];
    }
}
