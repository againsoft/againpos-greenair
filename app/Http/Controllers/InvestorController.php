<?php

namespace App\Http\Controllers;

use App\CashBook;
use App\Investor;
use App\InvestorTransaction;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class InvestorController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    /**
     * Ensure module is enabled and user has permission.
     */
    protected function checkModuleAndPermission($permission)
    {
        if (! auth()->user()->can($permission)) {
            abort(403, 'Unauthorized action.');
        }
        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! in_array('investor_management', $enabled_modules)) {
            abort(403, 'Investor Management module is disabled.');
        }
    }

    /**
     * Investor list page.
     */
    public function index()
    {
        $this->checkModuleAndPermission('investor.view');

        return view('investor.index');
    }

    /**
     * DataTables JSON for investor list.
     */
    public function getInvestorDatatable()
    {
        $this->checkModuleAndPermission('investor.view');

        $business_id = request()->session()->get('user.business_id');

        $investors = Investor::where('as_investors.business_id', $business_id)
            ->leftJoin(DB::raw('(SELECT investor_id, SUM(CASE WHEN transaction_type = "invest" THEN amount ELSE 0 END) as total_invested, SUM(CASE WHEN transaction_type = "withdraw" THEN amount ELSE 0 END) as total_withdrawn FROM as_investor_transactions GROUP BY investor_id) as t'), 'as_investors.id', '=', 't.investor_id')
            ->select(
                'as_investors.id',
                'as_investors.name',
                'as_investors.phone',
                DB::raw('COALESCE(t.total_invested, 0) as total_invested'),
                DB::raw('COALESCE(t.total_invested, 0) - COALESCE(t.total_withdrawn, 0) as current_balance')
            );

        $footer_total = InvestorTransaction::where('business_id', $business_id)
            ->where('transaction_type', 'invest')
            ->sum('amount');

        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $symbol = $currency['symbol'] ?? '';
        $placement = session('business.currency_symbol_placement', 'before');

        return DataTables::of($investors)
            ->with('footer_total', $footer_total)
            ->addColumn('action', function ($row) {
                $html = '<div class="btn-group">
                    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
                    .__('messages.actions').' <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';
                if (auth()->user()->can('investor.view')) {
                    $html .= '<li><a href="'.action([\App\Http\Controllers\InvestorController::class, 'showInvestorDetails'], [$row->id]).'"><i class="glyphicon glyphicon-eye-open"></i> '.__('messages.view').'</a></li>';
                }
                if (auth()->user()->can('investor.edit')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\InvestorController::class, 'edit'], [$row->id]).'" class="edit_investor_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                }
                if (auth()->user()->can('investor.delete')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\InvestorController::class, 'deleteInvestor'], [$row->id]).'" class="delete_investor"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                }
                $html .= '</ul></div>';
                return $html;
            })
            ->addColumn('total_invested_amount', function ($row) use ($precision, $decimal, $thousand, $symbol, $placement) {
                $val = (float) $row->total_invested;
                $formatted = number_format($val, $precision, $decimal, $thousand);
                $formatted = $placement == 'after' ? $formatted.' '.$symbol : $symbol.' '.$formatted;
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e($val).'">'.e($formatted).'</span>';
            })
            ->addColumn('current_balance_display', function ($row) use ($precision, $decimal, $thousand, $symbol, $placement) {
                $val = (float) $row->current_balance;
                $formatted = number_format($val, $precision, $decimal, $thousand);
                $formatted = $placement == 'after' ? $formatted.' '.$symbol : $symbol.' '.$formatted;
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e($val).'">'.e($formatted).'</span>';
            })
            ->rawColumns(['action', 'total_invested_amount', 'current_balance_display'])
            ->make(true);
    }

    /**
     * Store new investor (AJAX). Optionally create initial invest transaction.
     */
    public function storeInvestor(Request $request)
    {
        $this->checkModuleAndPermission('investor.create');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'initial_investment_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
        ], [
            'name.required' => __('investor.investor_name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $investor = Investor::create([
                'business_id' => $business_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
                'created_by' => $user_id,
            ]);

            $initial = $request->filled('initial_investment_amount') ? (float) $request->initial_investment_amount : 0;
            if ($initial > 0) {
                InvestorTransaction::create([
                    'business_id' => $business_id,
                    'investor_id' => $investor->id,
                    'transaction_type' => 'invest',
                    'amount' => $initial,
                    'note' => $request->note ?? null,
                    'created_by' => $user_id,
                ]);
            }

            $output = ['success' => 1, 'msg' => __('investor.investor_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Edit form for modal.
     */
    public function edit($id)
    {
        $this->checkModuleAndPermission('investor.edit');

        $business_id = request()->session()->get('user.business_id');
        $investor = Investor::where('business_id', $business_id)->findOrFail($id);

        return view('investor.edit_modal')->with(compact('investor'));
    }

    /**
     * Update investor (AJAX).
     */
    public function updateInvestor(Request $request, $id)
    {
        $this->checkModuleAndPermission('investor.edit');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
        ], [
            'name.required' => __('investor.investor_name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $investor = Investor::where('business_id', $business_id)->findOrFail($id);

            $investor->name = $request->name;
            $investor->phone = $request->phone;
            $investor->address = $request->address;
            $investor->save();

            $output = ['success' => 1, 'msg' => __('investor.investor_update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Delete investor (AJAX).
     */
    public function deleteInvestor($id)
    {
        $this->checkModuleAndPermission('investor.delete');

        if (! request()->ajax()) {
            abort(404);
        }
        try {
            $business_id = request()->session()->get('user.business_id');
            $investor = Investor::where('business_id', $business_id)->findOrFail($id);
            $investor->transactions()->delete();
            $investor->delete();

            $output = ['success' => true, 'msg' => __('investor.investor_delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Investor details page with ledger.
     */
    public function showInvestorDetails($id)
    {
        $this->checkModuleAndPermission('investor.view');

        $business_id = request()->session()->get('user.business_id');
        $investor = Investor::where('business_id', $business_id)->with('transactions')->findOrFail($id);

        $total_invest = (float) $investor->transactions->where('transaction_type', 'invest')->sum('amount');
        $total_withdraw = (float) $investor->transactions->where('transaction_type', 'withdraw')->sum('amount');
        $current_balance = $total_invest - $total_withdraw;

        return view('investor.show')->with(compact('investor', 'total_invest', 'total_withdraw', 'current_balance'));
    }

    /**
     * Store investor transaction (invest/withdraw) via AJAX.
     */
    public function storeInvestorTransaction(Request $request)
    {
        $this->checkModuleAndPermission('investor.transaction');

        $request->validate([
            'investor_id' => 'required|integer',
            'transaction_type' => 'required|in:invest,withdraw',
            'amount' => 'required|numeric|min:0.0001',
            'note' => 'nullable|string',
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $investor = Investor::where('business_id', $business_id)->findOrFail($request->investor_id);

            $txn = InvestorTransaction::create([
                'business_id' => $business_id,
                'investor_id' => $investor->id,
                'transaction_type' => $request->transaction_type,
                'amount' => $request->amount,
                'note' => $request->note,
                'created_by' => $user_id,
            ]);

            if ($request->transaction_type === 'invest') {
                CashBook::createEntry($business_id, $txn->created_at->toDateString(), 'income', CashBook::CATEGORY_INVESTOR_INVEST, $request->amount, $request->note, CashBook::REF_INVESTOR, $txn->id, $user_id);
            } elseif ($request->transaction_type === 'withdraw') {
                CashBook::createEntry($business_id, $txn->created_at->toDateString(), 'expense', CashBook::CATEGORY_INVESTOR_WITHDRAW, $request->amount, $request->note, CashBook::REF_INVESTOR, $txn->id, $user_id);
            }

            $output = ['success' => 1, 'msg' => __('investor.transaction_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }
}
