<?php

namespace App\Console\Commands;

use App\Account;
use App\AccountTransaction;
use App\Transaction;
use App\TransactionPayment;
use App\Utils\TransactionUtil;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Clears data used by Cash flow and Payment account report for one business:
 * - account_transactions (ledger / cash flow)
 * - transaction_payments (payment account report + links to ledger)
 *
 * Then recalculates payment_status on affected transactions so invoices/purchases
 * do not stay "paid" with zero payments.
 */
class ResetCashFlowAndPaymentAccountData extends Command
{
    protected $signature = 'accounts:reset-cash-flow
                            {--business_id= : Required business ID}
                            {--force : Run without confirmation}';

    protected $description = 'Remove all account ledger entries and transaction payments for a business (Cash flow + Payment account report). Recalculates invoice payment status.';

    public function handle(TransactionUtil $transactionUtil): int
    {
        $businessId = $this->option('business_id');
        if ($businessId === null || $businessId === '') {
            $this->error('Use --business_id=YOUR_ID (required).');

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            if (! $this->confirm('This deletes ALL account_transactions and ALL transaction_payments for this business. Invoices will show unpaid until you add payments again. Continue?')) {
                return self::SUCCESS;
            }
        }

        $accountIds = Account::where('business_id', $businessId)->pluck('id');
        if ($accountIds->isEmpty()) {
            $this->warn('No accounts found for this business_id. Nothing to delete.');
        }

        DB::transaction(function () use ($accountIds, $businessId, $transactionUtil) {
            $atCount = AccountTransaction::whereIn('account_id', $accountIds)->count();
            AccountTransaction::whereIn('account_id', $accountIds)->forceDelete();
            $this->info("Removed {$atCount} account_transactions (cash flow ledger).");

            $deletedPayments = 0;
            do {
                $n = TransactionPayment::where('business_id', $businessId)
                    ->whereNotNull('parent_id')
                    ->delete();
                $deletedPayments += $n;
            } while ($n > 0);

            $n = TransactionPayment::where('business_id', $businessId)->delete();
            $deletedPayments += $n;
            $this->info("Removed {$deletedPayments} transaction_payments (payment account report).");

            $recalc = 0;
            $typesWithPaymentStatus = ['sell', 'purchase', 'expense', 'sell_return', 'purchase_return', 'opening_balance', 'expense_refund'];
            Transaction::where('business_id', $businessId)
                ->whereIn('type', $typesWithPaymentStatus)
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($transactionUtil, &$recalc) {
                    foreach ($rows as $r) {
                        $transactionUtil->updatePaymentStatus($r->id);
                        $recalc++;
                    }
                });

            $this->info("Recalculated payment_status on {$recalc} transactions.");
        });

        $this->newLine();
        $this->warn('Advance payments and contact balances are not reverted here. If you used advance payments, check contacts manually.');
        $this->line('Re-add opening balances via Accounts if needed.');

        return self::SUCCESS;
    }
}
