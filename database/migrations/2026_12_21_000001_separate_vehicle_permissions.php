<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $mapping = [
            'view vehicle model' => 'view vehicle',
            'create vehicle model' => 'create vehicle',
            'edit vehicle model' => 'edit vehicle',
            'show vehicle model' => 'show vehicle',
            'delete vehicle model' => 'delete vehicle',
        ];

        foreach ($mapping as $oldPermissionName => $newPermissionName) {
            $newPermission = Permission::firstOrCreate([
                'name' => $newPermissionName,
                'guard_name' => 'web',
            ]);

            $oldPermission = Permission::query()
                ->where('name', $oldPermissionName)
                ->where('guard_name', 'web')
                ->first();

            if (! $oldPermission) {
                continue;
            }

            $roleIds = DB::table('role_has_permissions')
                ->where('permission_id', $oldPermission->id)
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                $role = Role::query()->find($roleId);
                if ($role && ! $role->hasPermissionTo($newPermission)) {
                    $role->givePermissionTo($newPermission);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::query()
            ->whereIn('name', [
                'view vehicle',
                'create vehicle',
                'edit vehicle',
                'show vehicle',
                'delete vehicle',
            ])
            ->where('guard_name', 'web')
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
