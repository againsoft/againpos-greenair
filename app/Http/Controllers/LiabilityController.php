<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesAssetLiabilityLedger;
use App\Liability;
use App\LiabilityTransaction;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class LiabilityController extends Controller
{
    use ManagesAssetLiabilityLedger;

    protected $moduleUtil;

    protected $util;

    public function __construct(ModuleUtil $moduleUtil, Util $util)
    {
        $this->moduleUtil = $moduleUtil;
        $this->util = $util;
    }

    protected function liabilityActionColumn($row): string
    {
        $html = '<div class="btn-group">
            <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
            .__('messages.actions').' <span class="caret"></span></button>
            <ul class="dropdown-menu dropdown-menu-left" role="menu">';
        $html .= '<li><a href="'.action([\App\Http\Controllers\LiabilityController::class, 'showLedger'], [$row->id]).'"><i class="glyphicon glyphicon-list"></i> '.__('asset.view_ledger').'</a></li>';
        if (auth()->user()->can('asset.edit')) {
            $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\LiabilityController::class, 'edit'], [$row->id]).'" class="edit_liability_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
        }
        if (auth()->user()->can('asset.delete')) {
            $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\LiabilityController::class, 'destroy'], [$row->id]).'" class="delete_liability"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
        }
        $html .= '</ul></div>';

        return $html;
    }

    protected function liabilitiesWithLedgerBalanceQuery(int $business_id)
    {
        $ledgerBalances = LiabilityTransaction::query()
            ->where('business_id', $business_id)
            ->select('liability_id', DB::raw('COALESCE(SUM(amount), 0) as ledger_balance'))
            ->groupBy('liability_id');

        return Liability::query()
            ->where('liability_management.business_id', $business_id)
            ->leftJoinSub($ledgerBalances, 'liability_ledger', function ($join) {
                $join->on('liability_management.id', '=', 'liability_ledger.liability_id');
            })
            ->select('liability_management.*', DB::raw('COALESCE(liability_ledger.ledger_balance, 0) as ledger_balance'));
    }

    /**
     * Get DataTables data (JSON only).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getLiabilitiesDatatable()
    {
        if (! auth()->user()->can('asset.view')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! in_array('asset_management', $enabled_modules)) {
            return response()->json(['error' => 'Module disabled'], 403);
        }

        $business_id = (int) request()->session()->get('user.business_id');

        $liabilities = $this->liabilitiesWithLedgerBalanceQuery($business_id);
        $footer_total = (float) LiabilityTransaction::where('business_id', $business_id)->sum('amount');

        return Datatables::of($liabilities)
            ->with('footer_total', $footer_total)
            ->addColumn('action', fn ($row) => $this->liabilityActionColumn($row))
            ->addColumn('liability_value', fn ($row) => $this->formatLedgerListCurrencyColumn($row->ledger_balance, 'liability-value'))
            ->addColumn('created_at', function ($row) {
                return $this->formatCreatedAt($row->created_at);
            })
            ->rawColumns(['action', 'liability_value'])
            ->make(true);
    }

    public function store(Request $request)
    {
        if (! auth()->user()->can('asset.create')) {
            abort(403, 'Unauthorized action.');
        }

        $enabled_modules = session('business.enabled_modules', []);
        if (! in_array('asset_management', $enabled_modules)) {
            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }

        $request->validate([
            'liability_title' => 'required|string|max:191',
            'description' => 'nullable|string',
        ], [
            'liability_title.required' => __('asset.liability_title_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            Liability::create([
                'business_id' => $business_id,
                'liability_title' => $request->liability_title,
                'liability_value' => 0,
                'description' => $request->description,
                'created_by' => $user_id,
            ]);

            $output = ['success' => 1, 'msg' => __('asset.liability_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    public function edit($id)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $liability = Liability::where('business_id', $business_id)->findOrFail($id);

        return view('liability.edit_modal')->with(compact('liability'));
    }

    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'liability_title' => 'required|string|max:191',
            'description' => 'nullable|string',
        ], [
            'liability_title.required' => __('asset.liability_title_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $liability = Liability::where('business_id', $business_id)->findOrFail($id);

            $liability->liability_title = $request->liability_title;
            $liability->description = $request->description;
            $liability->save();

            $output = ['success' => 1, 'msg' => __('asset.liability_update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    public function destroy($id)
    {
        if (! auth()->user()->can('asset.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                $liability = Liability::where('business_id', $business_id)->with('transactions')->findOrFail($id);
                foreach ($liability->transactions as $txn) {
                    $this->purgeLedgerAccountTransaction($txn->account_transaction_id);
                }
                $liability->transactions()->delete();
                $liability->delete();

                $output = ['success' => true, 'msg' => __('asset.liability_delete_success')];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
                $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
            }

            return $output;
        }
    }

    public function showLedger($id)
    {
        if (! auth()->user()->can('asset.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        $liability = Liability::where('business_id', $business_id)->with(['transactions' => function ($q) {
            $q->with('account')->orderBy('created_at');
        }])->findOrFail($id);

        $payment_accounts = $this->ledgerPaymentAccounts($business_id);
        $has_payment_accounts = ! empty($payment_accounts);
        $ledger_rows = $this->buildLedgerRows($liability->transactions, $has_payment_accounts);
        $total_amount = (float) $liability->transactions->sum('amount');
        $current_balance = $total_amount;

        return view('liability.ledger')->with(compact(
            'liability',
            'ledger_rows',
            'total_amount',
            'current_balance',
            'payment_accounts',
            'has_payment_accounts'
        ));
    }

    public function storeLiabilityTransaction(Request $request)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $has_payment_accounts = $this->ledgerHasPaymentAccounts($business_id);

        $rules = [
            'liability_id' => 'required|integer',
            'note' => 'nullable|string',
            'amount' => 'required',
        ];

        if ($has_payment_accounts) {
            $rules['account_id'] = [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('is_closed', 0)
                        ->whereNull('deleted_at');
                }),
            ];
        }

        $request->validate($rules);

        try {
            $user_id = (int) $request->session()->get('user.id');
            $liability = Liability::where('business_id', $business_id)->findOrFail($request->liability_id);
            $amountNum = $this->util->num_uf($request->amount);

            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            if ($response = $this->validateLedgerPaymentAccount($request, $business_id, $has_payment_accounts)) {
                return $response;
            }

            if ($has_payment_accounts) {
                DB::transaction(function () use ($business_id, $liability, $amountNum, $request, $user_id) {
                    $noteAt = $this->buildLedgerAccountNote(__('asset.liability_ledger'), $liability->liability_title, $request->note);
                    $atId = $this->upsertLedgerAccountTransaction(
                        $amountNum,
                        (int) $request->account_id,
                        $user_id,
                        $noteAt
                    );

                    LiabilityTransaction::create([
                        'business_id' => $business_id,
                        'liability_id' => $liability->id,
                        'amount' => $amountNum,
                        'note' => $request->note,
                        'account_id' => (int) $request->account_id,
                        'account_transaction_id' => $atId,
                        'created_by' => $user_id,
                    ]);
                });
            } else {
                LiabilityTransaction::create([
                    'business_id' => $business_id,
                    'liability_id' => $liability->id,
                    'amount' => $amountNum,
                    'note' => $request->note,
                    'account_id' => null,
                    'account_transaction_id' => null,
                    'created_by' => $user_id,
                ]);
            }

            $output = ['success' => 1, 'msg' => __('asset.transaction_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    public function editLiabilityTransaction(Liability $liability, LiabilityTransaction $transaction)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        if ((int) $liability->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->liability_id !== (int) $liability->id) {
            abort(404);
        }

        $payment_accounts = $this->ledgerPaymentAccounts($business_id);
        $has_payment_accounts = ! empty($payment_accounts);
        $txn = $transaction;

        return view('liability.edit_transaction_modal')->with(compact('liability', 'txn', 'payment_accounts', 'has_payment_accounts'));
    }

    public function updateLiabilityTransaction(Request $request, Liability $liability, LiabilityTransaction $transaction)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        if ((int) $liability->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->liability_id !== (int) $liability->id) {
            abort(404);
        }

        $has_payment_accounts = $this->ledgerHasPaymentAccounts($business_id);
        $rules = [
            'note' => 'nullable|string',
            'amount' => 'required',
        ];

        if ($has_payment_accounts) {
            $rules['account_id'] = [
                'required',
                'integer',
                \Illuminate\Validation\Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('is_closed', 0)
                        ->whereNull('deleted_at');
                }),
            ];
        }

        $request->validate($rules);

        try {
            $user_id = (int) $request->session()->get('user.id');
            $amountNum = $this->util->num_uf($request->amount);

            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            if ($response = $this->validateLedgerPaymentAccount($request, $business_id, $has_payment_accounts)) {
                return $response;
            }

            if ($has_payment_accounts) {
                DB::transaction(function () use ($liability, $transaction, $amountNum, $request, $user_id) {
                    $noteAt = $this->buildLedgerAccountNote(__('asset.liability_ledger'), $liability->liability_title, $request->note);
                    $atId = $this->upsertLedgerAccountTransaction(
                        $amountNum,
                        (int) $request->account_id,
                        $user_id,
                        $noteAt,
                        $transaction->account_transaction_id
                    );

                    $transaction->amount = $amountNum;
                    $transaction->note = $request->note;
                    $transaction->account_id = (int) $request->account_id;
                    $transaction->account_transaction_id = $atId;
                    $transaction->save();
                });
            } else {
                if ($transaction->account_transaction_id) {
                    $this->purgeLedgerAccountTransaction($transaction->account_transaction_id);
                }
                $transaction->amount = $amountNum;
                $transaction->note = $request->note;
                $transaction->account_id = null;
                $transaction->account_transaction_id = null;
                $transaction->save();
            }

            $output = ['success' => 1, 'msg' => __('asset.transaction_update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    public function destroyLiabilityTransaction(Liability $liability, LiabilityTransaction $transaction)
    {
        if (! auth()->user()->can('asset.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        if ((int) $liability->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->liability_id !== (int) $liability->id) {
            abort(404);
        }

        try {
            $this->purgeLedgerAccountTransaction($transaction->account_transaction_id);
            $transaction->delete();
            $output = ['success' => true, 'msg' => __('asset.transaction_delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    protected function formatCurrencyColumn($val)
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

        return '<span class="display_currency liability-value" data-currency_symbol="true" data-orig-value="'.e($val).'">'.e($formatted).'</span>';
    }

    protected function formatCreatedAt($created_at)
    {
        if (empty($created_at)) {
            return '';
        }
        $dateFormat = session('business.date_format', 'm/d/Y');
        $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';

        return \Carbon\Carbon::parse($created_at)->format($dateFormat.' '.$timeFormat);
    }
}
