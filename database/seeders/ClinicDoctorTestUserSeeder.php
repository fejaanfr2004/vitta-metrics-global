<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClinicDoctorTestUserSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::with('network')->findOrFail(1);
        $network = $unit->network;

        if (! $network || $unit->status !== 'active' || $network->status !== 'active') {
            throw new \RuntimeException('Clinic and network must be active.');
        }

        $email = 'jaipur.doctor@example.test';
        $temporaryPassword = Str::random(48);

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
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Jaipur Test Doctor',
                        'password' => $temporaryPassword,
                    ]
                );

                if ($user->isPlatformAdministrator()) {
                    throw new \RuntimeException(
                        'Test Doctor cannot be a Platform Administrator.'
                    );
                }

                $existingRoles = $user->getRoleNames()->all();

                if ($existingRoles && ! in_array('Doctor', $existingRoles, true)) {
                    throw new \RuntimeException(
                        'The test Doctor email already belongs to a different role.'
                    );
                }

                $networkMembership = DB::table('network_user')
                    ->where('network_id', $network->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($networkMembership && $networkMembership->status !== 'active') {
                    throw new \RuntimeException('Network membership is inactive.');
                }

                $clinicMembership = DB::table('unit_user')
                    ->where('unit_id', $unit->id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($clinicMembership && $clinicMembership->status !== 'active') {
                    throw new \RuntimeException('Clinic membership is inactive.');
                }

                if (! $networkMembership) {
                    $network->users()->attach($user->id, [
                        'status' => 'active',
                        'joined_at' => now(),
                    ]);
                }

                if (! $clinicMembership) {
                    $unit->users()->attach($user->id, [
                        'status' => 'active',
                        'joined_at' => now(),
                    ]);
                }

                $role = Role::query()
                    ->where('tenant_id', $unit->id)
                    ->where('name', 'Doctor')
                    ->where('guard_name', 'web')
                    ->firstOrFail();

                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                $user->assignRole($role);

                return $user;
            });

        } finally {
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();
        }

        $this->command->info('Doctor test account configured successfully.');
        $this->command->info('User ID: ' . $user->id);
        $this->command->info('Email: ' . $user->email);

        if ($user->wasRecentlyCreated) {
            $this->command->warn(
                'Temporary password (save privately): ' . $temporaryPassword
            );
        } else {
            $this->command->comment(
                'Existing Doctor account reused. Password unchanged.'
            );
        }
    }
}
