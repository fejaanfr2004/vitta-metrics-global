<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Check whether the user is logged in.
        if (! $user) {
            return redirect()->route('login');
        }

        // Check whether the user is a Platform Administrator.
        if (! $user->isPlatformAdministrator()) {
            abort(403, 'You are not authorized to access the platform administration area.');
        }

        // Allow authorized users to continue.
        return $next($request);
    }
}
