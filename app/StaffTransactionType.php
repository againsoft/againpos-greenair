<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StaffTransactionType extends Model
{
    protected $table = 'as_staff_transaction_types';

    protected $fillable = [
        'business_id',
        'code',
        'name',
        'effect',
        'is_system',
    ];

    protected $casts = [
        'is_system' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function transactions()
    {
        return $this->hasMany(StaffTransaction::class, 'staff_transaction_type_id');
    }

    public static function ensureDefaultsForBusiness(int $business_id): void
    {
        if (self::where('business_id', $business_id)->exists()) {
            return;
        }

        $defaults = [
            ['code' => 'advance', 'name' => 'Advance', 'effect' => 'debit'],
            ['code' => 'loan', 'name' => 'Loan', 'effect' => 'debit'],
            ['code' => 'expense', 'name' => 'Expense', 'effect' => 'credit'],
            ['code' => 'return', 'name' => 'Return', 'effect' => 'credit'],
            ['code' => 'loan_return', 'name' => 'Loan Return', 'effect' => 'credit'],
            ['code' => 'salary', 'name' => 'Salary', 'effect' => 'credit'],
        ];

        foreach ($defaults as $d) {
            self::create([
                'business_id' => $business_id,
                'code' => $d['code'],
                'name' => $d['name'],
                'effect' => $d['effect'],
                'is_system' => true,
            ]);
        }
    }

    public function displayName(): string
    {
        if ($this->is_system && ! empty($this->code)) {
            $key = 'staff.'.$this->code;
            $trans = __($key);

            return $trans !== $key ? $trans : $this->name;
        }

        return $this->name;
    }
}
