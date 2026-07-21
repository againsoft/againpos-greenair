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
            ['name' => 'payroll.view', 'guard_name' => 'web'],
            ['name' => 'payroll.create', 'guard_name' => 'web'],
            ['name' => 'payroll.pay', 'guard_name' => 'web'],
            ['name' => 'payroll.delete', 'guard_name' => 'web'],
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
            'payroll.view',
            'payroll.create',
            'payroll.pay',
            'payroll.delete',
        ])->where('guard_name', 'web')->delete();
    }
};
