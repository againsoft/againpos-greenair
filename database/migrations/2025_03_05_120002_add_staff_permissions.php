<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $permissions = [
            ['name' => 'staff.view', 'guard_name' => 'web'],
            ['name' => 'staff.create', 'guard_name' => 'web'],
            ['name' => 'staff.edit', 'guard_name' => 'web'],
            ['name' => 'staff.delete', 'guard_name' => 'web'],
            ['name' => 'staff.transaction', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $perm) {
            $exists = DB::table('permissions')->where('name', $perm['name'])->where('guard_name', $perm['guard_name'])->exists();
            if (! $exists) {
                DB::table('permissions')->insert(array_merge($perm, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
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
        DB::table('permissions')->whereIn('name', [
            'staff.view',
            'staff.create',
            'staff.edit',
            'staff.delete',
            'staff.transaction',
        ])->where('guard_name', 'web')->delete();
    }
};
