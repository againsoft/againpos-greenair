<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Grant financial_position.view to all roles that have account.access.
     *
     * @return void
     */
    public function up()
    {
        $permission = Permission::where('name', 'financial_position.view')->where('guard_name', 'web')->first();
        if (! $permission) {
            return;
        }

        $rolesWithAccount = Role::whereHas('permissions', function ($q) {
            $q->where('name', 'account.access');
        })->get();

        foreach ($rolesWithAccount as $role) {
            if (! $role->hasPermissionTo('financial_position.view')) {
                $role->givePermissionTo('financial_position.view');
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
        // Optional: revoke from roles; leave as no-op to avoid breaking access
    }
};
