<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Demo RBAC seed data mirrors the EduStock role matrix for access-boundary proof.
        $roles = [
            Role::ADMIN => ['Administrator', 'Full authority over EduStock modules and configuration.'],
            Role::INVENTORY_STAFF => ['Inventory Staff', 'Operational inventory and borrowing handler.'],
            Role::BORROWER => ['Borrower/User', 'Self-service equipment borrower.'],
            Role::AUDITOR => ['Auditor/Viewer', 'Read-only monitoring and compliance user.'],
        ];

        foreach ($roles as $code => [$name, $description]) {
            Role::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'description' => $description, 'is_system_default' => true]
            );
        }

        $permissionNames = [
            'users.view', 'users.create', 'users.update', 'users.delete', 'users.suspend', 'users.import', 'users.export', 'users.login_history', 'users.force_logout', 'users.impersonate', 'users.analytics',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete', 'roles.assign_permissions',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete', 'inventory.restore', 'inventory.import', 'inventory.export',
            'stock.view', 'stock.create', 'stock.adjust', 'stock.export',
            'borrowing.view', 'borrowing.request', 'borrowing.update_own', 'borrowing.approve', 'borrowing.reject', 'borrowing.release', 'borrowing.return', 'borrowing.cancel', 'borrowing.export',
            'notifications.view', 'notifications.mark_read', 'notifications.delete', 'notifications.preferences',
            'audit.view', 'audit.export', 'audit.archive',
            'reports.view', 'reports.generate', 'reports.export', 'reports.schedule', 'reports.email', 'reports.favorite', 'reports.custom_builder',
            'backups.view', 'backups.create', 'backups.verify', 'backups.schedule', 'backups.download', 'backups.delete', 'backups.configure',
            'settings.branding', 'settings.email', 'settings.security', 'settings.backup', 'settings.notifications', 'settings.maintenance', 'settings.api',
        ];

        foreach ($permissionNames as $name) {
            [$module, $action] = explode('.', $name, 2);
            Permission::updateOrCreate(
                ['name' => $name],
                ['module' => $module, 'action' => $action, 'description' => "Allows {$action} access for {$module}."]
            );
        }

        $admin = Role::where('code', Role::ADMIN)->firstOrFail();
        $staff = Role::where('code', Role::INVENTORY_STAFF)->firstOrFail();
        $borrower = Role::where('code', Role::BORROWER)->firstOrFail();
        $auditor = Role::where('code', Role::AUDITOR)->firstOrFail();

        $admin->permissions()->sync(Permission::pluck('id')->all());
        $staff->permissions()->sync(Permission::whereIn('module', ['inventory', 'stock', 'borrowing', 'notifications', 'reports'])->pluck('id')->all());
        $borrower->permissions()->sync(Permission::whereIn('name', [
            'inventory.view',
            'borrowing.view',
            'borrowing.request',
            'borrowing.update_own',
            'borrowing.cancel',
            'notifications.view',
            'notifications.mark_read',
            'notifications.delete',
            'notifications.preferences',
            'reports.view',
            'reports.export',
        ])->pluck('id')->all());
        $auditor->permissions()->sync(Permission::where(function ($query) {
            $query->where('action', 'view')->orWhere('action', 'export')->orWhereIn('name', ['audit.view', 'audit.export', 'reports.generate']);
        })->pluck('id')->all());
    }
}
