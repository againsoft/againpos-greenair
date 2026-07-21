<?php

namespace App\Http\Controllers;

use App\CashBook;
use App\Payroll;
use App\PayrollPayment;
use App\Staff;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class PayrollController extends Controller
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
        if (! in_array('payroll_management', $enabled_modules)) {
            abort(403, 'Payroll Management module is disabled.');
        }
    }

    /**
     * Payroll list page.
     */
    public function index()
    {
        $this->checkModuleAndPermission('payroll.view');

        $business_id = request()->session()->get('user.business_id');
        $staff_list = Staff::where('business_id', $business_id)->orderBy('name')->get(['id', 'name', 'salary']);

        return view('payroll.index')->with(compact('staff_list'));
    }

    /**
     * DataTables JSON for payroll list.
     */
    public function getPayrollDatatable()
    {
        $this->checkModuleAndPermission('payroll.view');

        $business_id = request()->session()->get('user.business_id');

        $payrolls = Payroll::where('as_payroll.business_id', $business_id)
            ->join('as_staff', 'as_payroll.staff_id', '=', 'as_staff.id')
            ->select(
                'as_payroll.id',
                'as_payroll.staff_id',
                'as_staff.name as staff_name',
                'as_payroll.payroll_month',
                'as_payroll.basic_salary',
                'as_payroll.allowance',
                'as_payroll.deduction',
                'as_payroll.advance_adjustment',
                'as_payroll.net_salary',
                'as_payroll.payment_status'
            );

        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $symbol = $currency['symbol'] ?? '';
        $placement = session('business.currency_symbol_placement', 'before');
        $dateFormat = session('business.date_format', 'm/d/Y');

        $formatMoney = function ($val) use ($precision, $decimal, $thousand, $symbol, $placement) {
            $val = (float) $val;
            $formatted = number_format($val, $precision, $decimal, $thousand);
            return $placement == 'after' ? $formatted.' '.$symbol : $symbol.' '.$formatted;
        };

        return DataTables::of($payrolls)
            ->addColumn('action', function ($row) {
                $html = '<div class="btn-group">
                    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
                    .__('messages.actions').' <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';
                if (auth()->user()->can('payroll.view')) {
                    $html .= '<li><a href="'.action([\App\Http\Controllers\PayrollController::class, 'viewPayroll'], [$row->id]).'"><i class="glyphicon glyphicon-eye-open"></i> '.__('messages.view').'</a></li>';
                }
                if (auth()->user()->can('payroll.pay') && $row->payment_status === 'unpaid') {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\PayrollController::class, 'paySalaryModal'], [$row->id]).'" class="pay_salary_btn"><i class="glyphicon glyphicon-usd"></i> '.__('payroll.pay_salary').'</a></li>';
                }
                if (auth()->user()->can('payroll.delete')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\PayrollController::class, 'deletePayroll'], [$row->id]).'" class="delete_payroll"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                }
                $html .= '</ul></div>';
                return $html;
            })
            ->addColumn('payroll_month_display', function ($row) use ($dateFormat) {
                return \Carbon\Carbon::parse($row->payroll_month)->format($dateFormat);
            })
            ->addColumn('basic_salary_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e((float) $row->basic_salary).'">'.e($formatMoney($row->basic_salary)).'</span>';
            })
            ->addColumn('allowance_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e((float) $row->allowance).'">'.e($formatMoney($row->allowance)).'</span>';
            })
            ->addColumn('deduction_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e((float) $row->deduction).'">'.e($formatMoney($row->deduction)).'</span>';
            })
            ->addColumn('advance_adjustment_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e((float) $row->advance_adjustment).'">'.e($formatMoney($row->advance_adjustment)).'</span>';
            })
            ->addColumn('net_salary_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e((float) $row->net_salary).'">'.e($formatMoney($row->net_salary)).'</span>';
            })
            ->addColumn('payment_status_display', function ($row) {
                return $row->payment_status === 'paid'
                    ? '<span class="label label-success">'.__('payroll.paid').'</span>'
                    : '<span class="label label-warning">'.__('payroll.unpaid').'</span>';
            })
            ->rawColumns(['action', 'basic_salary_display', 'allowance_display', 'deduction_display', 'advance_adjustment_display', 'net_salary_display', 'payment_status_display'])
            ->make(true);
    }

    /**
     * Get staff salary and current balance for payroll form (AJAX).
     */
    public function getStaffForPayroll($staff_id)
    {
        $this->checkModuleAndPermission('payroll.create');

        $business_id = request()->session()->get('user.business_id');
        $staff = Staff::where('business_id', $business_id)->findOrFail($staff_id);

        $salary = $staff->salary !== null ? (float) $staff->salary : 0;
        $advance_balance = max(0, (float) $staff->current_balance);

        return response()->json([
            'salary' => $salary,
            'advance_balance' => $advance_balance,
        ]);
    }

    /**
     * Store new payroll (AJAX).
     */
    public function storePayroll(Request $request)
    {
        $this->checkModuleAndPermission('payroll.create');

        $request->validate([
            'staff_id' => 'required|integer',
            'payroll_month' => 'required|date',
            'basic_salary' => 'required|numeric|min:0',
            'allowance' => 'nullable|numeric|min:0',
            'deduction' => 'nullable|numeric|min:0',
            'advance_adjustment' => 'nullable|numeric|min:0',
        ], [
            'staff_id.required' => __('payroll.staff_required'),
            'payroll_month.required' => __('payroll.payroll_month_required'),
            'basic_salary.required' => __('payroll.basic_salary_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $staff = Staff::where('business_id', $business_id)->findOrFail($request->staff_id);

            $basic_salary = (float) $request->basic_salary;
            $allowance = (float) ($request->allowance ?? 0);
            $deduction = (float) ($request->deduction ?? 0);
            $advance_adjustment = (float) ($request->advance_adjustment ?? 0);

            $net_salary = $basic_salary + $allowance - $deduction - $advance_adjustment;

            $payroll_month = \Carbon\Carbon::parse($request->payroll_month)->startOfMonth()->format('Y-m-d');

            $exists = Payroll::where('business_id', $business_id)
                ->where('staff_id', $staff->id)
                ->where('payroll_month', $payroll_month)
                ->exists();

            if ($exists) {
                return response()->json(['success' => 0, 'msg' => __('messages.duplicate_entry')]);
            }

            Payroll::create([
                'business_id' => $business_id,
                'staff_id' => $staff->id,
                'payroll_month' => $payroll_month,
                'basic_salary' => $basic_salary,
                'allowance' => $allowance,
                'deduction' => $deduction,
                'advance_adjustment' => $advance_adjustment,
                'net_salary' => $net_salary,
                'payment_status' => 'unpaid',
                'created_by' => $user_id,
            ]);

            $output = ['success' => 1, 'msg' => __('payroll.payroll_generate_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Payroll details page.
     */
    public function viewPayroll($id)
    {
        $this->checkModuleAndPermission('payroll.view');

        $business_id = request()->session()->get('user.business_id');
        $payroll = Payroll::where('business_id', $business_id)->with('staff', 'payments')->findOrFail($id);

        return view('payroll.show')->with(compact('payroll'));
    }

    /**
     * Pay salary modal content (AJAX load).
     */
    public function paySalaryModal($id)
    {
        $this->checkModuleAndPermission('payroll.pay');

        $business_id = request()->session()->get('user.business_id');
        $payroll = Payroll::where('business_id', $business_id)->with('staff')->findOrFail($id);

        return view('payroll.pay_modal')->with(compact('payroll'));
    }

    /**
     * Store payroll payment and mark as paid (AJAX).
     */
    public function paySalary(Request $request)
    {
        $this->checkModuleAndPermission('payroll.pay');

        $request->validate([
            'payroll_id' => 'required|integer',
            'amount' => 'required|numeric|min:0.0001',
            'payment_method' => 'required|in:cash,bank',
            'note' => 'nullable|string',
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            $payroll = Payroll::where('business_id', $business_id)->findOrFail($request->payroll_id);

            if ($payroll->payment_status === 'paid') {
                return response()->json(['success' => 0, 'msg' => __('payroll.paid')]);
            }

            PayrollPayment::create([
                'business_id' => $business_id,
                'payroll_id' => $payroll->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'note' => $request->note,
                'created_by' => $user_id,
            ]);

            $payroll->payment_status = 'paid';
            $payroll->save();

            CashBook::createEntry($business_id, now()->toDateString(), 'expense', CashBook::CATEGORY_SALARY_PAYMENT, $request->amount, $request->note, CashBook::REF_PAYROLL, $payroll->id, $user_id);

            $output = ['success' => 1, 'msg' => __('payroll.payment_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Delete payroll (AJAX).
     */
    public function deletePayroll($id)
    {
        $this->checkModuleAndPermission('payroll.delete');

        if (! request()->ajax()) {
            abort(404);
        }
        try {
            $business_id = request()->session()->get('user.business_id');
            $payroll = Payroll::where('business_id', $business_id)->findOrFail($id);
            $payroll->payments()->delete();
            $payroll->delete();

            $output = ['success' => true, 'msg' => __('payroll.payroll_delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }
}
