<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CashBookCategory extends Model
{
    protected $table = 'as_cash_book_categories';

    protected $guarded = ['id'];

    /**
     * Stored in as_cash_book.category for user-defined categories.
     */
    public function storageKey(): string
    {
        return 'cb_'.$this->id;
    }

    public static function keyToId(?string $category): ?int
    {
        if ($category === null || ! preg_match('/^cb_(\d+)$/', $category, $m)) {
            return null;
        }

        return (int) $m[1];
    }

    /**
     * Seed default categories when a business has none yet.
     */
    public static function ensureDefaultsForBusiness(int $business_id): void
    {
        if (self::where('business_id', $business_id)->exists()) {
            return;
        }

        $income = [
            __('cashbook.service_income'),
            __('cashbook.staff_return'),
            __('cashbook.investor_invest'),
            __('cashbook.company_loan_receive'),
            __('cashbook.other'),
        ];
        $expense = [
            __('cashbook.petty_expense'),
            __('cashbook.salary_payment'),
            __('cashbook.staff_advance'),
            __('cashbook.investor_withdraw'),
            __('cashbook.company_loan_repay'),
            __('cashbook.other'),
        ];

        foreach ($income as $name) {
            self::create([
                'business_id' => $business_id,
                'transaction_type' => 'income',
                'name' => $name,
            ]);
        }
        foreach ($expense as $name) {
            self::create([
                'business_id' => $business_id,
                'transaction_type' => 'expense',
                'name' => $name,
            ]);
        }
    }
}
