<?php

namespace App\Http\Controllers;

use App\Asset;
use App\AssetTransaction;
use App\Http\Controllers\Concerns\ManagesAssetLiabilityLedger;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class AssetController extends Controller
{
    use ManagesAssetLiabilityLedger;

    protected $moduleUtil;

    protected $util;

    public function __construct(ModuleUtil $moduleUtil, Util $util)
    {
        $this->moduleUtil = $moduleUtil;
        $this->util = $util;
    }

    protected function assetActionColumn($row): string
    {
        $html = '<div class="btn-group">
            <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
            .__('messages.actions').' <span class="caret"></span></button>
            <ul class="dropdown-menu dropdown-menu-left" role="menu">';
        $html .= '<li><a href="'.action([\App\Http\Controllers\AssetController::class, 'showLedger'], [$row->id]).'"><i class="glyphicon glyphicon-list"></i> '.__('asset.view_ledger').'</a></li>';
        if (auth()->user()->can('asset.edit')) {
            $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\AssetController::class, 'edit'], [$row->id]).'" class="edit_asset_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
        }
        if (auth()->user()->can('asset.delete')) {
            $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\AssetController::class, 'destroy'], [$row->id]).'" class="delete_asset"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
        }
        $html .= '</ul></div>';

        return $html;
    }

    protected function assetsWithLedgerBalanceQuery(int $business_id)
    {
        $ledgerBalances = AssetTransaction::query()
            ->where('business_id', $business_id)
            ->select('asset_id', DB::raw('COALESCE(SUM(amount), 0) as ledger_balance'))
            ->groupBy('asset_id');

        return Asset::query()
            ->where('asset_management.business_id', $business_id)
            ->leftJoinSub($ledgerBalances, 'asset_ledger', function ($join) {
                $join->on('asset_management.id', '=', 'asset_ledger.asset_id');
            })
            ->select('asset_management.*', DB::raw('COALESCE(asset_ledger.ledger_balance, 0) as ledger_balance'));
    }

    protected function buildAssetsDatatableResponse(int $business_id)
    {
        $assets = $this->assetsWithLedgerBalanceQuery($business_id);
        $footer_total = (float) AssetTransaction::where('business_id', $business_id)->sum('amount');

        return Datatables::of($assets)
            ->with('footer_total', $footer_total)
            ->addColumn('action', fn ($row) => $this->assetActionColumn($row))
            ->addColumn('asset_value', fn ($row) => $this->formatLedgerListCurrencyColumn($row->ledger_balance, 'asset-value'))
            ->addColumn('created_at', function ($row) {
                if (empty($row->created_at)) {
                    return '';
                }
                $dateFormat = session('business.date_format', 'm/d/Y');
                $timeFormat = session('business.time_format') == 24 ? 'H:i' : 'h:i A';

                return \Carbon\Carbon::parse($row->created_at)->format($dateFormat.' '.$timeFormat);
            })
            ->rawColumns(['action', 'asset_value'])
            ->make(true);
    }

    /**
     * Display asset list page.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (! auth()->user()->can('asset.view')) {
            abort(403, 'Unauthorized action.');
        }

        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! in_array('asset_management', $enabled_modules)) {
            abort(403, 'Asset Management module is disabled.');
        }

        // DataTables: return JSON when ajax, or request has "draw", or wants JSON
        if (request()->ajax() || request()->has('draw') || request()->wantsJson()) {
            $business_id = (int) request()->session()->get('user.business_id');

            return $this->buildAssetsDatatableResponse($business_id);
        }

        return view('asset.index');
    }

    /**
     * Get DataTables data (JSON only). Separate endpoint so response is always JSON.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAssetsDatatable()
    {
        if (! auth()->user()->can('asset.view')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! in_array('asset_management', $enabled_modules)) {
            return response()->json(['error' => 'Module disabled'], 403);
        }

        $business_id = (int) request()->session()->get('user.business_id');

        return $this->buildAssetsDatatableResponse($business_id);
    }

    /**
     * Store a newly created asset (AJAX).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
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
            'asset_title' => 'required|string|max:191',
            'description' => 'nullable|string',
        ], [
            'asset_title.required' => __('asset.asset_title_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            Asset::create([
                'business_id' => $business_id,
                'asset_title' => $request->asset_title,
                'asset_value' => 0,
                'description' => $request->description,
                'created_by' => $user_id,
            ]);

            $output = ['success' => 1, 'msg' => __('asset.asset_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Show edit form (for modal).
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = request()->session()->get('user.business_id');
        $asset = Asset::where('business_id', $business_id)->findOrFail($id);

        return view('asset.edit_modal')->with(compact('asset'));
    }

    /**
     * Update the specified asset (AJAX).
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'asset_title' => 'required|string|max:191',
            'description' => 'nullable|string',
        ], [
            'asset_title.required' => __('asset.asset_title_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $asset = Asset::where('business_id', $business_id)->findOrFail($id);

            $asset->asset_title = $request->asset_title;
            $asset->description = $request->description;
            $asset->save();

            $output = ['success' => 1, 'msg' => __('asset.asset_update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return $output;
    }

    /**
     * Remove the specified asset.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (! auth()->user()->can('asset.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            try {
                $business_id = request()->session()->get('user.business_id');
                $asset = Asset::where('business_id', $business_id)->with('transactions')->findOrFail($id);
                foreach ($asset->transactions as $txn) {
                    $this->purgeLedgerAccountTransaction($txn->account_transaction_id);
                }
                $asset->transactions()->delete();
                $asset->delete();

                $output = ['success' => true, 'msg' => __('asset.asset_delete_success')];
            } catch (\Exception $e) {
                \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
                $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
            }
            return $output;
        }
    }

    /**
     * Asset ledger page.
     */
    public function showLedger($id)
    {
        if (! auth()->user()->can('asset.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        $asset = Asset::where('business_id', $business_id)->with(['transactions' => function ($q) {
            $q->with('account')->orderBy('created_at');
        }])->findOrFail($id);

        $payment_accounts = $this->ledgerPaymentAccounts($business_id);
        $has_payment_accounts = ! empty($payment_accounts);
        $ledger_rows = $this->buildLedgerRows($asset->transactions, $has_payment_accounts);
        $total_amount = (float) $asset->transactions->sum('amount');
        $current_balance = $total_amount;

        return view('asset.ledger')->with(compact(
            'asset',
            'ledger_rows',
            'total_amount',
            'current_balance',
            'payment_accounts',
            'has_payment_accounts'
        ));
    }

    public function storeAssetTransaction(Request $request)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $has_payment_accounts = $this->ledgerHasPaymentAccounts($business_id);

        $rules = [
            'asset_id' => 'required|integer',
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
            $asset = Asset::where('business_id', $business_id)->findOrFail($request->asset_id);
            $amountNum = $this->util->num_uf($request->amount);

            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            if ($response = $this->validateLedgerPaymentAccount($request, $business_id, $has_payment_accounts)) {
                return $response;
            }

            if ($has_payment_accounts) {
                DB::transaction(function () use ($business_id, $asset, $amountNum, $request, $user_id) {
                    $noteAt = $this->buildLedgerAccountNote(__('asset.asset_ledger'), $asset->asset_title, $request->note);
                    $atId = $this->upsertLedgerAccountTransaction(
                        $amountNum,
                        (int) $request->account_id,
                        $user_id,
                        $noteAt
                    );

                    AssetTransaction::create([
                        'business_id' => $business_id,
                        'asset_id' => $asset->id,
                        'amount' => $amountNum,
                        'note' => $request->note,
                        'account_id' => (int) $request->account_id,
                        'account_transaction_id' => $atId,
                        'created_by' => $user_id,
                    ]);
                });
            } else {
                AssetTransaction::create([
                    'business_id' => $business_id,
                    'asset_id' => $asset->id,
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

    public function editAssetTransaction(Asset $asset, AssetTransaction $transaction)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        if ((int) $asset->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->asset_id !== (int) $asset->id) {
            abort(404);
        }

        $payment_accounts = $this->ledgerPaymentAccounts($business_id);
        $has_payment_accounts = ! empty($payment_accounts);
        $txn = $transaction;

        return view('asset.edit_transaction_modal')->with(compact('asset', 'txn', 'payment_accounts', 'has_payment_accounts'));
    }

    public function updateAssetTransaction(Request $request, Asset $asset, AssetTransaction $transaction)
    {
        if (! auth()->user()->can('asset.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        if ((int) $asset->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->asset_id !== (int) $asset->id) {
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
                DB::transaction(function () use ($asset, $transaction, $amountNum, $request, $user_id) {
                    $noteAt = $this->buildLedgerAccountNote(__('asset.asset_ledger'), $asset->asset_title, $request->note);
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

    public function destroyAssetTransaction(Asset $asset, AssetTransaction $transaction)
    {
        if (! auth()->user()->can('asset.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) request()->session()->get('user.business_id');
        if ((int) $asset->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->asset_id !== (int) $asset->id) {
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
}
