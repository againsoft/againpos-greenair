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
            ['name' => 'investor.view', 'guard_name' => 'web'],
            ['name' => 'investor.create', 'guard_name' => 'web'],
            ['name' => 'investor.edit', 'guard_name' => 'web'],
            ['name' => 'investor.delete', 'guard_name' => 'web'],
            ['name' => 'investor.transaction', 'guard_name' => 'web'],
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
            'investor.view',
            'investor.create',
            'investor.edit',
            'investor.delete',
            'investor.transaction',
        ])->where('guard_name', 'web')->delete();
    }
};
