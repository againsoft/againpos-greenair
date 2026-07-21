<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CashBook extends Model
{
    protected $table = 'as_cash_book';

    const TYPE_INCOME = 'income';
    const TYPE_EXPENSE = 'expense';

    const REF_STAFF = 'staff';
    const REF_PAYROLL = 'payroll';
    const REF_INVESTOR = 'investor';
    const REF_COMPANY_LOAN = 'company_loan';
    const REF_SERVICE = 'service';
    const REF_MANUAL = 'manual';

    const CATEGORY_STAFF_ADVANCE = 'staff_advance';
    const CATEGORY_STAFF_RETURN = 'staff_return';
    const CATEGORY_PETTY_EXPENSE = 'petty_expense';
    const CATEGORY_SERVICE_INCOME = 'service_income';
    const CATEGORY_SALARY_PAYMENT = 'salary_payment';
    const CATEGORY_INVESTOR_INVEST = 'investor_invest';
    const CATEGORY_INVESTOR_WITHDRAW = 'investor_withdraw';
    const CATEGORY_COMPANY_LOAN_RECEIVE = 'company_loan_receive';
    const CATEGORY_COMPANY_LOAN_REPAY = 'company_loan_repay';
    const CATEGORY_OTHER = 'other';

    protected $guarded = ['id'];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function account()
    {
        return $this->belongsTo(\App\Account::class, 'account_id');
    }

    public function accountTransaction()
    {
        return $this->belongsTo(\App\AccountTransaction::class, 'account_transaction_id');
    }

    /**
     * Create a cash book entry (call from other modules or manual).
     * Only creates if cash_book module is enabled for the business.
     */
    public static function createEntry($business_id, $transaction_date, $transaction_type, $category, $amount, $note = null, $reference_type = null, $reference_id = null, $created_by = null)
    {
        $enabled = session('business.enabled_modules', []);
        if (! is_array($enabled) || ! in_array('cash_book', $enabled)) {
            return null;
        }

        return self::create([
            'business_id' => $business_id,
            'transaction_date' => $transaction_date,
            'transaction_type' => $transaction_type,
            'category' => $category,
            'reference_type' => $reference_type,
            'reference_id' => $reference_id,
            'amount' => $amount,
            'note' => $note,
            'created_by' => $created_by,
        ]);
    }

    /**
     * Rows that can be edited/deleted from the Cash Book UI (manual or legacy empty ref).
     */
    public static function isDirectlyManageable($reference_type): bool
    {
        return $reference_type === null
            || $reference_type === ''
            || $reference_type === self::REF_MANUAL;
    }

    /**
     * Legacy category keys (system-generated cash book lines) with labels — used for display & filters.
     */
    public static function legacyCategoriesForDropdown(): array
    {
        return [
            self::CATEGORY_STAFF_ADVANCE => __('cashbook.staff_advance'),
            self::CATEGORY_STAFF_RETURN => __('cashbook.staff_return'),
            self::CATEGORY_PETTY_EXPENSE => __('cashbook.petty_expense'),
            self::CATEGORY_SERVICE_INCOME => __('cashbook.service_income'),
            self::CATEGORY_SALARY_PAYMENT => __('cashbook.salary_payment'),
            self::CATEGORY_INVESTOR_INVEST => __('cashbook.investor_invest'),
            self::CATEGORY_INVESTOR_WITHDRAW => __('cashbook.investor_withdraw'),
            self::CATEGORY_COMPANY_LOAN_RECEIVE => __('cashbook.company_loan_receive'),
            self::CATEGORY_COMPANY_LOAN_REPAY => __('cashbook.company_loan_repay'),
            self::CATEGORY_OTHER => __('cashbook.other'),
        ];
    }

    /** @deprecated Use legacyCategoriesForDropdown(); kept name for older references */
    public static function categoriesForDropdown(): array
    {
        return self::legacyCategoriesForDropdown();
    }

    public static function legacyIncomeCategoryKeys(): array
    {
        return [
            self::CATEGORY_STAFF_RETURN,
            self::CATEGORY_SERVICE_INCOME,
            self::CATEGORY_INVESTOR_INVEST,
            self::CATEGORY_COMPANY_LOAN_RECEIVE,
            self::CATEGORY_OTHER,
        ];
    }

    public static function legacyExpenseCategoryKeys(): array
    {
        return [
            self::CATEGORY_STAFF_ADVANCE,
            self::CATEGORY_PETTY_EXPENSE,
            self::CATEGORY_SALARY_PAYMENT,
            self::CATEGORY_INVESTOR_WITHDRAW,
            self::CATEGORY_COMPANY_LOAN_REPAY,
            self::CATEGORY_OTHER,
        ];
    }

    /**
     * Display label for a stored category value (legacy key or cb_{id}).
     */
    public static function labelForCategory(?int $business_id, ?string $category): string
    {
        if ($category === null || $category === '') {
            return '-';
        }
        $id = CashBookCategory::keyToId($category);
        if ($id !== null && $business_id !== null) {
            $row = CashBookCategory::where('business_id', $business_id)->where('id', $id)->first();
            if ($row) {
                return $row->name;
            }
        }

        $legacy = self::legacyCategoriesForDropdown();

        return $legacy[$category] ?? $category;
    }

    /**
     * All option value => label for filters (legacy + custom categories for business).
     */
    public static function allFilterCategoryOptions(int $business_id): array
    {
        $out = self::legacyCategoriesForDropdown();
        foreach (CashBookCategory::where('business_id', $business_id)->orderBy('name')->get() as $c) {
            $out[$c->storageKey()] = $c->name;
        }

        return $out;
    }

    /**
     * Whether category is allowed when saving a line (new cb_* or legacy key matching type).
     */
    public static function isValidCategoryForTransaction(int $business_id, string $transaction_type, string $category): bool
    {
        $id = CashBookCategory::keyToId($category);
        if ($id !== null) {
            return CashBookCategory::where('business_id', $business_id)
                ->where('id', $id)
                ->where('transaction_type', $transaction_type)
                ->exists();
        }

        $allowed = $transaction_type === 'income'
            ? self::legacyIncomeCategoryKeys()
            : self::legacyExpenseCategoryKeys();

        return in_array($category, $allowed, true);
    }
}
