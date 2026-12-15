<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Base roles for CHRSD CMS. Call AFTER shield:generate has populated the
     * permissions table. Idempotent — safe to run repeatedly.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // super_admin exists and bypasses Gate via Shield's config (see config/filament-shield.php).
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);

        // Approval for press is a separate authority. super_admin has it through Gate; other roles
        // get it only when granted. The permission row must exist so it can be granted.
        Permission::firstOrCreate(['name' => 'approve_business_card', 'guard_name' => 'web']);

        $this->ensureShieldPermissions();

        $this->syncRole('hr_manager', $this->hrManagerPermissions());
        $this->syncRole('hr_staff', $this->hrStaffPermissions());
        $this->syncRole('viewer', $this->viewerPermissions());
    }

    /**
     * Filament Shield names multi-word resources with '::' (e.g. view_any_business::card).
     * Create those rows here too, so grants do not depend on shield:generate having
     * succeeded on the target environment (it has failed silently on live before).
     */
    protected function ensureShieldPermissions(): void
    {
        $resources = ['business::card', 'official::letter', 'certificate::type', 'letter::category'];
        $actions = [
            'view', 'view_any', 'create', 'update', 'delete', 'delete_any',
            'force_delete', 'force_delete_any', 'restore', 'restore_any', 'replicate', 'reorder',
        ];

        foreach ($resources as $resource) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$action}_{$resource}", 'guard_name' => 'web']);
            }
        }
    }

    protected function syncRole(string $name, array $patterns): void
    {
        $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

        $all = Permission::query()->where('guard_name', 'web')->pluck('name');
        $matched = $all->filter(fn (string $perm) => $this->matchesAny($perm, $patterns))->values();

        $role->syncPermissions($matched->all());
    }

    protected function matchesAny(string $perm, array $patterns): bool
    {
        foreach ($patterns as $p) {
            if (fnmatch($p, $perm)) {
                return true;
            }
        }

        return false;
    }

    /** HR Manager: full CRUD on all HR + document resources, no user/role admin. */
    protected function hrManagerPermissions(): array
    {
        return [
            '*_department', '*_any_department',
            '*_position', '*_any_position',
            '*_employee', '*_any_employee',
            '*_certificate::type', '*_any_certificate::type',
            '*_certificate', '*_any_certificate',
            '*_letter::category', '*_any_letter::category',
            '*_official::letter', '*_any_official::letter',
            '*_business::card', '*_any_business::card',
            'widget_*',
        ];
    }

    /** HR Staff: create/edit employees and certificates; read-only on lookups. */
    protected function hrStaffPermissions(): array
    {
        return [
            'view_employee', 'view_any_employee', 'create_employee', 'update_employee',
            'view_department', 'view_any_department',
            'view_position', 'view_any_position',
            'view_certificate::type', 'view_any_certificate::type',
            'view_letter::category', 'view_any_letter::category',
            'view_certificate', 'view_any_certificate', 'create_certificate', 'update_certificate',
            'view_official::letter', 'view_any_official::letter', 'create_official::letter', 'update_official::letter',
            'widget_*',
        ];
    }

    /** Viewer: read-only across all business resources. */
    protected function viewerPermissions(): array
    {
        return [
            'view_department', 'view_any_department',
            'view_position', 'view_any_position',
            'view_employee', 'view_any_employee',
            'view_certificate::type', 'view_any_certificate::type',
            'view_certificate', 'view_any_certificate',
            'view_letter::category', 'view_any_letter::category',
            'view_official::letter', 'view_any_official::letter',
            'view_business::card', 'view_any_business::card',
            'widget_*',
        ];
    }
}
