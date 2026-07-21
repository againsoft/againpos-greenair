<?php

namespace App\Http\Controllers\Concerns;

use App\Account;
use App\AccountTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

trait ManagesAssetLiabilityLedger
{
    protected function ledgerPaymentAccounts(int $business_id): array
    {
        if (! $this->moduleUtil->isModuleEnabled('account', $business_id)) {
            return [];
        }

        return Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected function ledgerHasPaymentAccounts(int $business_id): bool
    {
        return ! empty($this->ledgerPaymentAccounts($business_id));
    }

    protected function buildLedgerAccountNote(string $ledgerLabel, string $recordTitle, ?string $userNote): string
    {
        $note = $ledgerLabel.' — '.$recordTitle;
        $userNote = trim((string) $userNote);
        if ($userNote !== '') {
            $note .= ' — '.$userNote;
        }

        return $note;
    }

    protected function upsertLedgerAccountTransaction(
        float $amountNum,
        int $accountId,
        int $userId,
        string $noteAt,
        ?int $existingAccountTransactionId = null
    ): int {
        if ($existingAccountTransactionId) {
            $at = AccountTransaction::find($existingAccountTransactionId);
            if ($at) {
                $at->amount = $amountNum;
                $at->account_id = $accountId;
                $at->type = 'debit';
                $at->note = $noteAt;
                $at->save();

                return (int) $at->id;
            }
        }

        $at = AccountTransaction::createAccountTransaction([
            'amount' => $amountNum,
            'account_id' => $accountId,
            'type' => 'debit',
            'operation_date' => Carbon::now()->format('Y-m-d H:i:s'),
            'created_by' => $userId,
            'note' => $noteAt,
        ]);

        return (int) $at->id;
    }

    protected function purgeLedgerAccountTransaction(?int $accountTransactionId): void
    {
        if (! $accountTransactionId) {
            return;
        }

        $at = AccountTransaction::find($accountTransactionId);
        if ($at) {
            $at->delete();
        }
    }

    /**
     * @return \Illuminate\Http\JsonResponse|null
     */
    protected function validateLedgerPaymentAccount(Request $request, int $business_id, bool $has_payment_accounts)
    {
        if (! $has_payment_accounts) {
            return null;
        }

        $accValidator = Validator::make($request->all(), [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('is_closed', 0)
                        ->whereNull('deleted_at');
                }),
            ],
        ], [], ['account_id' => __('asset.payment_account')]);

        if ($accValidator->fails()) {
            return response()->json([
                'message' => __('messages.something_went_wrong'),
                'errors' => $accValidator->errors(),
            ], 422);
        }

        return null;
    }

    protected function buildLedgerRows($transactions, bool $has_payment_accounts): array
    {
        $running_balance = 0;
        $ledger_rows = [];

        foreach ($transactions as $txn) {
            $amount = (float) $txn->amount;
            $running_balance += $amount;
            $ledger_rows[] = (object) [
                'id' => $txn->id,
                'date' => $txn->created_at,
                'payment_account' => ($has_payment_accounts && $txn->account) ? $txn->account->name : '—',
                'note' => $txn->note,
                'amount' => $amount,
                'balance' => $running_balance,
            ];
        }

        return $ledger_rows;
    }

    protected function formatLedgerListCurrencyColumn($val, string $cssClass = 'ledger-value'): string
    {
        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $formatted = number_format((float) $val, $precision, $decimal, $thousand);
        $symbol = $currency['symbol'] ?? '';
        if (session('business.currency_symbol_placement') == 'after') {
            $formatted .= ' '.$symbol;
        } else {
            $formatted = $symbol.' '.$formatted;
        }

        return '<span class="display_currency '.$cssClass.'" data-currency_symbol="true" data-orig-value="'.e($val).'">'.e($formatted).'</span>';
    }
}
