<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Staff credit ledger rows: drop payment-account link (no account_transactions).
     * Staff debit rows: ensure linked account_transactions use type debit (was credit under old rules).
     */
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('as_staff_transactions')) {
            return;
        }

        if (! DB::getSchemaBuilder()->hasColumn('as_staff_transactions', 'account_transaction_id')) {
            return;
        }

        $creditAtIds = DB::table('as_staff_transactions as st')
            ->join('as_staff_transaction_types as stt', 'stt.id', '=', 'st.staff_transaction_type_id')
            ->where('stt.effect', 'credit')
            ->whereNotNull('st.account_transaction_id')
            ->pluck('st.account_transaction_id');

        foreach ($creditAtIds as $atId) {
            DB::table('account_transactions')->where('id', $atId)->delete();
        }

        DB::statement('
            UPDATE as_staff_transactions st
            INNER JOIN as_staff_transaction_types stt ON stt.id = st.staff_transaction_type_id
            SET st.account_id = NULL, st.account_transaction_id = NULL
            WHERE stt.effect = \'credit\'
        ');

        DB::statement('
            UPDATE account_transactions at
            INNER JOIN as_staff_transactions st ON st.account_transaction_id = at.id
            INNER JOIN as_staff_transaction_types stt ON stt.id = st.staff_transaction_type_id
            SET at.type = \'debit\'
            WHERE stt.effect = \'debit\' AND at.type = \'credit\'
        ');
    }

    public function down(): void
    {
        // Irreversible data migration.
    }
};
