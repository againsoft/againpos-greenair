<?php

namespace App\Http\Controllers;

use App\CashBook;
use App\CompanyLoan;
use App\CompanyLoanTransaction;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class CompanyLoanController extends Controller
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    protected function checkModuleAndPermission($permission)
    {
        if (! auth()->user()->can($permission)) {
            abort(403, 'Unauthorized action.');
        }
        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! in_array('company_loan_management', $enabled_modules)) {
            abort(403, 'Company Loan module is disabled.');
        }
    }

    public function index()
    {
        $this->checkModuleAndPermission('company_loan.view');

        return view('company_loan.index');
    }

    public function getCompanyLoanDatatable()
    {
        $this->checkModuleAndPermission('company_loan.view');

        $business_id = request()->session()->get('user.business_id');

        $rows = CompanyLoan::where('as_company_loans.business_id', $business_id)
            ->leftJoin(DB::raw('(SELECT company_loan_id, SUM(CASE WHEN transaction_type = "loan" THEN amount ELSE 0 END) as total_loan, SUM(CASE WHEN transaction_type = "repay" THEN amount ELSE 0 END) as total_repay FROM as_company_loan_transactions GROUP BY company_loan_id) as t'), 'as_company_loans.id', '=', 't.company_loan_id')
            ->select(
                'as_company_loans.id',
                'as_company_loans.name',
                'as_company_loans.phone',
                DB::raw('COALESCE(t.total_loan, 0) as total_loan'),
                DB::raw('COALESCE(t.total_loan, 0) - COALESCE(t.total_repay, 0) as current_balance')
            );

        $footer_total = CompanyLoanTransaction::where('business_id', $business_id)
            ->where('transaction_type', 'loan')
            ->sum('amount');

        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $symbol = $currency['symbol'] ?? '';
        $placement = session('business.currency_symbol_placement', 'before');

        return DataTables::of($rows)
            ->with('footer_total', $footer_total)
            ->addColumn('action', function ($row) {
                $html = '<div class="btn-group">
                    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
                    .__('messages.actions').' <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';
                if (auth()->user()->can('company_loan.view')) {
                    $html .= '<li><a href="'.action([\App\Http\Controllers\CompanyLoanController::class, 'showCompanyLoanDetails'], [$row->id]).'"><i class="glyphicon glyphicon-eye-open"></i> '.__('messages.view').'</a></li>';
                }
                if (auth()->user()->can('company_loan.edit')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\CompanyLoanController::class, 'edit'], [$row->id]).'" class="edit_company_loan_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                }
                if (auth()->user()->can('company_loan.delete')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\CompanyLoanController::class, 'deleteCompanyLoan'], [$row->id]).'" class="delete_company_loan"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                }
                $html .= '</ul></div>';

                return $html;
            })
            ->addColumn('total_loan_display', function ($row) use ($precision, $decimal, $thousand, $symbol, $placement) {
                $val = (float) $row->total_loan;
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
            ->rawColumns(['action', 'total_loan_display', 'current_balance_display'])
            ->make(true);
    }

    public function storeCompanyLoan(Request $request)
    {
        $this->checkModuleAndPermission('company_loan.create');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'initial_loan_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
        ], [
            'name.required' => __('company_loan.name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $company_loan = CompanyLoan::create([
                'business_id' => $business_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
                'created_by' => $user_id,
            ]);

            $initial = $request->filled('initial_loan_amount') ? (float) $request->initial_loan_amount : 0;
            if ($initial > 0) {
                $txn = CompanyLoanTransaction::create([
                    'business_id' => $business_id,
                    'company_loan_id' => $company_loan->id,
                    'transaction_type' => 'loan',
                    'amount' => $initial,
                    'note' => $request->note ?? null,
                    'created_by' => $user_id,
                ]);

                CashBook::createEntry($business_id, $txn->created_at->toDateString(), 'income', CashBook::CATEGORY_COMPANY_LOAN_RECEIVE, $initial, $request->note, CashBook::REF_COMPANY_LOAN, $txn->id, $user_id);
            }

            $output = ['success' => 1, 'msg' => __('company_loan.add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    public function edit($id)
    {
        $this->checkModuleAndPermission('company_loan.edit');

        $business_id = request()->session()->get('user.business_id');
        $company_loan = CompanyLoan::where('business_id', $business_id)->findOrFail($id);

        return view('company_loan.edit_modal')->with(compact('company_loan'));
    }

    public function updateCompanyLoan(Request $request, $id)
    {
        $this->checkModuleAndPermission('company_loan.edit');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
        ], [
            'name.required' => __('company_loan.name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $company_loan = CompanyLoan::where('business_id', $business_id)->findOrFail($id);

            $company_loan->name = $request->name;
            $company_loan->phone = $request->phone;
            $company_loan->address = $request->address;
            $company_loan->save();

            $output = ['success' => 1, 'msg' => __('company_loan.update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    public function deleteCompanyLoan($id)
    {
        $this->checkModuleAndPermission('company_loan.delete');

        if (! request()->ajax()) {
            abort(404);
        }
        try {
            $business_id = request()->session()->get('user.business_id');
            $company_loan = CompanyLoan::where('business_id', $business_id)->findOrFail($id);
            $company_loan->transactions()->delete();
            $company_loan->delete();

            $output = ['success' => true, 'msg' => __('company_loan.delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    public function showCompanyLoanDetails($id)
    {
        $this->checkModuleAndPermission('company_loan.view');

        $business_id = request()->session()->get('user.business_id');
        $company_loan = CompanyLoan::where('business_id', $business_id)->with('transactions')->findOrFail($id);

        $total_loan = (float) $company_loan->transactions->where('transaction_type', 'loan')->sum('amount');
        $total_repay = (float) $company_loan->transactions->where('transaction_type', 'repay')->sum('amount');
        $current_balance = $total_loan - $total_repay;

        return view('company_loan.show')->with(compact('company_loan', 'total_loan', 'total_repay', 'current_balance'));
    }

    public function storeCompanyLoanTransaction(Request $request)
    {
        $this->checkModuleAndPermission('company_loan.transaction');

        $request->validate([
            'company_loan_id' => 'required|integer',
            'transaction_type' => 'required|in:loan,repay',
            'amount' => 'required|numeric|min:0.0001',
            'note' => 'nullable|string',
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $company_loan = CompanyLoan::where('business_id', $business_id)->findOrFail($request->company_loan_id);

            $txn = CompanyLoanTransaction::create([
                'business_id' => $business_id,
                'company_loan_id' => $company_loan->id,
                'transaction_type' => $request->transaction_type,
                'amount' => $request->amount,
                'note' => $request->note,
                'created_by' => $user_id,
            ]);

            if ($request->transaction_type === 'loan') {
                CashBook::createEntry($business_id, $txn->created_at->toDateString(), 'income', CashBook::CATEGORY_COMPANY_LOAN_RECEIVE, $request->amount, $request->note, CashBook::REF_COMPANY_LOAN, $txn->id, $user_id);
            } elseif ($request->transaction_type === 'repay') {
                CashBook::createEntry($business_id, $txn->created_at->toDateString(), 'expense', CashBook::CATEGORY_COMPANY_LOAN_REPAY, $request->amount, $request->note, CashBook::REF_COMPANY_LOAN, $txn->id, $user_id);
            }

            $output = ['success' => 1, 'msg' => __('company_loan.transaction_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }
}

