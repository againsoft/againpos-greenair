<?php

namespace App\Http\Controllers;

use App\AccountTransaction;
use App\CashBook;
use App\CashBookCategory;
use App\CashOpeningBalance;
use App\Utils\ModuleUtil;
use App\Utils\Util;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class CashBookController extends Controller
{
    protected $moduleUtil;

    protected $util;

    public function __construct(ModuleUtil $moduleUtil, Util $util)
    {
        $this->moduleUtil = $moduleUtil;
        $this->util = $util;
    }

    /**
     * Payment accounts (Account list) for cash book lines — active, not closed.
     *
     * @return array<int, string> id => name
     */
    protected function paymentAccountsForDropdown(int $business_id): array
    {
        return \App\Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    protected function accountIdValidationRule(int $business_id): array
    {
        return [
            'required',
            'integer',
            Rule::exists('accounts', 'id')->where(function ($q) use ($business_id) {
                $q->where('business_id', $business_id)
                    ->where('is_closed', 0)
                    ->whereNull('deleted_at');
            }),
        ];
    }

    protected function buildAccountTransactionNote(?string $userNote): string
    {
        $prefix = __('cashbook.cash_book_account_note');
        $note = trim((string) $userNote);

        return $note !== '' ? $prefix.' — '.$note : $prefix;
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
        if (! in_array('cash_book', $enabled_modules)) {
            abort(403, 'Cash Book module is disabled.');
        }
    }

    /**
     * Cash Book row edit/update: from Cash Book (module + cashbook.create) or Account Book (account permissions).
     */
    protected function authorizeCashBookEntryEdit(): void
    {
        if (auth()->user()->can('edit_account_transaction') && auth()->user()->can('account.access')) {
            return;
        }
        $this->checkModuleAndPermission('cashbook.create');
    }

    /**
     * Cash Book row delete: from Cash Book or Account Book.
     */
    protected function authorizeCashBookEntryDelete(): void
    {
        if (auth()->user()->can('delete_account_transaction') && auth()->user()->can('account.access')) {
            return;
        }
        $this->checkModuleAndPermission('cashbook.delete');
    }

    /**
     * Category dropdown JSON: Cash Book users or account editors (e.g. editing from Account Book).
     */
    protected function authorizeCashBookCategoriesRead(): void
    {
        if (auth()->user()->can('edit_account_transaction') && auth()->user()->can('account.access')) {
            return;
        }
        $this->checkModuleAndPermission('cashbook.view');
    }

    /**
     * Cash Book page.
     */
    public function index()
    {
        $this->checkModuleAndPermission('cashbook.view');

        $business_id = (int) session()->get('user.business_id');
        CashBookCategory::ensureDefaultsForBusiness($business_id);
        $payment_accounts = $this->paymentAccountsForDropdown($business_id);

        return view('cashbook.index', compact('payment_accounts'));
    }

    /**
     * JSON: categories for a transaction type (dropdown).
     */
    public function categoriesForType(Request $request)
    {
        $this->authorizeCashBookCategoriesRead();
        $business_id = (int) $request->session()->get('user.business_id');
        CashBookCategory::ensureDefaultsForBusiness($business_id);

        $type = $request->input('transaction_type');
        if (! in_array($type, ['income', 'expense'], true)) {
            return response()->json(['categories' => []]);
        }

        $categories = CashBookCategory::where('business_id', $business_id)
            ->where('transaction_type', $type)
            ->orderBy('name')
            ->get(['id', 'name']);

        $out = $categories->map(function ($c) {
            return ['key' => $c->storageKey(), 'name' => $c->name];
        })->values()->all();

        return response()->json(['categories' => $out]);
    }

    /**
     * JSON: both lists for Categories tab (manage).
     */
    public function categoriesManageList(Request $request)
    {
        $this->checkModuleAndPermission('cashbook.view');
        $business_id = (int) $request->session()->get('user.business_id');
        CashBookCategory::ensureDefaultsForBusiness($business_id);

        $income = CashBookCategory::where('business_id', $business_id)
            ->where('transaction_type', 'income')
            ->orderBy('name')
            ->get(['id', 'name']);
        $expense = CashBookCategory::where('business_id', $business_id)
            ->where('transaction_type', 'expense')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'income' => $income,
            'expense' => $expense,
        ]);
    }

    /**
     * Add category (income or expense).
     */
    public function storeCategory(Request $request)
    {
        $this->checkModuleAndPermission('cashbook.create');

        $request->validate([
            'name' => 'required|string|max:191',
            'transaction_type' => 'required|in:income,expense',
        ]);

        try {
            $business_id = (int) $request->session()->get('user.business_id');
            $cat = CashBookCategory::create([
                'business_id' => $business_id,
                'transaction_type' => $request->transaction_type,
                'name' => $request->name,
            ]);

            return response()->json([
                'success' => 1,
                'msg' => __('cashbook.category_added'),
                'category' => ['key' => $cat->storageKey(), 'name' => $cat->name],
            ]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * Delete a custom category (only if not used).
     */
    public function destroyCategory(Request $request, $id)
    {
        $this->checkModuleAndPermission('cashbook.create');

        $business_id = (int) $request->session()->get('user.business_id');
        $category = CashBookCategory::where('business_id', $business_id)->findOrFail($id);
        $storageKey = $category->storageKey();

        if (CashBook::where('business_id', $business_id)->where('category', $storageKey)->exists()) {
            return response()->json(['success' => 0, 'msg' => __('cashbook.category_in_use')]);
        }

        try {
            $category->delete();

            return response()->json(['success' => 1, 'msg' => __('cashbook.category_deleted')]);
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());

            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
    }

    /**
     * DataTables JSON for cash book (with filters). Returns all filtered rows with running balance (client-side mode).
     */
    public function getCashBookDatatable(Request $request)
    {
        $this->checkModuleAndPermission('cashbook.view');

        $business_id = $request->session()->get('user.business_id');

        $opening_balance = CashOpeningBalance::getForBusiness($business_id);

        $query = CashBook::where('business_id', $business_id)
            ->with('account')
            ->orderBy('transaction_date')
            ->orderBy('id');

        if ($request->filled('start_date')) {
            $query->where('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('transaction_type') && in_array($request->transaction_type, ['income', 'expense'])) {
            $query->where('transaction_type', $request->transaction_type);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $rows = $query->get();

        $balance = (float) $opening_balance;
        $dateFormat = session('business.date_format', 'm/d/Y');
        $data = [];
        foreach ($rows as $row) {
            $income = $row->transaction_type === 'income' ? (float) $row->amount : 0;
            $expense = $row->transaction_type === 'expense' ? (float) $row->amount : 0;
            $balance += $income - $expense;

            $data[] = [
                'id' => $row->id,
                'date' => $row->transaction_date->format($dateFormat),
                'category' => CashBook::labelForCategory($business_id, $row->category),
                'payment_account' => $row->account ? $row->account->name : '—',
                'note' => $row->note,
                'income' => $income,
                'expense' => $expense,
                'running_balance' => $balance,
                'can_edit' => CashBook::isDirectlyManageable($row->reference_type),
                'can_delete' => CashBook::isDirectlyManageable($row->reference_type),
            ];
        }

        // Newest transaction first; running_balance values stay chronological (per row after that line).
        $data = array_reverse($data);

        $running_balance_total = (float) $balance;

        $currency = session('currency', []);
        $precision = session('business.currency_precision', 2);
        $decimal = $currency['decimal_separator'] ?? '.';
        $thousand = $currency['thousand_separator'] ?? ',';
        $symbol = $currency['symbol'] ?? '';
        $placement = session('business.currency_symbol_placement', 'before');

        $formatMoney = function ($val) use ($precision, $decimal, $thousand, $symbol, $placement) {
            $formatted = number_format((float) $val, $precision, $decimal, $thousand);
            return $placement == 'after' ? $formatted.' '.$symbol : $symbol.' '.$formatted;
        };

        return DataTables::of(collect($data))
            ->with('opening_balance', $opening_balance)
            ->with('running_balance_total', $running_balance_total)
            ->addColumn('action', function ($row) {
                $id = is_array($row) ? ($row['id'] ?? null) : ($row->id ?? null);
                $items = '';
                if (auth()->user()->can('cashbook.create')) {
                    $items .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\CashBookController::class, 'editTransaction'], [$id]).'" class="edit_cashbook_btn"><i class="glyphicon glyphicon-edit"></i> '.__('messages.edit').'</a></li>';
                }
                if (auth()->user()->can('cashbook.delete')) {
                    $items .= '<li><a href="#" data-href="'.action([\App\Http\Controllers\CashBookController::class, 'deleteTransaction'], [$id]).'" class="delete_cashbook_btn_menu"><i class="glyphicon glyphicon-trash"></i> '.__('messages.delete').'</a></li>';
                }
                if ($items === '') {
                    return '<span class="text-muted">—</span>';
                }

                return '<div class="btn-group">
                    <button type="button" class="btn btn-xs btn-info dropdown-toggle" data-toggle="dropdown" aria-expanded="false">'
                    .__('messages.actions').' <span class="caret"></span></button>
                    <ul class="dropdown-menu dropdown-menu-left" role="menu">'.$items.'</ul></div>';
            })
            ->addColumn('income_display', function ($row) use ($formatMoney) {
                return $row['income'] > 0 ? '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e($row['income']).'">'.e($formatMoney($row['income'])).'</span>' : '—';
            })
            ->addColumn('expense_display', function ($row) use ($formatMoney) {
                return $row['expense'] > 0 ? '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e($row['expense']).'">'.e($formatMoney($row['expense'])).'</span>' : '—';
            })
            ->addColumn('running_balance_display', function ($row) use ($formatMoney) {
                return '<span class="display_currency" data-currency_symbol="true" data-orig-value="'.e($row['running_balance']).'">'.e($formatMoney($row['running_balance'])).'</span>';
            })
            ->rawColumns(['action', 'income_display', 'expense_display', 'running_balance_display'])
            ->make(true);
    }

    /**
     * Edit manual transaction (modal).
     */
    public function editTransaction($id)
    {
        $this->authorizeCashBookEntryEdit();

        $business_id = (int) request()->session()->get('user.business_id');
        $entry = CashBook::where('business_id', $business_id)->findOrFail($id);

        if (! CashBook::isDirectlyManageable($entry->reference_type)) {
            abort(403, 'Unauthorized action.');
        }

        $payment_accounts = $this->paymentAccountsForDropdown($business_id);

        return view('cashbook.edit_modal')->with(compact('entry', 'payment_accounts'));
    }

    /**
     * Update manual transaction (AJAX).
     */
    public function updateTransaction(Request $request, $id)
    {
        $this->authorizeCashBookEntryEdit();

        $business_id = (int) $request->session()->get('user.business_id');

        $request->validate([
            'transaction_date' => 'required|date',
            'transaction_type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'amount' => 'required',
            'account_id' => $this->accountIdValidationRule($business_id),
            'note' => 'nullable|string',
        ]);

        if (! CashBook::isValidCategoryForTransaction($business_id, $request->transaction_type, $request->category)) {
            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }

        try {
            $entry = CashBook::where('business_id', $business_id)->findOrFail($id);

            if (! CashBook::isDirectlyManageable($entry->reference_type)) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            $amountNum = $this->util->num_uf($request->amount);
            if ($amountNum <= 0) {
                return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
            }

            $atType = $request->transaction_type === CashBook::TYPE_INCOME ? 'credit' : 'debit';
            $opDate = Carbon::parse($request->transaction_date)->format('Y-m-d H:i:s');
            $atNote = $this->buildAccountTransactionNote($request->note);
            $user_id = (int) $request->session()->get('user.id');

            DB::transaction(function () use ($entry, $request, $amountNum, $atType, $opDate, $atNote, $user_id) {
                $entry->transaction_date = $request->transaction_date;
                $entry->transaction_type = $request->transaction_type;
                $entry->category = $request->category;
                $entry->amount = $amountNum;
                $entry->note = $request->note;
                $entry->account_id = (int) $request->account_id;

                $at = null;
                if ($entry->account_transaction_id) {
                    $at = AccountTransaction::find($entry->account_transaction_id);
                }
                if ($at) {
                    $at->amount = $amountNum;
                    $at->account_id = (int) $request->account_id;
                    $at->type = $atType;
                    $at->operation_date = $opDate;
                    $at->note = $atNote;
                    $at->save();
                } else {
                    $at = AccountTransaction::createAccountTransaction([
                        'amount' => $amountNum,
                        'account_id' => (int) $request->account_id,
                        'type' => $atType,
                        'operation_date' => $opDate,
                        'created_by' => $user_id,
                        'note' => $atNote,
                    ]);
                    $entry->account_transaction_id = $at->id;
                }

                $entry->save();
            });

            $output = ['success' => 1, 'msg' => __('messages.updated_successfully')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Store manual transaction (AJAX).
     */
    public function storeTransaction(Request $request)
    {
        $this->checkModuleAndPermission('cashbook.create');

        $business_id = (int) $request->session()->get('user.business_id');

        $request->validate([
            'transaction_date' => 'required|date',
            'transaction_type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'amount' => 'required',
            'account_id' => $this->accountIdValidationRule($business_id),
            'note' => 'nullable|string',
        ]);

        CashBookCategory::ensureDefaultsForBusiness($business_id);

        if (! CashBookCategory::keyToId($request->category)) {
            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }
        if (! CashBookCategory::where('business_id', $business_id)
            ->where('id', CashBookCategory::keyToId($request->category))
            ->where('transaction_type', $request->transaction_type)
            ->exists()) {
            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }

        $amountNum = $this->util->num_uf($request->amount);
        if ($amountNum <= 0) {
            return response()->json(['success' => 0, 'msg' => __('messages.something_went_wrong')]);
        }

        try {
            $user_id = (int) $request->session()->get('user.id');
            $atType = $request->transaction_type === CashBook::TYPE_INCOME ? 'credit' : 'debit';
            $opDate = Carbon::parse($request->transaction_date)->format('Y-m-d H:i:s');
            $atNote = $this->buildAccountTransactionNote($request->note);

            DB::transaction(function () use ($business_id, $request, $amountNum, $atType, $opDate, $atNote, $user_id) {
                $at = AccountTransaction::createAccountTransaction([
                    'amount' => $amountNum,
                    'account_id' => (int) $request->account_id,
                    'type' => $atType,
                    'operation_date' => $opDate,
                    'created_by' => $user_id,
                    'note' => $atNote,
                ]);

                CashBook::create([
                    'business_id' => $business_id,
                    'transaction_date' => $request->transaction_date,
                    'transaction_type' => $request->transaction_type,
                    'category' => $request->category,
                    'reference_type' => CashBook::REF_MANUAL,
                    'reference_id' => null,
                    'amount' => $amountNum,
                    'note' => $request->note,
                    'account_id' => (int) $request->account_id,
                    'account_transaction_id' => $at->id,
                    'created_by' => $user_id,
                ]);
            });

            $output = ['success' => 1, 'msg' => __('cashbook.transaction_add_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => 0, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Delete transaction (AJAX). Only manual entries can be deleted.
     */
    public function deleteTransaction($id)
    {
        $this->authorizeCashBookEntryDelete();

        if (! request()->ajax()) {
            abort(404);
        }
        try {
            $business_id = request()->session()->get('user.business_id');
            $entry = CashBook::where('business_id', $business_id)->findOrFail($id);

            if (! CashBook::isDirectlyManageable($entry->reference_type)) {
                return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')]);
            }

            DB::transaction(function () use ($entry) {
                if ($entry->account_transaction_id) {
                    $at = AccountTransaction::find($entry->account_transaction_id);
                    if ($at) {
                        $at->delete();
                    }
                }
                $entry->delete();
            });

            $output = ['success' => true, 'msg' => __('cashbook.transaction_delete_success')];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().' Line:'.$e->getLine().' Message:'.$e->getMessage());
            $output = ['success' => false, 'msg' => __('messages.something_went_wrong')];
        }

        return response()->json($output);
    }

    /**
     * Get current running balance (opening + total income - total expense). Optional endpoint.
     */
    public function getRunningBalance(Request $request)
    {
        $this->checkModuleAndPermission('cashbook.view');

        $business_id = $request->session()->get('user.business_id');
        $opening = CashOpeningBalance::getForBusiness($business_id);
        $total_income = (float) CashBook::where('business_id', $business_id)->where('transaction_type', 'income')->sum('amount');
        $total_expense = (float) CashBook::where('business_id', $business_id)->where('transaction_type', 'expense')->sum('amount');

        return response()->json(['balance' => $opening + $total_income - $total_expense]);
    }
}
