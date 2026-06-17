<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds all roles and permissions, then wires them together.
 *
 * WHY seed permissions from a structured array rather than individual inserts:
 * The permission list is the single source of truth. Defining it as a
 * nested array makes it easy to see at a glance which permissions exist,
 * add new ones, and check that no group is missing a CRUD operation.
 */
class RoleAndPermissionSeeder extends Seeder
{
    /** Full permission manifest — group → list of permission names */
    private array $permissions = [
        'User Management' => [
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
        ],
        'Role Management' => [
            'roles.view',
            'roles.manage',
        ],
        'Patient Management' => [
            'patients.view',
            'patients.create',
            'patients.edit',
            'patients.delete',
        ],
        'Doctor Management' => [
            'doctors.view',
            'doctors.create',
            'doctors.edit',
            'doctors.delete',
            'schedules.manage',
        ],
        'Queue Management' => [
            'queues.view',
            'queues.create',
            'queues.manage',  // call, skip, cancel
        ],
        'Medical Records' => [
            'records.view',
            'records.create',
            'records.edit',
        ],
        'Prescriptions' => [
            'prescriptions.view',
            'prescriptions.create',
            'prescriptions.dispense',
        ],
        'Reports' => [
            'reports.view',
        ],
    ];

    /** Role → array of permission names they receive */
    private array $rolePermissions = [
        'admin' => '*',   // wildcard — receives all permissions
        'doctor' => [
            'patients.view',
            'queues.view', 'queues.manage',
            'records.view', 'records.create', 'records.edit',
            'prescriptions.view', 'prescriptions.create',
            'reports.view',
        ],
        'nurse' => [
            'patients.view', 'patients.create', 'patients.edit',
            'queues.view', 'queues.create', 'queues.manage',
            'records.view',
        ],
        'receptionist' => [
            'patients.view', 'patients.create', 'patients.edit',
            'queues.view', 'queues.create',
            'reports.view',
        ],
        'cashier' => [
            'patients.view',
            'prescriptions.view', 'prescriptions.dispense',
            'reports.view',
        ],
    ];

    public function run(): void
    {
        // 1. Create all roles
        $roles = [
            ['name' => 'admin',        'label' => 'Administrator'],
            ['name' => 'doctor',       'label' => 'Doctor / Dokter'],
            ['name' => 'nurse',        'label' => 'Nurse / Perawat'],
            ['name' => 'receptionist', 'label' => 'Receptionist / Resepsionis'],
            ['name' => 'cashier',      'label' => 'Cashier / Kasir'],
        ];

        foreach ($roles as $roleData) {
            Role::firstOrCreate(['name' => $roleData['name']], $roleData);
        }

        // 2. Create all permissions
        $allPermissionNames = [];
        foreach ($this->permissions as $group => $names) {
            foreach ($names as $name) {
                Permission::firstOrCreate(
                    ['name' => $name],
                    ['group' => $group]
                );
                $allPermissionNames[] = $name;
            }
        }

        // 3. Assign permissions to roles
        foreach ($this->rolePermissions as $roleName => $permNames) {
            $role = Role::whereName($roleName)->first();
            if (! $role) {
                continue;
            }

            $names = $permNames === '*' ? $allPermissionNames : $permNames;
            $ids   = Permission::whereIn('name', $names)->pluck('id');
            $role->permissions()->sync($ids);
        }

        $this->command->info('Roles and permissions seeded successfully.');
    }
}