<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ClinicAuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        // Select Jaipur Central Clinic.
        $unit = Unit::findOrFail(1);

        $registrar = app(PermissionRegistrar::class);

        $registrar->forgetCachedPermissions();

        // Global permissions shared across clinics.
        $permissions = [
            'dashboard.view',

            'patients.view',
            'patients.create',
            'patients.update',
            'patient_audit.view',

            'patient_consents.view',
            'patient_consents.manage',

            'appointments.view',
            'appointments.manage',

            'medical_records.view',
            'medical_records.create',
            'medical_records.update',

            'billing.view',
            'billing.manage',

            'clinic_users.manage',
            'clinic_settings.manage',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // Select the clinic as the active Spatie team.
        $registrar->setPermissionsTeamId($unit->id);

        try {

            $rolePermissions = [

                'Clinic Administrator' => [
                    'dashboard.view',
                    'patients.view',
                    'patients.create',
                    'patients.update',
                    'patient_audit.view',
                    'patient_consents.view',
                    'patient_consents.manage',
                    'appointments.view',
                    'appointments.manage',
                    'medical_records.view',
                    'billing.view',
                    'billing.manage',
                    'clinic_users.manage',
                    'clinic_settings.manage',
                ],

                'Doctor' => [
                    'dashboard.view',
                    'patients.view',
                    'patient_consents.view',
                    'appointments.view',
                    'medical_records.view',
                    'medical_records.create',
                    'medical_records.update',
                ],

                'Receptionist' => [
                    'dashboard.view',
                    'patients.view',
                    'patients.create',
                    'patients.update',
                    'patient_consents.view',
                    'patient_consents.manage',
                    'appointments.view',
                    'appointments.manage',
                ],

            ];

            foreach ($rolePermissions as $roleName => $permissionNames) {

                // Explicitly associate each role with this clinic.
                $role = Role::firstOrCreate([
                    'tenant_id' => $unit->id,
                    'name' => $roleName,
                    'guard_name' => 'web',
                ]);

                $role->syncPermissions($permissionNames);
            }

        } finally {

            // Reset Spatie's active tenant context.
            $registrar->setPermissionsTeamId(null);

            $registrar->forgetCachedPermissions();
        }

        $this->command->info(
            'Clinic authorization configured for Unit ID ' . $unit->id
        );
    }
}
