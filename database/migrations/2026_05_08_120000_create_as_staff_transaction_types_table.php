<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('as_staff_transaction_types', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('business_id');
            $table->string('code', 32)->nullable()->comment('advance, expense, … null for custom');
            $table->string('name', 191);
            $table->enum('effect', ['debit', 'credit']);
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->foreign('business_id')->references('id')->on('business')->onDelete('cascade');
            $table->index(['business_id', 'effect']);
            $table->index(['business_id', 'code']);
        });

        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('staff_transaction_type_id')->nullable()->after('staff_id');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE as_staff_transactions MODIFY transaction_type VARCHAR(64) NOT NULL');
        }

        $businessIds = array_unique(array_merge(
            DB::table('as_staff')->distinct()->pluck('business_id')->filter()->all(),
            DB::table('as_staff_transactions')->distinct()->pluck('business_id')->filter()->all()
        ));

        foreach ($businessIds as $bid) {
            $this->seedTypesForBusiness((int) $bid);
        }

        foreach (DB::table('as_staff_transactions')->select('id', 'business_id', 'transaction_type')->get() as $row) {
            $typeId = DB::table('as_staff_transaction_types')
                ->where('business_id', $row->business_id)
                ->where('code', $row->transaction_type)
                ->value('id');
            if ($typeId) {
                DB::table('as_staff_transactions')->where('id', $row->id)->update([
                    'staff_transaction_type_id' => $typeId,
                ]);
            }
        }

        $fallbackId = null;
        foreach ($businessIds as $bid) {
            $fallbackId = DB::table('as_staff_transaction_types')
                ->where('business_id', $bid)
                ->where('code', 'advance')
                ->value('id');
            if ($fallbackId) {
                DB::table('as_staff_transactions')
                    ->where('business_id', $bid)
                    ->whereNull('staff_transaction_type_id')
                    ->update(['staff_transaction_type_id' => $fallbackId]);
            }
        }

        if ($driver === 'mysql') {
            DB::statement('ALTER TABLE as_staff_transactions MODIFY staff_transaction_type_id BIGINT UNSIGNED NOT NULL');
        }

        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->foreign('staff_transaction_type_id')->references('id')->on('as_staff_transaction_types')->onDelete('restrict');
        });

        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->dropColumn('transaction_type');
        });
    }

    private function seedTypesForBusiness(int $business_id): void
    {
        if (DB::table('as_staff_transaction_types')->where('business_id', $business_id)->exists()) {
            return;
        }

        $defaults = [
            ['code' => 'advance', 'name' => 'Advance', 'effect' => 'debit'],
            ['code' => 'loan', 'name' => 'Loan', 'effect' => 'debit'],
            ['code' => 'expense', 'name' => 'Expense', 'effect' => 'credit'],
            ['code' => 'return', 'name' => 'Return', 'effect' => 'credit'],
            ['code' => 'loan_return', 'name' => 'Loan Return', 'effect' => 'credit'],
            ['code' => 'salary', 'name' => 'Salary', 'effect' => 'credit'],
        ];

        foreach ($defaults as $d) {
            DB::table('as_staff_transaction_types')->insert([
                'business_id' => $business_id,
                'code' => $d['code'],
                'name' => $d['name'],
                'effect' => $d['effect'],
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->dropForeign(['staff_transaction_type_id']);
        });

        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->dropColumn('staff_transaction_type_id');
            $table->enum('transaction_type', ['advance', 'expense', 'return', 'salary', 'loan', 'loan_return'])->default('advance')->after('staff_id');
        });

        Schema::dropIfExists('as_staff_transaction_types');
    }
};
