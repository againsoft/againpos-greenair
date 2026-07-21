<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Enable Asset Management module for all businesses and give asset permissions to Admin roles.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add asset_management to enabled_modules for all businesses
        $businesses = DB::table('business')->get();
        foreach ($businesses as $business) {
            $modules = $business->enabled_modules;
            if (is_string($modules)) {
                $modules = json_decode($modules, true) ?: [];
            }
            if (! is_array($modules)) {
                $modules = [];
            }
            if (! in_array('asset_management', $modules)) {
                $modules[] = 'asset_management';
                DB::table('business')
                    ->where('id', $business->id)
                    ->update(['enabled_modules' => json_encode($modules)]);
            }
        }

        // 2. Give asset permissions to all Admin#* roles
        $assetPermissions = DB::table('permissions')
            ->whereIn('name', ['asset.view', 'asset.create', 'asset.edit', 'asset.delete'])
            ->where('guard_name', 'web')
            ->pluck('id')
            ->toArray();

        if (empty($assetPermissions)) {
            return;
        }

        $adminRoles = DB::table('roles')
            ->where('name', 'like', 'Admin#%')
            ->where('guard_name', 'web')
            ->get();

        foreach ($adminRoles as $role) {
            foreach ($assetPermissions as $permissionId) {
                $exists = DB::table('role_has_permissions')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $role->id)
                    ->exists();
                if (! $exists) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id' => $role->id,
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove asset_management from all businesses' enabled_modules
        $businesses = DB::table('business')->get();
        foreach ($businesses as $business) {
            $modules = $business->enabled_modules;
            if (is_string($modules)) {
                $modules = json_decode($modules, true) ?: [];
            }
            if (! is_array($modules)) {
                continue;
            }
            $modules = array_values(array_filter($modules, function ($m) {
                return $m !== 'asset_management';
            }));
            DB::table('business')
                ->where('id', $business->id)
                ->update(['enabled_modules' => json_encode($modules)]);
        }

        // Remove asset permissions from Admin roles
        $assetPermissionIds = DB::table('permissions')
            ->whereIn('name', ['asset.view', 'asset.create', 'asset.edit', 'asset.delete'])
            ->where('guard_name', 'web')
            ->pluck('id')
            ->toArray();

        if (! empty($assetPermissionIds)) {
            DB::table('role_has_permissions')
                ->whereIn('permission_id', $assetPermissionIds)
                ->delete();
        }
    }
};
