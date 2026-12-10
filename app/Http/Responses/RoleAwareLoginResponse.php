<?php

namespace App\Http\Responses;

use App\Support\UserDashboardRedirector;
use Laravel\Fortify\Contracts\LoginResponse;

class RoleAwareLoginResponse implements LoginResponse
{
    public function toResponse($request)
    {
        $destination = UserDashboardRedirector::destinationFor(
            $request->user()
        );

        // Return a JSON redirect for JSON requests.
        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => $destination,
            ]);
        }

        // Normal browser and Inertia requests.
        return redirect()->to($destination);
    }
}
