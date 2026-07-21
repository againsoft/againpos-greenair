<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->nullable()->after('staff_transaction_type_id');
            $table->unsignedInteger('account_transaction_id')->nullable()->after('account_id');
            $table->foreign('account_id')->references('id')->on('accounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('as_staff_transactions', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropColumn(['account_id', 'account_transaction_id']);
        });
    }
};
