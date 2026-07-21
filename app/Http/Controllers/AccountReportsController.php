<?php

namespace App\Http\Controllers;

use App\Account;
use App\AccountTransaction;
use App\BusinessLocation;
use App\Contact;
use App\CompanyLoan;
use App\Investor;
use App\TransactionPayment;
use App\Http\Controllers\AccountController;
use App\Utils\ContactUtil;
use App\Utils\TransactionUtil;
use App\Utils\Util;
use DB;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AccountReportsController extends Controller
{
    protected $transactionUtil;

    protected $contactUtil;

    protected $util;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(TransactionUtil $transactionUtil, ContactUtil $contactUtil, Util $util)
    {
        $this->transactionUtil = $transactionUtil;
        $this->contactUtil = $contactUtil;
        $this->util = $util;
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function balanceSheet()
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');
        if (request()->ajax()) {
            $end_date = ! empty(request()->input('end_date')) ? $this->transactionUtil->uf_date(request()->input('end_date')) : \Carbon::now()->format('Y-m-d');
            $location_id = ! empty(request()->input('location_id')) ? request()->input('location_id') : null;

            $purchase_details = $this->transactionUtil->getPurchaseTotals(
                $business_id,
                null,
                $end_date,
                $location_id
            );
            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                null,
                $end_date,
                $location_id
            );

            $transaction_types = ['sell_return'];

            $sell_return_details = $this->transactionUtil->getTransactionTotals(
                $business_id,
                $transaction_types,
                null,
                $end_date,
                $location_id
            );

            $account_details = $this->getAccountBalance($business_id, $end_date, 'others', $location_id);
            // $capital_account_details = $this->getAccountBalance($business_id, $end_date, 'capital');

            //Get Closing stock
            $permitted_locations = auth()->user()->permitted_locations();
            
            $closing_stock = $this->transactionUtil->getOpeningClosingStock(
                $business_id,
                $end_date,
                $location_id,
                $permitted_locations
            );

            $output = [
                'supplier_due' => $purchase_details['purchase_due'],
                'customer_due' => $sell_details['invoice_due'] - $sell_return_details['total_sell_return_inc_tax'],
                'account_balances' => $account_details,
                'closing_stock' => $closing_stock,
                'capital_account_details' => null,
            ];

            return $output;
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('account_reports.balance_sheet')->with(compact('business_locations'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function trialBalance()
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');

        if (request()->ajax()) {
            $end_date = ! empty(request()->input('end_date')) ? $this->transactionUtil->uf_date(request()->input('end_date')) : \Carbon::now()->format('Y-m-d');
            $location_id = ! empty(request()->input('location_id')) ? request()->input('location_id') : null;

            $purchase_details = $this->transactionUtil->getPurchaseTotals(
                $business_id,
                null,
                $end_date,
                $location_id
            );
            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                null,
                $end_date,
                $location_id
            );

            $account_details = $this->getAccountBalance($business_id, $end_date, 'others', $location_id);

            // $capital_account_details = $this->getAccountBalance($business_id, $end_date, 'capital');

            $output = [
                'supplier_due' => $purchase_details['purchase_due'],
                'customer_due' => $sell_details['invoice_due'],
                'account_balances' => $account_details,
                'capital_account_details' => null,
            ];

            return $output;
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('account_reports.trial_balance')->with(compact('business_locations'));
    }

    /**
     * Retrives account balances.
     *
     * @return Obj
     */
    private function getAccountBalance($business_id, $end_date, $account_type = 'others', $location_id = null)
    {
        $query = Account::leftjoin(
            'account_transactions as AT',
            'AT.account_id',
            '=',
            'accounts.id'
        )
                                // ->NotClosed()
                                ->whereNull('AT.deleted_at')
                                ->where('business_id', $business_id)
                                ->whereDate('AT.operation_date', '<=', $end_date);

        // if ($account_type == 'others') {
        //    $query->NotCapital();
        // } elseif ($account_type == 'capital') {
        //     $query->where('account_type', 'capital');
        // }

        $permitted_locations = auth()->user()->permitted_locations();
        $account_ids = [];
        if ($permitted_locations != 'all') {
            $locations = BusinessLocation::where('business_id', $business_id)
                            ->whereIn('id', $permitted_locations)
                            ->get();

            foreach ($locations as $location) {
                if (! empty($location->default_payment_accounts)) {
                    $default_payment_accounts = json_decode($location->default_payment_accounts, true);
                    foreach ($default_payment_accounts as $key => $account) {
                        if (! empty($account['is_enabled']) && ! empty($account['account'])) {
                            $account_ids[] = $account['account'];
                        }
                    }
                }
            }

            $account_ids = array_unique($account_ids);
        }

        if ($permitted_locations != 'all') {
            $query->whereIn('accounts.id', $account_ids);
        }

        if (! empty($location_id)) {
            $location = BusinessLocation::find($location_id);
            if (! empty($location->default_payment_accounts)) {
                $default_payment_accounts = json_decode($location->default_payment_accounts, true);
                $account_ids = [];
                foreach ($default_payment_accounts as $key => $account) {
                    if (! empty($account['is_enabled']) && ! empty($account['account'])) {
                        $account_ids[] = $account['account'];
                    }
                }

                $query->whereIn('accounts.id', $account_ids);
            }
        }

        $account_details = $query->select(['name',
            DB::raw("SUM( IF(AT.type='credit', amount, -1*amount) ) as balance"), ])
                                ->groupBy('accounts.id')
                                ->get()
                                ->pluck('balance', 'name');

        return $account_details;
    }

    /**
     * Displays payment account report.
     *
     * @return Response
     */
    public function paymentAccountReport()
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');

        if (request()->ajax()) {
            $query = TransactionPayment::leftjoin(
                'transactions as T',
                'transaction_payments.transaction_id',
                '=',
                'T.id'
            )
                                    ->leftjoin('accounts as A', 'transaction_payments.account_id', '=', 'A.id')
                                    ->where('transaction_payments.business_id', $business_id)
                                    ->whereNull('transaction_payments.parent_id')
                                    ->where('transaction_payments.method', '!=', 'advance')
                                    ->leftjoin('contacts as c', 'transaction_payments.payment_for', '=', 'c.id')
                                    ->select([
                                        'paid_on',
                                        'payment_ref_no',
                                        'T.ref_no',
                                        'T.invoice_no',
                                        'T.type',
                                        'T.id as transaction_id',
                                        'A.name as account_name',
                                        'A.account_number',
                                        'transaction_payments.id as payment_id',
                                        'transaction_payments.account_id',
                                        'c.name as contact_name',
                                        'c.type as contact_type',
                                        'transaction_payments.is_advance',
                                        'transaction_payments.amount',
                                    ]);

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->where(function ($q) use ($permitted_locations) {
                    $q->whereIn('T.location_id', $permitted_locations)
                        ->orWhereNull('transaction_payments.transaction_id');
                });
            }

            $start_date = ! empty(request()->input('start_date')) ? request()->input('start_date') : '';
            $end_date = ! empty(request()->input('end_date')) ? request()->input('end_date') : '';

            if (! empty($start_date) && ! empty($end_date)) {
                $query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
            }

            $account_id = ! empty(request()->input('account_id')) ? request()->input('account_id') : '';

            if ($account_id == 'none') {
                $query->whereNull('account_id');
            } elseif (! empty($account_id)) {
                $query->where('account_id', $account_id);
            }

            return DataTables::of($query)
                    ->editColumn('paid_on', function ($row) {
                        return $this->transactionUtil->format_date($row->paid_on, true);
                    })
                    ->editColumn('amount', function ($row) {
                        return $this->transactionUtil->num_f($row->amount, true);
                    })
                    ->addColumn('details', function ($row) {
                        $details = '';

                        if ($row->contact_type == 'supplier') {
                            $details = '<b>'.__('role.supplier').':</b> '.$row->contact_name;
                        } else {
                            $details = '<b>'.__('role.customer').':</b> '.$row->contact_name;
                        }

                        return $details;
                    })
                    ->addColumn('action', function ($row) {
                        $action = '<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info
                        tw-dw-btn-xs btn-modal"
                        data-container=".view_modal" 
                        data-href="'.action([\App\Http\Controllers\AccountReportsController::class, 'getLinkAccount'], [$row->payment_id]).'">'.__('account.link_account').'</button>';

                        return $action;
                    })
                    ->addColumn('account', function ($row) {
                        $account = '';
                        if (! empty($row->account_id)) {
                            $account = $row->account_name.' - '.$row->account_number;
                        }

                        return $account;
                    })
                    ->addColumn('transaction_number', function ($row) {
                        $html = $row->ref_no;
                        if ($row->type == 'sell') {
                            $html = '<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info btn-modal"
                                    data-href="'.action([\App\Http\Controllers\SellController::class, 'show'], [$row->transaction_id]).'" data-container=".view_modal">'.$row->invoice_no.'</button>';
                        } elseif ($row->type == 'purchase') {
                            $html = '<button type="button" class="tw-dw-btn tw-dw-btn-xs tw-dw-btn-outline  tw-dw-btn-info btn-modal"
                                    data-href="'.action([\App\Http\Controllers\PurchaseController::class, 'show'], [$row->transaction_id]).'" data-container=".view_modal">'.$row->ref_no.'</button>';
                        }

                        return $html;
                    })
                    ->editColumn('type', function ($row) {
                        $type = $row->type;
                        if ($row->type == 'sell') {
                            $type = __('sale.sale');
                        } elseif ($row->type == 'purchase') {
                            $type = __('lang_v1.purchase');
                        } elseif ($row->type == 'expense') {
                            $type = __('lang_v1.expense');
                        } elseif ($row->is_advance == 1) {
                            $type = __('lang_v1.advance');
                        }

                        return $type;
                    })
                    ->filterColumn('account', function ($query, $keyword) {
                        $query->where('A.name', 'like', ["%{$keyword}%"])
                            ->orWhere('account_number', 'like', ["%{$keyword}%"]);
                    })
                    ->filterColumn('transaction_number', function ($query, $keyword) {
                        $query->where('T.invoice_no', 'like', ["%{$keyword}%"])
                            ->orWhere('T.ref_no', 'like', ["%{$keyword}%"]);
                    })
                    ->rawColumns(['action', 'transaction_number', 'details'])
                    ->make(true);
        }

        $accounts = Account::forDropdown($business_id, false);
        $accounts = ['' => __('messages.all'), 'none' => __('lang_v1.none')] + $accounts;

        return view('account_reports.payment_account_report')
                ->with(compact('accounts'));
    }

    /**
     * Payment accounts: combined account-book style lines for all payment accounts (or one),
     * with balances, unlinked payment count, and link to Payment Account Report.
     */
    public function paymentAccountsBook(Request $request)
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }
        $enabled_modules = ! empty(session('business.enabled_modules')) ? session('business.enabled_modules') : [];
        if (! is_array($enabled_modules) || ! in_array('account', $enabled_modules, true)) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $payment_account_ids = $this->paymentAccountIdsForBusiness($business_id);

        if ($request->ajax()) {
            if (empty($payment_account_ids)) {
                $unlinked_count = $this->countUnlinkedTransactionPayments($business_id, null, null);

                return DataTables::of(AccountTransaction::query()->whereRaw('0 = 1'))
                    ->with([
                        'unlinked_payments_count' => $unlinked_count,
                        'total_balance_selected_scope' => 0.0,
                        'total_balance_all_payment_accounts' => 0.0,
                    ])
                    ->make(true);
            }

            $filter_account_id = $request->input('filter_account_id');
            $active_ids = $payment_account_ids;
            if (! empty($filter_account_id) && in_array((int) $filter_account_id, $payment_account_ids, true)) {
                $active_ids = [(int) $filter_account_id];
            }

            $start_date = $request->input('start_date');
            $end_date = $request->input('end_date');
            $type_filter = $request->input('type');

            $bal_before_by_account = [];
            if (! empty($start_date)) {
                foreach ($active_ids as $aid) {
                    $before_bal_query = AccountTransaction::join(
                        'accounts as A',
                        'account_transactions.account_id',
                        '=',
                        'A.id'
                    )
                        ->where('A.business_id', $business_id)
                        ->where('A.id', $aid)
                        ->select([
                            DB::raw('SUM(IF(account_transactions.type="credit", account_transactions.amount, -1 * account_transactions.amount)) as prev_bal'),
                        ])
                        ->where('account_transactions.operation_date', '<', $start_date)
                        ->whereNull('account_transactions.deleted_at');
                    if (! empty($type_filter)) {
                        $before_bal_query->where('account_transactions.type', $type_filter);
                    }
                    $bal_before_by_account[$aid] = (float) (optional($before_bal_query->first())->prev_bal ?? 0);
                }
            } else {
                foreach ($active_ids as $aid) {
                    $bal_before_by_account[$aid] = 0.0;
                }
            }

            $accounts = AccountTransaction::join(
                'accounts as A',
                'account_transactions.account_id',
                '=',
                'A.id'
            )
                ->leftJoin('transaction_payments AS tp', 'account_transactions.transaction_payment_id', '=', 'tp.id')
                ->leftJoin('contacts AS c', 'tp.payment_for', '=', 'c.id')
                ->leftJoin('users AS u', 'account_transactions.created_by', '=', 'u.id')
                ->leftJoin(
                    'transaction_payments as child_payments',
                    'tp.id',
                    '=',
                    'child_payments.parent_id'
                )
                ->leftJoin(
                    'transactions as child_sells',
                    'child_sells.id',
                    '=',
                    'child_payments.transaction_id'
                )
                ->with(['transaction', 'transaction.contact', 'transfer_transaction', 'transaction.transaction_for'])
                ->where('A.business_id', $business_id)
                ->whereIn('A.id', $active_ids)
                ->with(['transaction', 'transaction.contact', 'transfer_transaction', 'media', 'transfer_transaction.media'])
                ->select([
                    'A.name as payment_account_name',
                    'account_transactions.type',
                    'account_transactions.amount',
                    'operation_date',
                    'account_transactions.sub_type',
                    'transfer_transaction_id',
                    'A.id as account_id',
                    'account_transactions.transaction_id',
                    'account_transactions.id',
                    'account_transactions.note',
                    'tp.is_advance',
                    'tp.is_return',
                    'tp.payment_ref_no',
                    'tp.method',
                    'tp.transaction_no',
                    'tp.card_transaction_number',
                    'tp.card_number',
                    'tp.card_type',
                    'tp.card_holder_name',
                    'tp.card_month',
                    'tp.card_year',
                    'tp.card_security',
                    'tp.cheque_number',
                    'tp.bank_account_number',
                    DB::raw("CONCAT(COALESCE(u.surname, ''),' ',COALESCE(u.first_name, ''),' ',COALESCE(u.last_name,'')) as added_by"),
                    'c.name as payment_for_contact',
                    'c.type as payment_for_type',
                    'c.supplier_business_name as payment_for_business_name',
                    DB::raw('SUM(child_payments.amount) total_recovered'),
                    DB::raw('GROUP_CONCAT(child_sells.invoice_no) as child_sells'),
                    DB::raw('(SELECT cb2.id FROM as_cash_book AS cb2 WHERE cb2.account_transaction_id = account_transactions.id AND cb2.business_id = A.business_id LIMIT 1) AS cash_book_row_id'),
                    DB::raw('(SELECT cb3.reference_type FROM as_cash_book AS cb3 WHERE cb3.account_transaction_id = account_transactions.id AND cb3.business_id = A.business_id LIMIT 1) AS cash_book_reference_type'),
                ])
                ->groupBy('account_transactions.id')
                ->orderBy('A.name')
                ->orderBy('account_transactions.operation_date', 'asc')
                ->orderBy('account_transactions.id', 'asc');

            if (! empty($type_filter)) {
                $accounts->where('account_transactions.type', $type_filter);
            }

            if (! empty($start_date) && ! empty($end_date)) {
                $accounts->whereDate('operation_date', '>=', $start_date)
                    ->whereDate('operation_date', '<=', $end_date);
            }

            $payment_types = $this->util->payment_types(null, true, $business_id);
            $account_controller = app(AccountController::class);

            $unlinked_count = $this->countUnlinkedTransactionPayments($business_id, null, null);
            $balance_scope_ids = ! empty($filter_account_id) && in_array((int) $filter_account_id, $payment_account_ids, true)
                ? [(int) $filter_account_id]
                : $payment_account_ids;
            $balance_as_of = ! empty($end_date) ? $end_date : null;
            $total_balance_scope = $this->sumPaymentAccountsBalance($balance_scope_ids, $balance_as_of);
            $total_balance_all_payment_accounts = $this->sumPaymentAccountsBalance($payment_account_ids, $balance_as_of);

            return DataTables::of($accounts)
                ->with([
                    'unlinked_payments_count' => $unlinked_count,
                    'total_balance_selected_scope' => $total_balance_scope,
                    'total_balance_all_payment_accounts' => $total_balance_all_payment_accounts,
                ])
                ->editColumn('method', function ($row) use ($payment_types) {
                    if (! empty($row->method) && isset($payment_types[$row->method])) {
                        return $payment_types[$row->method];
                    }

                    return '';
                })
                ->addColumn('payment_details', function ($row) {
                    $arr = [];
                    if (! empty($row->transaction_no)) {
                        $arr[] = '<b>'.__('lang_v1.transaction_no').'</b>: '.$row->transaction_no;
                    }

                    if ($row->method == 'card' && ! empty($row->card_transaction_number)) {
                        $arr[] = '<b>'.__('lang_v1.card_transaction_no').'</b>: '.$row->card_transaction_number;
                    }

                    if ($row->method == 'card' && ! empty($row->card_number)) {
                        $arr[] = '<b>'.__('lang_v1.card_no').'</b>: '.$row->card_number;
                    }
                    if ($row->method == 'card' && ! empty($row->card_type)) {
                        $arr[] = '<b>'.__('lang_v1.card_type').'</b>: '.$row->card_type;
                    }
                    if ($row->method == 'card' && ! empty($row->card_holder_name)) {
                        $arr[] = '<b>'.__('lang_v1.card_holder_name').'</b>: '.$row->card_holder_name;
                    }
                    if ($row->method == 'card' && ! empty($row->card_month)) {
                        $arr[] = '<b>'.__('lang_v1.month').'</b>: '.$row->card_month;
                    }
                    if ($row->method == 'card' && ! empty($row->card_year)) {
                        $arr[] = '<b>'.__('lang_v1.year').'</b>: '.$row->card_year;
                    }
                    if ($row->method == 'card' && ! empty($row->card_security)) {
                        $arr[] = '<b>'.__('lang_v1.security_code').'</b>: '.$row->card_security;
                    }
                    if (! empty($row->cheque_number)) {
                        $arr[] = '<b>'.__('lang_v1.cheque_no').'</b>: '.$row->cheque_number;
                    }
                    if (! empty($row->bank_account_number)) {
                        $arr[] = '<b>'.__('lang_v1.card_no').'</b>: '.$row->bank_account_number;
                    }

                    return implode(', ', $arr);
                })
                ->addColumn('debit', function ($row) {
                    if ($row->type == 'debit') {
                        return '<span class="debit" data-orig-value="'.$row->amount.'">'.$this->util->num_f($row->amount, true).'</span>';
                    }

                    return '';
                })
                ->addColumn('credit', function ($row) {
                    if ($row->type == 'credit') {
                        return '<span class="credit"  data-orig-value="'.$row->amount.'">'.$this->util->num_f($row->amount, true).'</span>';
                    }

                    return '';
                })
                ->addColumn('balance', function ($row) use ($bal_before_by_account, $start_date, $type_filter) {
                    $opening = $bal_before_by_account[$row->account_id] ?? 0;
                    $running = AccountTransaction::where('account_id', $row->account_id)
                        ->whereNull('deleted_at');

                    if (! empty($type_filter)) {
                        $running->where('type', $type_filter);
                    }
                    if (! empty($start_date)) {
                        $running->where('operation_date', '>=', $start_date);
                    }

                    $running->where(function ($w) use ($row) {
                        $w->where('operation_date', '<', $row->operation_date)
                            ->orWhere(function ($w2) use ($row) {
                                $w2->where('operation_date', '=', $row->operation_date)
                                    ->where('id', '<=', $row->id);
                            });
                    });

                    $current_bal = (float) ($running->select(DB::raw("SUM(IF(type='credit', amount, -1 * amount)) as balance"))->first()->balance ?? 0);
                    $bal = (float) $opening + $current_bal;

                    return '<span class="balance" data-orig-value="'.$bal.'">'.$this->util->num_f($bal, true).'</span>';
                })
                ->editColumn('operation_date', function ($row) {
                    return $this->util->format_date($row->operation_date, true);
                })
                ->editColumn('sub_type', function ($row) use ($account_controller) {
                    return $account_controller->__getPaymentDetails($row);
                })
                ->filterColumn('added_by', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(u.surname, ''), ' ', COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->removeColumn('id')
                ->rawColumns(['credit', 'debit', 'balance', 'sub_type', 'payment_details'])
                ->make(true);
        }

        $payment_accounts = ['' => __('messages.all')] + Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        $payment_account_report_unlinked_url = action([\App\Http\Controllers\AccountReportsController::class, 'paymentAccountReport']).'?account_id=none';

        return view('account_reports.payment_accounts_book', compact(
            'payment_accounts',
            'payment_account_report_unlinked_url',
            'payment_account_ids'
        ));
    }

    /**
     * Active payment account ids for the business (not closed).
     *
     * @return array<int>
     */
    protected function paymentAccountIdsForBusiness(int $business_id): array
    {
        return Account::where('business_id', $business_id)
            ->where('is_closed', 0)
            ->orderBy('name')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Transaction payments (non-advance) with no account_id, optional paid_on range.
     * When start/end are null, all paid_on dates are included.
     * Location: payments with no transaction_id are still counted (otherwise whereIn(T.location_id) drops them).
     */
    protected function countUnlinkedTransactionPayments(int $business_id, ?string $start_date, ?string $end_date): int
    {
        $query = TransactionPayment::leftJoin(
            'transactions as T',
            'transaction_payments.transaction_id',
            '=',
            'T.id'
        )
            ->where('transaction_payments.business_id', $business_id)
            ->whereNull('transaction_payments.parent_id')
            ->where('transaction_payments.method', '!=', 'advance')
            ->whereNull('transaction_payments.account_id');

        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $query->where(function ($q) use ($permitted_locations) {
                $q->whereIn('T.location_id', $permitted_locations)
                    ->orWhereNull('transaction_payments.transaction_id');
            });
        }

        if (! empty($start_date) && ! empty($end_date)) {
            $query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
        }

        return (int) $query->count();
    }

    /**
     * Net balance for account(s): SUM(credit amounts) - SUM(debit amounts), optional as-of end date.
     *
     * @param  array<int>  $account_ids
     */
    protected function sumPaymentAccountsBalance(array $account_ids, ?string $operation_date_to): float
    {
        if (empty($account_ids)) {
            return 0.0;
        }

        $q = AccountTransaction::whereIn('account_id', $account_ids)
            ->whereNull('deleted_at');
        if (! empty($operation_date_to)) {
            $q->whereDate('operation_date', '<=', $operation_date_to);
        }

        return (float) ($q->select(DB::raw("SUM(IF(type='credit', amount, -1 * amount)) as b"))->value('b') ?? 0);
    }

    /**
     * Financial Position report (balance sheet style).
     * Assets on right, Liabilities on left.
     *
     * @return \Illuminate\Http\Response
     */
    public function financialPosition(Request $request)
    {
        if (! auth()->user()->can('financial_position.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');
        $permitted_locations = auth()->user()->permitted_locations();

        if ($request->ajax()) {
            try {
                $end_date = ! empty($request->input('end_date'))
                    ? $this->transactionUtil->uf_date($request->input('end_date'))
                    : \Carbon::now()->format('Y-m-d');
                $location_id = ! empty($request->input('location_id')) ? $request->input('location_id') : null;

                // --- ASSETS ---
                // Physical cash book is not shown on Financial Position; only payment-account (bank) balances.

            // Company / Staff Advances: sum of each staff's ledger current balance (debit types − credit types), as of end_date
            $staff_balance_rows = DB::table('as_staff as s')
                ->where('s.business_id', $business_id)
                ->leftJoin('as_staff_transactions as st', function ($join) use ($business_id, $end_date) {
                    $join->on('st.staff_id', '=', 's.id')
                        ->where('st.business_id', $business_id)
                        ->whereDate('st.created_at', '<=', $end_date);
                })
                ->leftJoin('as_staff_transaction_types as stt', 'stt.id', '=', 'st.staff_transaction_type_id')
                ->select('s.id', 's.name')
                ->selectRaw("COALESCE(SUM(CASE WHEN stt.effect = 'debit' THEN st.amount ELSE 0 END), 0) - COALESCE(SUM(CASE WHEN stt.effect = 'credit' THEN st.amount ELSE 0 END), 0) as balance")
                ->groupBy('s.id', 's.name')
                ->get();

            $staff_advance = (float) $staff_balance_rows->sum(function ($r) {
                return (float) ($r->balance ?? 0);
            });

            // Stock: closing stock value
            $closing_stock = $this->transactionUtil->getOpeningClosingStock(
                $business_id,
                $end_date,
                $location_id,
                false,
                false,
                [],
                $permitted_locations
            );
            $stock = $closing_stock !== null ? (float) $closing_stock : 0;

            // Company Assets: ledger balance per asset (asset_transactions) as of end_date
            $other_assets_rows = DB::table('asset_management as am')
                ->where('am.business_id', $business_id)
                ->leftJoin('asset_transactions as at', function ($join) use ($business_id, $end_date) {
                    $join->on('at.asset_id', '=', 'am.id')
                        ->where('at.business_id', $business_id)
                        ->whereDate('at.created_at', '<=', $end_date);
                })
                ->select('am.asset_title')
                ->selectRaw('COALESCE(SUM(at.amount), 0) as value')
                ->groupBy('am.id', 'am.asset_title')
                ->get();

            $company_assets = (float) $other_assets_rows->sum(fn ($row) => (float) ($row->value ?? 0));

            // Other Liabilities: ledger balance per liability (liability_transactions) as of end_date
            $other_liabilities_rows = DB::table('liability_management as lm')
                ->where('lm.business_id', $business_id)
                ->leftJoin('liability_transactions as lt', function ($join) use ($business_id, $end_date) {
                    $join->on('lt.liability_id', '=', 'lm.id')
                        ->where('lt.business_id', $business_id)
                        ->whereDate('lt.created_at', '<=', $end_date);
                })
                ->select('lm.liability_title')
                ->selectRaw('COALESCE(SUM(lt.amount), 0) as value')
                ->groupBy('lm.id', 'lm.liability_title')
                ->get();

            $other_liabilities = (float) $other_liabilities_rows->sum(fn ($row) => (float) ($row->value ?? 0));

            // --- LIABILITIES ---

            // Investor Capital: invest - withdraw, group by investor
            $investor_balances = Investor::where('as_investors.business_id', $business_id)
                ->leftJoin('as_investor_transactions as it', function ($q) use ($end_date) {
                    $q->on('it.investor_id', '=', 'as_investors.id')
                        ->whereDate('it.created_at', '<=', $end_date);
                })
                ->select('as_investors.id', 'as_investors.name')
                ->selectRaw("SUM(CASE WHEN it.transaction_type = 'invest' THEN it.amount ELSE 0 END) - SUM(CASE WHEN it.transaction_type = 'withdraw' THEN it.amount ELSE 0 END) as balance")
                ->groupBy('as_investors.id', 'as_investors.name')
                ->get()
                ->mapWithKeys(function ($row) {
                    $bal = $row->balance ? (float) $row->balance : 0;
                    return [$row->name => $bal];
                })
                ->filter(function ($bal) {
                    return $bal != 0;
                })
                ->all();
            $investor_capital_total = array_sum($investor_balances);

            // Company Loans: loan - repay (group by company loan)
            $company_loan_balances = CompanyLoan::where('as_company_loans.business_id', $business_id)
                ->leftJoin('as_company_loan_transactions as clt', function ($q) use ($end_date) {
                    $q->on('clt.company_loan_id', '=', 'as_company_loans.id')
                        ->whereDate('clt.created_at', '<=', $end_date);
                })
                ->select('as_company_loans.id', 'as_company_loans.name')
                ->selectRaw("SUM(CASE WHEN clt.transaction_type = 'loan' THEN clt.amount ELSE 0 END) - SUM(CASE WHEN clt.transaction_type = 'repay' THEN clt.amount ELSE 0 END) as balance")
                ->groupBy('as_company_loans.id', 'as_company_loans.name')
                ->get();

            $company_loan_breakdown = $company_loan_balances
                ->filter(fn ($r) => (float) ($r->balance ?? 0) > 0)
                ->map(fn ($r) => ['name' => $r->name ?? '-', 'balance' => round((float) $r->balance, 2)])
                ->values()
                ->all();

            $company_loans_total = $company_loan_balances->sum(function ($r) {
                $bal = (float) ($r->balance ?? 0);
                return $bal > 0 ? $bal : 0;
            });

            // --- Balance sheet heads ---

            // Cash at Bank: account balances
            $account_details = $this->getAccountBalance($business_id, $end_date, 'others', $location_id);
            $cash_at_bank = $account_details ? (float) $account_details->sum() : 0;
            $cash_at_bank_breakdown = $account_details
                ? $account_details->map(fn ($bal, $name) => ['name' => $name, 'balance' => (float) $bal])->values()->all()
                : [];

            // Other Assets: asset_management ledger balances
            $other_assets_breakdown = $other_assets_rows
                ->map(fn ($a) => ['name' => $a->asset_title ?? '-', 'value' => round((float) ($a->value ?? 0), 2)])
                ->values()
                ->all();

            // Other Liabilities breakdown
            $other_liabilities_breakdown = $other_liabilities_rows
                ->map(fn ($l) => ['name' => $l->liability_title ?? '-', 'value' => round((float) ($l->value ?? 0), 2)])
                ->values()
                ->all();

            // Loans breakdown is now company loan breakdown
            $loans_breakdown = $company_loan_breakdown;

            // Staff advance breakdown: one row per staff — current balance (same basis as heading total)
            $staff_advance_breakdown = $staff_balance_rows
                ->filter(fn ($r) => abs((float) ($r->balance ?? 0)) > 0.00001)
                ->map(fn ($r) => [
                    'name' => $r->name ?? '-',
                    'balance' => round((float) $r->balance, 2),
                ])
                ->values()
                ->all();

            $cash_at_bank_and_hand = $cash_at_bank;

            $creditors_breakdown = $this->getCreditorsBreakdown($business_id, $end_date, $location_id, $permitted_locations);
            $debtors_breakdown = $this->getDebtorsBreakdown($business_id, $end_date, $location_id, $permitted_locations);

            // Totals must match breakdown rows (opening balance, returns, payments per contact)
            $creditors = collect($creditors_breakdown)->sum(fn ($row) => (float) ($row['due'] ?? 0));
            $debtors = collect($debtors_breakdown)->sum(fn ($row) => (float) ($row['due'] ?? 0));

            // Total Assets = sum of all asset heads
            $total_assets = $stock + $debtors + $staff_advance + $cash_at_bank_and_hand + $company_assets;

            // Gross Profit = balancing figure so Total Liability = Total Assets
            $gross_profit = $total_assets - ($investor_capital_total + $company_loans_total + $creditors + $other_liabilities);
            $total_liabilities = $investor_capital_total + $company_loans_total + $creditors + $other_liabilities + $gross_profit;

            // Capital breakdown as list for view (name => amount)
            $capital_breakdown = collect($investor_balances)->map(fn ($amt, $name) => ['name' => $name, 'amount' => $amt])->values()->all();

            return [
                // Liability side
                'capital' => $investor_capital_total,
                'capital_breakdown' => $capital_breakdown,
                'loans' => $company_loans_total,
                'loans_breakdown' => $loans_breakdown,
                'sundry_creditors' => $creditors,
                'sundry_creditors_breakdown' => $creditors_breakdown,
                'other_liabilities' => $other_liabilities,
                'other_liabilities_breakdown' => $other_liabilities_breakdown,
                'gross_profit' => $gross_profit,
                // Asset side
                'closing_stock' => $stock,
                'sundry_debtors' => $debtors,
                'sundry_debtors_breakdown' => $debtors_breakdown,
                'company_staff_advances' => $staff_advance,
                'company_staff_advances_breakdown' => $staff_advance_breakdown,
                'cash_at_bank_and_hand' => $cash_at_bank_and_hand,
                'cash_at_bank_breakdown' => $cash_at_bank_breakdown,
                'other_assets' => $company_assets,
                'other_assets_breakdown' => $other_assets_breakdown,
                // Totals
                'total_liabilities' => $total_liabilities,
                'total_assets' => $total_assets,
                // Legacy keys for any existing references
                'investor_capital' => $investor_balances,
                'investor_capital_total' => $investor_capital_total,
                'creditors' => $creditors,
                'creditors_breakdown' => $creditors_breakdown,
                'debtors' => $debtors,
                'debtors_breakdown' => $debtors_breakdown,
                'staff_advance' => $staff_advance,
                'stock' => $stock,
                'company_assets' => $company_assets,
                'profit_loss' => $gross_profit,
            ];
            } catch (\Throwable $e) {
                \Log::error('Financial Position report error: ' . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
                return response()->json(['success' => false, 'msg' => $e->getMessage()], 500);
            }
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('account_reports.financial_position')->with(compact('business_locations'));
    }

    /**
     * Get creditors (suppliers) with outstanding balance up to end_date, filtered by location.
     * Returns array of [['contact_id' => int, 'name' => display name, 'due' => amount], ...] for non-zero due
     * (positive = we owe supplier; negative = advance / net in our favour — both included in totals).
     *
     * @param  int  $business_id
     * @param  string  $end_date  Y-m-d
     * @param  int|null  $location_id
     * @param  array|string  $permitted_locations
     * @return array
     */
    protected function getCreditorsBreakdown($business_id, $end_date, $location_id, $permitted_locations)
    {
        $query = Contact::query()
            ->where('contacts.business_id', $business_id)
            ->onlySuppliers()
            ->leftJoin('transactions AS t', function ($j) use ($end_date, $location_id, $permitted_locations) {
                $j->on('contacts.id', '=', 't.contact_id')
                    ->whereRaw('DATE(t.transaction_date) <= ?', [$end_date]);
                if ($location_id) {
                    $j->where('t.location_id', $location_id);
                } elseif ($permitted_locations != 'all' && ! empty($permitted_locations)) {
                    $j->whereIn('t.location_id', $permitted_locations);
                }
            })
            ->select([
                'contacts.id',
                'contacts.name',
                'contacts.supplier_business_name',
                DB::raw("SUM(IF(t.type = 'opening_balance', final_total, 0)) as opening_balance"),
                DB::raw("SUM(IF(t.type = 'opening_balance', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as opening_balance_paid"),
                DB::raw("SUM(IF(t.type = 'purchase', final_total, 0)) as total_purchase"),
                DB::raw("SUM(IF(t.type = 'purchase', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_paid"),
                DB::raw("SUM(IF(t.type = 'purchase_return', final_total, 0)) as total_purchase_return"),
                DB::raw("SUM(IF(t.type = 'purchase_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_return_paid"),
                DB::raw("SUM(IF(t.type = 'ledger_discount', final_total, 0)) as total_ledger_discount"),
            ])
            ->groupBy('contacts.id', 'contacts.name', 'contacts.supplier_business_name');

        $rows = $query->get();
        $breakdown = [];
        foreach ($rows as $row) {
            $ob = (float) ($row->opening_balance ?? 0);
            $ob_paid = (float) ($row->opening_balance_paid ?? 0);
            $purchase = (float) ($row->total_purchase ?? 0);
            $purchase_paid = (float) ($row->purchase_paid ?? 0);
            $purchase_return = (float) ($row->total_purchase_return ?? 0);
            $purchase_return_paid = (float) ($row->purchase_return_paid ?? 0);
            $ledger_discount = (float) ($row->total_ledger_discount ?? 0);
            $due = $purchase - $purchase_paid - $purchase_return + $purchase_return_paid + $ob - $ob_paid - $ledger_discount;
            if (abs($due) > 0.00001) {
                $name = ! empty(trim((string) $row->supplier_business_name)) ? $row->supplier_business_name : $row->name;
                $breakdown[] = [
                    'contact_id' => (int) $row->id,
                    'name' => $name,
                    'due' => round($due, 2),
                ];
            }
        }

        return $breakdown;
    }

    /**
     * Get debtors (customers) with outstanding balance up to end_date, filtered by location.
     * Returns array of [['contact_id' => int, 'name' => display name, 'due' => amount], ...] for non-zero due
     * (positive = customer owes us; negative = credit in advance / net — both included in totals).
     *
     * @param  int  $business_id
     * @param  string  $end_date  Y-m-d
     * @param  int|null  $location_id
     * @param  array|string  $permitted_locations
     * @return array
     */
    protected function getDebtorsBreakdown($business_id, $end_date, $location_id, $permitted_locations)
    {
        $query = Contact::query()
            ->where('contacts.business_id', $business_id)
            ->onlyCustomers()
            ->leftJoin('transactions AS t', function ($j) use ($end_date, $location_id, $permitted_locations) {
                $j->on('contacts.id', '=', 't.contact_id')
                    ->whereRaw('DATE(t.transaction_date) <= ?', [$end_date]);
                if ($location_id) {
                    $j->where('t.location_id', $location_id);
                } elseif ($permitted_locations != 'all' && ! empty($permitted_locations)) {
                    $j->whereIn('t.location_id', $permitted_locations);
                }
            })
            ->select([
                'contacts.id',
                'contacts.name',
                DB::raw("SUM(IF(t.type = 'opening_balance', final_total, 0)) as opening_balance"),
                DB::raw("SUM(IF(t.type = 'opening_balance', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as opening_balance_paid"),
                DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', final_total, 0)) as total_invoice"),
                DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as invoice_received"),
                DB::raw("SUM(IF(t.type = 'sell_return', final_total, 0)) as total_sell_return"),
                DB::raw("SUM(IF(t.type = 'sell_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as sell_return_paid"),
                DB::raw("SUM(IF(t.type = 'ledger_discount', final_total, 0)) as total_ledger_discount"),
                DB::raw("SUM(IF(t.type = 'hms_booking', final_total, 0)) as total_hms_booking"),
                DB::raw("SUM(IF(t.type = 'gym_subscription', final_total, 0)) as total_gym_subscription"),
            ])
            ->groupBy('contacts.id', 'contacts.name');

        $rows = $query->get();
        $breakdown = [];
        foreach ($rows as $row) {
            $ob = (float) ($row->opening_balance ?? 0);
            $ob_paid = (float) ($row->opening_balance_paid ?? 0);
            $invoice = (float) ($row->total_invoice ?? 0);
            $invoice_received = (float) ($row->invoice_received ?? 0);
            $sell_return = (float) ($row->total_sell_return ?? 0);
            $sell_return_paid = (float) ($row->sell_return_paid ?? 0);
            $ledger_discount = (float) ($row->total_ledger_discount ?? 0);
            $hms_booking = (float) ($row->total_hms_booking ?? 0);
            $gym_subscription = (float) ($row->total_gym_subscription ?? 0);
            $due = $invoice - $invoice_received - $sell_return + $sell_return_paid + $ob - $ob_paid - $ledger_discount + $hms_booking + $gym_subscription;
            if (abs($due) > 0.00001) {
                $breakdown[] = [
                    'contact_id' => (int) $row->id,
                    'name' => $row->name,
                    'due' => round($due, 2),
                ];
            }
        }

        return $breakdown;
    }

    /**
     * Sundry Creditors & Sundry Debtors (same figures as Financial Position breakdowns).
     */
    public function sundryReport(Request $request)
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = (int) $request->session()->get('user.business_id');
        $permitted_locations = auth()->user()->permitted_locations();

        if ($request->ajax()) {
            try {
                $end_date = ! empty($request->input('end_date'))
                    ? $this->transactionUtil->uf_date($request->input('end_date'))
                    : \Carbon\Carbon::now()->format('Y-m-d');
                $location_id = ! empty($request->input('location_id')) ? $request->input('location_id') : null;

                $creditors = $this->getCreditorsBreakdown($business_id, $end_date, $location_id, $permitted_locations);
                $debtors = $this->getDebtorsBreakdown($business_id, $end_date, $location_id, $permitted_locations);

                return response()->json([
                    'success' => true,
                    'creditors' => $creditors,
                    'debtors' => $debtors,
                    'creditors_total' => round((float) collect($creditors)->sum('due'), 2),
                    'debtors_total' => round((float) collect($debtors)->sum('due'), 2),
                ]);
            } catch (\Throwable $e) {
                \Log::error('Sundry report error: '.$e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);

                return response()->json(['success' => false, 'msg' => __('messages.something_went_wrong')], 500);
            }
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('account_reports.sundry_report')->with(compact('business_locations'));
    }

    /**
     * Shows form to link account with a payment.
     *
     * @return Response
     */
    public function getLinkAccount($id)
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = session()->get('user.business_id');
        if (request()->ajax()) {
            $payment = TransactionPayment::where('business_id', $business_id)->findOrFail($id);
            $accounts = Account::forDropdown($business_id, false);

            return view('account_reports.link_account_modal')
                ->with(compact('accounts', 'payment'));
        }
    }

    /**
     * Links account with a payment.
     *
     * @param  Request  $request
     * @return Response
     */
    public function postLinkAccount(Request $request)
    {
        if (! auth()->user()->can('account.access')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = session()->get('user.business_id');
            if (request()->ajax()) {
                $payment_id = $request->input('transaction_payment_id');
                $account_id = $request->input('account_id');

                $payment = TransactionPayment::with(['transaction'])->where('business_id', $business_id)->findOrFail($payment_id);
                $payment->account_id = $account_id;
                $payment->save();

                $payment_type = ! empty($payment->transaction->type) ? $payment->transaction->type : null;
                if (empty($payment_type)) {
                    $child_payment = TransactionPayment::where('parent_id', $payment->id)->first();
                    $payment_type = ! empty($child_payment->transaction->type) ? $child_payment->transaction->type : null;
                }

                AccountTransaction::updateAccountTransaction($payment, $payment_type);
            }
            $output = ['success' => true,
                'msg' => __('account.account_linked_success'),
            ];
        } catch (\Exception $e) {
            \Log::emergency('File:'.$e->getFile().'Line:'.$e->getLine().'Message:'.$e->getMessage());

            $output = ['success' => false,
                'msg' => __('messages.something_went_wrong'),
            ];
        }

        return $output;
    }
}
