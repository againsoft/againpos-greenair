<?php

namespace App\Http\Controllers;

use App\Account;
use App\AccountTransaction;
use App\CashBook;
use App\Staff;
use App\StaffTransaction;
use App\StaffTransactionType;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class StaffController extends Controller
{
    protected $moduleUtil;

    protected $util;

    public function __construct(ModuleUtil $moduleUtil, Util $util)
    {
        $this->moduleUtil = $moduleUtil;
        $this->util = $util;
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
        if (! in_array('staff_management', $enabled_modules)) {
            abort(403, 'Staff Management module is disabled.');
        }
    }

    /**
     * Remove linked cash book line and payment-account transaction for a staff ledger row.
     */
    protected function purgeStaffTransactionSideEffects(int $business_id, StaffTransaction $txn): void
    {
        CashBook::where('business_id', $business_id)
            ->where('reference_type', CashBook::REF_STAFF)
            ->where('reference_id', $txn->id)
            ->delete();

        if ($txn->account_transaction_id) {
            $at = AccountTransaction::find($txn->account_transaction_id);
            if ($at) {
                $at->delete();
            }
        }
    }

    /**
     * Payment account movement for staff ledger (return / loan return = credit; others = debit).
     */
    protected function staffLedgerAccountTransactionType(StaffTransactionType $type): string
    {
        if (in_array($type->code, ['return', 'loan_return'], true)) {
            return 'credit';
        }

        return 'debit';
    }

    protected function buildStaffLedgerAccountNote(Staff $staff, ?string $userNote): string
    {
        $note = __('staff.ledger_account_note').' — '.$staff->name;
        $userNote = trim((string) $userNote);
        if ($userNote !== '') {
            $note .= ' — '.$userNote;
        }

        return $note;
    }

    /**
     * @return \Illuminate\Http\JsonResponse|null
     */
    protected function validateStaffLedgerPaymentAccount(Request $request, int $business_id, bool $has_payment_accounts)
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
        ], [], ['account_id' => __('staff.payment_account')]);

        if ($accValidator->fails()) {
            return response()->json([
                'message' => __('messages.something_went_wrong'),
                'errors' => $accValidator->errors(),
            ], 422);
        }

        return null;
    }

    protected function upsertStaffLedgerAccountTransaction(
        StaffTransactionType $type,
        float $amountNum,
        int $accountId,
        int $userId,
        string $noteAt,
        ?int $existingAccountTransactionId = null
    ): int {
        $atType = $this->staffLedgerAccountTransactionType($type);

        if ($existingAccountTransactionId) {
            $at = AccountTransaction::find($existingAccountTransactionId);
            if ($at) {
                $at->amount = $amountNum;
                $at->account_id = $accountId;
                $at->type = $atType;
                $at->note = $noteAt;
                $at->save();

                return (int) $at->id;
            }
        }

        $at = AccountTransaction::createAccountTransaction([
            'amount' => $amountNum,
            'account_id' => $accountId,
            'type' => $atType,
            'operation_date' => Carbon::now()->format('Y-m-d H:i:s'),
            'created_by' => $userId,
            'note' => $noteAt,
        ]);

        return (int) $at->id;
    }

    protected function clearStaffLedgerPaymentAccount(StaffTransaction $transaction): void
    {
        if ($transaction->account_transaction_id) {
            $at = AccountTransaction::find($transaction->account_transaction_id);
            if ($at) {
                $at->delete();
            }
            $transaction->account_transaction_id = null;
        }
        $transaction->account_id = null;
    }

    /**
     * Keep cash book line in sync with staff transaction (advance / return).
     */
    protected function syncCashBookLineForStaffTransaction(int $business_id, StaffTransaction $txn): void
    {
        $enabled = session('business.enabled_modules', []);
        if (! is_array($enabled) || ! in_array('cash_book', $enabled, true)) {
            CashBook::where('business_id', $business_id)
                ->where('reference_type', CashBook::REF_STAFF)
                ->where('reference_id', $txn->id)
                ->delete();

            return;
        }

        $txn->loadMissing('transactionType');
        $type = $txn->transactionType;
        if (! $type) {
            return;
        }

        $existing = CashBook::where('business_id', $business_id)
            ->where('reference_type', CashBook::REF_STAFF)
            ->where('reference_id', $txn->id)
            ->first();

        $dateStr = $txn->created_at->toDateString();
        $amount = (float) $txn->amount;
        $note = $txn->note;

        if ($type->code === 'advance') {
            if ($existing) {
                $existing->update([
                    'transaction_date' => $dateStr,
                    'transaction_type' => CashBook::TYPE_EXPENSE,
                    'category' => CashBook::CATEGORY_STAFF_ADVANCE,
                    'amount' => $amount,
                    'note' => $note,
                ]);
            } else {
                CashBook::createEntry($business_id, $dateStr, CashBook::TYPE_EXPENSE, CashBook::CATEGORY_STAFF_ADVANCE, $amount, $note, CashBook::REF_STAFF, $txn->id, $txn->created_by);
            }
        } elseif ($type->code === 'return') {
            if ($existing) {
                $existing->update([
                    'transaction_date' => $dateStr,
                    'transaction_type' => CashBook::TYPE_INCOME,
                    'category' => CashBook::CATEGORY_STAFF_RETURN,
                    'amount' => $amount,
                    'note' => $note,
                ]);
            } else {
                CashBook::createEntry($business_id, $dateStr, CashBook::TYPE_INCOME, CashBook::CATEGORY_STAFF_RETURN, $amount, $note, CashBook::REF_STAFF, $txn->id, $txn->created_by);
            }
        } else {
            if ($existing) {
                $existing->delete();
            }
        }
    }

    /**
     * Staff list page.
     */
    public function index()
    {
        $this->checkModuleAndPermission('staff.view');

        StaffTransactionType::ensureDefaultsForBusiness((int) session()->get('user.business_id'));

        return view('staff.index');
    }

    /**
     * DataTables JSON for staff list.
     */
    public function getStaffDatatable()
    {
        $this->checkModuleAndPermission('staff.view');

        $business_id = request()->session()->get('user.business_id');

        StaffTransactionType::ensureDefaultsForBusiness((int) $business_id);

        $staff = Staff::where('as_staff.business_id', $business_id)
            ->leftJoin(DB::raw('(SELECT st.staff_id,
                SUM(CASE WHEN stt.effect = \'debit\' THEN st.amount ELSE 0 END) as total_debit,
                SUM(CASE WHEN stt.effect = \'credit\' THEN st.amount ELSE 0 END) as total_credit
                FROM as_staff_transactions st
                INNER JOIN as_staff_transaction_types stt ON stt.id = st.staff_transaction_type_id
                GROUP BY st.staff_id) as t'), 'as_staff.id', '=', 't.staff_id')
            ->select(
                'as_staff.id',
                'as_staff.name',
                'as_staff.phone',
                'as_staff.position',
                'as_staff.salary',
                DB::raw('COALESCE(t.total_debit, 0) - COALESCE(t.total_credit, 0) as current_balance')
            );

        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $symbol = $currency['symbol'] ?? '';
        $placement = session('business.currency_symbol_placement', 'before');

        return DataTables::of($staff)
            ->addColumn('action', function ($row) {
                $html = '<div class="btn-group">
                    <button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline tw-dw-btn-info tw-w-max dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
                    .__('messages.actions').' <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">';
                if (auth()->user()->can('staff.view')) {
                    $html .= '<li><a href="'.action([\App\Http\Controllers\StaffController::class, 'showLedger'], [$row->id]).'"><i class="glyphicon glyphicon-list"></i> '.__('staff.view_ledger').'</a></li>';
                }
                if (auth()->user()->can('staff.edit')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\StaffController::class, 'edit'], [$row->id]).'" class="edit_staff_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                }
                if (auth()->user()->can('staff.delete')) {
                    $html .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\StaffController::class, 'deleteStaff'], [$row->id]).'" class="delete_staff"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                }
                $html .= '</ul></div>';
                return $html;
            })
            ->addColumn('salary_display', function ($row) use ($precision, $decimal, $thousand, $symbol, $placement) {
                $val = $row->salary !== null ? (float) $row->salary : 0;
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
            ->rawColumns(['action', 'salary_display', 'current_balance_display'])
            ->make(true);
    }

    /**
     * Store new staff (AJAX).
     */
    public function storeStaff(Request $request)
    {
        $this->checkModuleAndPermission('staff.create');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'nid' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:191',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
        ], [
            'name.required' => __('staff.name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $user_id = $request->session()->get('user.id');

            Staff::create([
                'business_id' => $business_id,
                'name' => $request->name,
                'phone' => $request->phone,
                'address' => $request->address,
                'nid' => $request->nid,
                'position' => $request->position,
                'salary' => $request->filled('salary') ? $request->salary : null,
                'joining_date' => $request->filled('joining_date') ? $request->joining_date : null,
                'created_by' => $user_id,
            ]);

            StaffTransactionType::ensureDefaultsForBusiness((int) $business_id);

            $output = ['success' => 1, 'msg' => __('staff.staff_add_success')];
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
        $this->checkModuleAndPermission('staff.edit');

        $business_id = request()->session()->get('user.business_id');
        $staff = Staff::where('business_id', $business_id)->findOrFail($id);

        return view('staff.edit_modal')->with(compact('staff'));
    }

    /**
     * Update staff (AJAX).
     */
    public function updateStaff(Request $request, $id)
    {
        $this->checkModuleAndPermission('staff.edit');

        $request->validate([
            'name' => 'required|string|max:191',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'nid' => 'nullable|string|max:100',
            'position' => 'nullable|string|max:191',
            'salary' => 'nullable|numeric|min:0',
            'joining_date' => 'nullable|date',
        ], [
            'name.required' => __('staff.name_required'),
        ]);

        try {
            $business_id = $request->session()->get('user.business_id');
            $staff = Staff::where('business_id', $business_id)->findOrFail($id);

            $staff->name = $request->name;
            $staff->phone = $request->phone;
            $staff->address = $request->address;
            $staff->nid = $request->nid;
            $staff->position = $request->position;
            $staff->salary = $request->filled('salary') ? $request->salary : null;
            $staff->joining_date = $request->filled('joining_date') ? $request->joining_date : null;
            $staff->save();

            $output = ['success' => 1, 'msg' => __('staff.staff_update_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Delete staff (AJAX).
     */
    public function deleteStaff($id)
    {
        $this->checkModuleAndPermission('staff.delete');

        if (! request()->ajax()) {
            abort(404);
        }
        try {
            $business_id = request()->session()->get('user.business_id');
            $staff = Staff::where('business_id', $business_id)->findOrFail($id);
            $staff->load('transactions');
            foreach ($staff->transactions as $txn) {
                $this->purgeStaffTransactionSideEffects((int) $business_id, $txn);
            }
            $staff->transactions()->delete();
            $staff->delete();

            $output = ['success' => true, 'msg' => __('staff.staff_delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Staff ledger page.
     */
    public function showLedger($id)
    {
        $this->checkModuleAndPermission('staff.view');

        $business_id = request()->session()->get('user.business_id');
        StaffTransactionType::ensureDefaultsForBusiness((int) $business_id);

        $staff = Staff::where('business_id', $business_id)->with(['transactions' => function ($q) {
            $q->with(['transactionType', 'account'])->orderBy('created_at');
        }])->findOrFail($id);

        $transaction_types = StaffTransactionType::where('business_id', $business_id)->orderBy('effect')->orderBy('name')->get();

        $account_module_enabled = $this->moduleUtil->isModuleEnabled('account', $business_id);
        $payment_accounts = [];
        if ($account_module_enabled) {
            $payment_accounts = \App\Account::where('business_id', $business_id)
                ->where('is_closed', 0)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all();
        }
        $has_payment_accounts = ! empty($payment_accounts);

        $running_balance = 0;
        $ledger_rows = [];
        foreach ($staff->transactions as $txn) {
            $debit = $txn->isDebit() ? (float) $txn->amount : 0;
            $credit = $txn->isCredit() ? (float) $txn->amount : 0;
            $running_balance += ($debit - $credit);
            $typeLabel = $txn->transactionType ? $txn->transactionType->displayName() : '—';
            $ledger_rows[] = (object) [
                'id' => $txn->id,
                'date' => $txn->created_at,
                'transaction_type_label' => $typeLabel,
                'payment_account' => ($txn->isDebit() && $txn->account) ? $txn->account->name : '—',
                'note' => $txn->note,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $running_balance,
            ];
        }

        $total_debit = (float) $staff->transactions->sum(function ($t) {
            return $t->isDebit() ? (float) $t->amount : 0;
        });
        $total_credit = (float) $staff->transactions->sum(function ($t) {
            return $t->isCredit() ? (float) $t->amount : 0;
        });
        $current_balance = $total_debit - $total_credit;

        return view('staff.ledger')->with(compact('staff', 'ledger_rows', 'total_debit', 'total_credit', 'current_balance', 'transaction_types', 'payment_accounts', 'has_payment_accounts'));
    }

    /**
     * Store staff transaction (AJAX).
     */
    public function storeStaffTransaction(Request $request)
    {
        $this->checkModuleAndPermission('staff.transaction');

        $business_id = (int) $request->session()->get('user.business_id');
        StaffTransactionType::ensureDefaultsForBusiness($business_id);

        $account_module_enabled = $this->moduleUtil->isModuleEnabled('account', $business_id);
        $has_payment_accounts = $account_module_enabled && \App\Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->exists();

        $typeRule = [
            'required',
            'integer',
            Rule::exists('as_staff_transaction_types', 'id')->where(function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            }),
        ];

        $rules = [
            'staff_id' => 'required|integer',
            'staff_transaction_type_id' => $typeRule,
            'note' => 'nullable|string',
        ];

        if ($has_payment_accounts) {
            $rules['amount'] = 'required';
            $rules['account_id'] = [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('is_closed', 0)
                        ->whereNull('deleted_at');
                }),
            ];
        } else {
            $rules['amount'] = 'required|numeric|min:0.0001';
        }

        $request->validate($rules);

        try {
            $user_id = $request->session()->get('user.id');

            $staff = Staff::where('business_id', $business_id)->findOrFail($request->staff_id);

            $type = StaffTransactionType::where('business_id', $business_id)
                ->where('id', $request->staff_transaction_type_id)
                ->firstOrFail();

            $amountNum = $this->util->num_uf($request->amount);

            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            if ($response = $this->validateStaffLedgerPaymentAccount($request, $business_id, $has_payment_accounts)) {
                return $response;
            }

            if ($has_payment_accounts) {
                $txn = DB::transaction(function () use ($business_id, $staff, $type, $amountNum, $request, $user_id) {
                    $noteAt = $this->buildStaffLedgerAccountNote($staff, $request->note);
                    $atId = $this->upsertStaffLedgerAccountTransaction(
                        $type,
                        $amountNum,
                        (int) $request->account_id,
                        $user_id,
                        $noteAt
                    );

                    return StaffTransaction::create([
                        'business_id' => $business_id,
                        'staff_id' => $staff->id,
                        'staff_transaction_type_id' => $type->id,
                        'amount' => $amountNum,
                        'note' => $request->note,
                        'account_id' => (int) $request->account_id,
                        'account_transaction_id' => $atId,
                        'created_by' => $user_id,
                    ]);
                });
            } else {
                $txn = StaffTransaction::create([
                    'business_id' => $business_id,
                    'staff_id' => $staff->id,
                    'staff_transaction_type_id' => $type->id,
                    'amount' => $amountNum,
                    'note' => $request->note,
                    'account_id' => null,
                    'account_transaction_id' => null,
                    'created_by' => $user_id,
                ]);
            }

            if ($txn) {
                $txn->loadMissing('transactionType');
                $this->syncCashBookLineForStaffTransaction($business_id, $txn);
            }

            $output = ['success' => 1, 'msg' => __('staff.transaction_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Edit staff ledger transaction (modal HTML).
     */
    public function editStaffTransaction(Staff $staff, StaffTransaction $transaction)
    {
        $this->checkModuleAndPermission('staff.transaction');

        $business_id = (int) request()->session()->get('user.business_id');
        if ((int) $staff->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->staff_id !== (int) $staff->id) {
            abort(404);
        }

        StaffTransactionType::ensureDefaultsForBusiness($business_id);
        $transaction_types = StaffTransactionType::where('business_id', $business_id)->orderBy('effect')->orderBy('name')->get();

        $account_module_enabled = $this->moduleUtil->isModuleEnabled('account', $business_id);
        $payment_accounts = [];
        if ($account_module_enabled) {
            $payment_accounts = Account::where('business_id', $business_id)
                ->where('is_closed', 0)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all();
        }
        $has_payment_accounts = ! empty($payment_accounts);

        $txn = $transaction->load(['transactionType', 'account']);

        return view('staff.edit_transaction_modal', compact('staff', 'txn', 'transaction_types', 'payment_accounts', 'has_payment_accounts'));
    }

    /**
     * Update staff ledger transaction (AJAX).
     */
    public function updateStaffTransaction(Request $request, Staff $staff, StaffTransaction $transaction)
    {
        $this->checkModuleAndPermission('staff.transaction');

        if (! $request->ajax()) {
            abort(404);
        }

        $business_id = (int) $request->session()->get('user.business_id');
        if ((int) $staff->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->staff_id !== (int) $staff->id) {
            abort(404);
        }

        StaffTransactionType::ensureDefaultsForBusiness($business_id);

        $account_module_enabled = $this->moduleUtil->isModuleEnabled('account', $business_id);
        $has_payment_accounts = $account_module_enabled && Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->exists();

        $typeRule = [
            'required',
            'integer',
            Rule::exists('as_staff_transaction_types', 'id')->where(function ($q) use ($business_id) {
                $q->where('business_id', $business_id);
            }),
        ];

        $rules = [
            'staff_transaction_type_id' => $typeRule,
            'note' => 'nullable|string',
        ];

        if ($has_payment_accounts) {
            $rules['amount'] = 'required';
            $rules['account_id'] = [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                    $q->where('business_id', $business_id)
                        ->where('is_closed', 0)
                        ->whereNull('deleted_at');
                }),
            ];
        } else {
            $rules['amount'] = 'required|numeric|min:0.0001';
        }

        $request->validate($rules);

        try {
            $user_id = $request->session()->get('user.id');

            $type = StaffTransactionType::where('business_id', $business_id)
                ->where('id', $request->staff_transaction_type_id)
                ->firstOrFail();

            $amountNum = $this->util->num_uf($request->amount);
            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            if ($response = $this->validateStaffLedgerPaymentAccount($request, $business_id, $has_payment_accounts)) {
                return $response;
            }

            DB::transaction(function () use ($business_id, $staff, $transaction, $type, $amountNum, $request, $user_id, $has_payment_accounts) {
                $transaction->staff_transaction_type_id = $type->id;
                $transaction->amount = $amountNum;
                $transaction->note = $request->note;

                if ($has_payment_accounts) {
                    $noteAt = $this->buildStaffLedgerAccountNote($staff, $request->note);
                    $atId = $this->upsertStaffLedgerAccountTransaction(
                        $type,
                        $amountNum,
                        (int) $request->account_id,
                        $user_id,
                        $noteAt,
                        $transaction->account_transaction_id ? (int) $transaction->account_transaction_id : null
                    );
                    $transaction->account_id = (int) $request->account_id;
                    $transaction->account_transaction_id = $atId;
                } else {
                    $this->clearStaffLedgerPaymentAccount($transaction);
                }

                $transaction->save();
            });

            $transaction->refresh();
            $transaction->loadMissing('transactionType');
            $this->syncCashBookLineForStaffTransaction($business_id, $transaction);

            return response()->json(['success' => 1, 'msg' => __('staff.transaction_update_success')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * Delete staff ledger transaction (AJAX).
     */
    public function destroyStaffTransaction(Request $request, Staff $staff, StaffTransaction $transaction)
    {
        $this->checkModuleAndPermission('staff.transaction');

        if (! $request->ajax()) {
            abort(404);
        }

        $business_id = (int) $request->session()->get('user.business_id');
        if ((int) $staff->business_id !== $business_id
            || (int) $transaction->business_id !== $business_id
            || (int) $transaction->staff_id !== (int) $staff->id) {
            abort(404);
        }

        try {
            DB::transaction(function () use ($business_id, $transaction) {
                $this->purgeStaffTransactionSideEffects($business_id, $transaction);
                $transaction->delete();
            });

            return response()->json(['success' => true, 'msg' => __('staff.transaction_delete_success')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * JSON: debit / credit transaction types for manage tab.
     */
    public function transactionTypesManageList(Request $request)
    {
        $this->checkModuleAndPermission('staff.edit');
        $business_id = (int) $request->session()->get('user.business_id');
        StaffTransactionType::ensureDefaultsForBusiness($business_id);

        $debit = StaffTransactionType::where('business_id', $business_id)
            ->where('effect', 'debit')
            ->orderBy('name')
            ->get(['id', 'name', 'effect', 'is_system', 'code']);

        $credit = StaffTransactionType::where('business_id', $business_id)
            ->where('effect', 'credit')
            ->orderBy('name')
            ->get(['id', 'name', 'effect', 'is_system', 'code']);

        return response()->json([
            'debit' => $debit->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'effect' => $row->effect,
                'is_system' => (bool) $row->is_system,
                'code' => $row->code,
            ])->values(),
            'credit' => $credit->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'effect' => $row->effect,
                'is_system' => (bool) $row->is_system,
                'code' => $row->code,
            ])->values(),
        ]);
    }

    /**
     * Add custom staff transaction type.
     */
    public function storeTransactionType(Request $request)
    {
        $this->checkModuleAndPermission('staff.edit');

        $request->validate([
            'name' => 'required|string|max:191',
            'effect' => 'required|in:debit,credit',
        ]);

        try {
            $business_id = (int) $request->session()->get('user.business_id');
            StaffTransactionType::ensureDefaultsForBusiness($business_id);

            $type = StaffTransactionType::create([
                'business_id' => $business_id,
                'code' => null,
                'name' => $request->name,
                'effect' => $request->effect,
                'is_system' => false,
            ]);

            return response()->json([
                'success' => 1,
                'msg' => __('staff.transaction_type_added'),
                'type' => $type,
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * Delete a custom transaction type (not in use).
     */
    public function destroyTransactionType(Request $request, $id)
    {
        $this->checkModuleAndPermission('staff.edit');

        $business_id = (int) $request->session()->get('user.business_id');
        $type = StaffTransactionType::where('business_id', $business_id)->findOrFail($id);

        if ($type->is_system) {
            return response()->json(['success' => 0, 'msg' => __('staff.transaction_type_system_locked')]);
        }

        if (StaffTransaction::where('staff_transaction_type_id', $type->id)->exists()) {
            return response()->json(['success' => 0, 'msg' => __('staff.transaction_type_in_use')]);
        }

        try {
            $type->delete();

            return response()->json(['success' => 1, 'msg' => __('staff.transaction_type_deleted')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }
}
