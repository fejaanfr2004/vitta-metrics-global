<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClinicTestUserSeeder extends Seeder
{
    public function run(): void
    {
        // Select Jaipur Central Clinic.
        $unit = Unit::with('network')->findOrFail(1);
        $network = $unit->network;

        if (! $network) {
            throw new \RuntimeException('Clinic has no parent network.');
        }

        if ($unit->status !== 'active' || $network->status !== 'active') {
            throw new \RuntimeException(
                'Clinic and network must both be active.'
            );
        }

        $email = 'jaipur.clinic.admin@example.test';
        $temporaryPassword = Str::random(40);

        $registrar = app(PermissionRegistrar::class);

        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId($unit->id);

        try {
            $user = DB::transaction(function () use (
                $email,
                $temporaryPassword,
                $network,
                $unit
            ) {
                // Create or retrieve the test account.
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Jaipur Clinic Administrator',
                        'password' => $temporaryPassword,
                    ]
                );

                // Protect the Platform Administrator account.
                if ($user->isPlatformAdministrator()) {
                    throw new \RuntimeException(
                        'Test account cannot be a Platform Administrator.'
                    );
                }

                // Check existing network membership.
                $networkMembership = DB::table('network_user')
                    ->where('network_id', $network->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($networkMembership && $networkMembership->status !== 'active') {
                    throw new \RuntimeException(
                        'Network membership is inactive.'
                    );
                }

                // Check existing clinic membership.
                $clinicMembership = DB::table('unit_user')
                    ->where('unit_id', $unit->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($clinicMembership && $clinicMembership->status !== 'active') {
                    throw new \RuntimeException(
                        'Clinic membership is inactive.'
                    );
                }

                // Create network membership if missing.
                if (! $networkMembership) {
                    $network->users()->attach($user->id, [
                        'status' => 'active',
                        'joined_at' => now(),
                    ]);
                }

                // Create clinic membership if missing.
                if (! $clinicMembership) {
                    $unit->users()->attach($user->id, [
                        'status' => 'active',
                        'joined_at' => now(),
                    ]);
                }

                // Find the role belonging to Jaipur Clinic.
                $role = Role::query()
                    ->where('tenant_id', $unit->id)
                    ->where('name', 'Clinic Administrator')
                    ->where('guard_name', 'web')
                    ->firstOrFail();

                // Clear previously loaded role relationships.
                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                // Assign the clinic-specific role.
                $user->assignRole($role);

                return $user;
            });

        } finally {
            // Reset Spatie tenant context.
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();
        }

        $this->command->info('Clinic Administrator configured successfully.');
        $this->command->info('User ID: ' . $user->id);
        $this->command->info('Email: ' . $user->email);

        if ($user->wasRecentlyCreated) {
            $this->command->warn(
                'Temporary password: ' . $temporaryPassword
            );

            $this->command->warn(
                'Save this password securely.'
            );
        } else {
            $this->command->comment(
                'Existing test account reused. Password unchanged.'
            );
        }
    }
}
