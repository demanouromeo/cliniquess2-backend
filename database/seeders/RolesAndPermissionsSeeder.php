<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'patients.view', 'patients.manage',
            'appointments.view', 'appointments.manage',
            'consultations.view', 'consultations.manage',
            'services.manage',
            'invoices.view', 'invoices.manage',
            'payments.manage',
            'users.manage',
            'reports.view',
            'wards.manage',
            'admissions.view', 'admissions.manage',
            'laboratory.view', 'laboratory.manage',
            'imaging.view', 'imaging.manage',
            'pharmacy.view', 'pharmacy.manage',
            'prescriptions.view', 'prescriptions.manage',
            'maternity.view', 'maternity.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $rolePermissions = [
            'super-admin' => $permissions,
            'manager' => [
                'patients.view', 'appointments.view', 'consultations.view', 'services.manage', 'invoices.view', 'users.manage', 'reports.view',
                'wards.manage', 'admissions.view', 'laboratory.view', 'imaging.view', 'pharmacy.view', 'prescriptions.view', 'maternity.view',
            ],
            'doctor' => [
                'patients.view', 'patients.manage', 'appointments.view', 'consultations.view', 'consultations.manage',
                'admissions.view', 'admissions.manage', 'laboratory.view', 'laboratory.manage', 'imaging.view', 'imaging.manage',
                'pharmacy.view', 'prescriptions.view', 'prescriptions.manage', 'maternity.view', 'maternity.manage',
            ],
            'nurse' => [
                'patients.view', 'consultations.view',
                'admissions.view', 'admissions.manage', 'laboratory.view', 'imaging.view', 'pharmacy.view', 'prescriptions.view',
                'maternity.view', 'maternity.manage',
            ],
            'receptionist' => ['patients.view', 'patients.manage', 'appointments.view', 'appointments.manage', 'admissions.view'],
            'cashier' => ['patients.view', 'invoices.view', 'invoices.manage', 'payments.manage'],
            'pharmacist' => ['patients.view', 'pharmacy.view', 'pharmacy.manage', 'prescriptions.view', 'prescriptions.manage'],
            'lab-technician' => ['patients.view', 'laboratory.view', 'laboratory.manage'],
            'imaging-technician' => ['patients.view', 'imaging.view', 'imaging.manage'],
        ];

        foreach ($rolePermissions as $role => $perms) {
            Role::findOrCreate($role, 'web')->syncPermissions($perms);
        }
    }
}
