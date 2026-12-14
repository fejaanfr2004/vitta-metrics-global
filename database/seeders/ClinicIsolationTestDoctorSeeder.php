<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClinicIsolationTestDoctorSeeder extends Seeder
{
    public function run(): void
    {
        $unit = Unit::with('network')->findOrFail(2);
        $network = $unit->network;

        if (! $network || $unit->status !== 'active' || $network->status !== 'active') {
            throw new \RuntimeException('Clinic 2 and its network must be active.');
        }

        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        $registrar->setPermissionsTeamId(2);

        try {
            DB::transaction(function () use ($unit, $network, $registrar) {
                $email = 'fejaan.clinic2.doctor@example.test';

                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Fejaan Test Clinic Doctor',
                        'password' => Str::random(64),
                    ]
                );

                if ($user->isPlatformAdministrator()) {
                    throw new \RuntimeException(
                        'The test Doctor cannot be a Platform Administrator.'
                    );
                }

                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');

                $existingRoles = $user->getRoleNames()->all();

                if ($existingRoles && ! in_array('Doctor', $existingRoles, true)) {
                    throw new \RuntimeException(
                        'The test email already belongs to a different clinic role.'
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

                $permissionNames = [
                    'dashboard.view',
                    'patients.view',
                    'patient_consents.view',
                    'appointments.view',
                    'medical_records.view',
                    'medical_records.create',
                    'medical_records.update',
                ];

                foreach ($permissionNames as $permissionName) {
                    Permission::firstOrCreate([
                        'name' => $permissionName,
                        'guard_name' => 'web',
                    ]);
                }

                $registrar->forgetCachedPermissions();

                $role = Role::firstOrCreate([
                    'tenant_id' => $unit->id,
                    'name' => 'Doctor',
                    'guard_name' => 'web',
                ]);

                $role->syncPermissions($permissionNames);

                $user->unsetRelation('roles');
                $user->unsetRelation('permissions');
                $user->assignRole($role);

                $this->command->info('Clinic 2 Doctor configured successfully.');
                $this->command->info('User ID: ' . $user->id);
                $this->command->info('Email: ' . $user->email);
                $this->command->info(
                    'New account created: ' . ($user->wasRecentlyCreated ? 'Yes' : 'No')
                );
            });

        } finally {
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();
        }
    }
}
