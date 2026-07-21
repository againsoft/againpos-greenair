<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $permissions = [
            ['name' => 'company_loan.view', 'guard_name' => 'web'],
            ['name' => 'company_loan.create', 'guard_name' => 'web'],
            ['name' => 'company_loan.edit', 'guard_name' => 'web'],
            ['name' => 'company_loan.delete', 'guard_name' => 'web'],
            ['name' => 'company_loan.transaction', 'guard_name' => 'web'],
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

    public function down()
    {
        DB::table('permissions')->whereIn('name', [
            'company_loan.view',
            'company_loan.create',
            'company_loan.edit',
            'company_loan.delete',
            'company_loan.transaction',
        ])->where('guard_name', 'web')->delete();
    }
};

