<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class ClinicAuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);

        $registrar->setPermissionsTeamId(null);
        $registrar->forgetCachedPermissions();

        $crmPermissions = [
            'crm.view',
            'crm.create',
            'crm.update',
            'crm.assign',
            'crm.manage_tags',
            'crm.manage_activities',
            'crm.manage_recall',
            'crm.manage_campaigns',
            'crm.manage_marketing_spend',
            'crm.convert',
            'crm.delete',
        ];

        $financePermissions = [
            'finance.view',
            'finance.manage_categories',
            'finance.create',
            'finance.update',
            'finance.record_payments',
            'finance.view_audit',
            'finance.close_cash',
            'finance.manage_bank_accounts',
            'finance.import_bank_statements',
    'finance.reconcile_bank_statements',
        ];

        $permissions = array_merge($crmPermissions, $financePermissions);

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        $rolePermissions = [
            'Clinic Administrator' => $permissions,

            'Receptionist' => [
                'crm.view',
                'crm.create',
                'crm.update',
                'crm.assign',
                'crm.manage_activities',
                'crm.manage_recall',
                'crm.convert',
            ],

            'Doctor' => [],
        ];

        $configured = 0;

        try {
            foreach (Unit::query()->orderBy('id')->get() as $unit) {
                $registrar->setPermissionsTeamId($unit->id);
                $registrar->forgetCachedPermissions();

                foreach ($rolePermissions as $roleName => $permissionNames) {
                    if ($permissionNames === []) {
                        continue;
                    }

                    $role = \Spatie\Permission\Models\Role::query()
                        ->where('tenant_id', $unit->id)
                        ->where('name', $roleName)
                        ->where('guard_name', 'web')
                        ->first();

                    if (! $role) {
                        continue;
                    }

                    // Add permissions without removing existing permissions.
                    $role->givePermissionTo($permissionNames);

                    $configured++;
                }
            }
        } finally {
            $registrar->setPermissionsTeamId(null);
            $registrar->forgetCachedPermissions();
        }

        $this->command->info(
            "CRM and finance permissions added to {$configured} existing clinic roles."
        );
    }
}
