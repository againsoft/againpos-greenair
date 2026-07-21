<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $table = 'as_staff';

    protected $guarded = ['id'];

    protected $casts = [
        'salary' => 'decimal:4',
        'joining_date' => 'date',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function transactions()
    {
        return $this->hasMany(\App\StaffTransaction::class, 'staff_id');
    }

    public function getTotalDebitAttribute()
    {
        return (float) $this->transactions()
            ->join('as_staff_transaction_types as stt', 'stt.id', '=', 'as_staff_transactions.staff_transaction_type_id')
            ->where('stt.effect', 'debit')
            ->sum('as_staff_transactions.amount');
    }

    public function getTotalCreditAttribute()
    {
        return (float) $this->transactions()
            ->join('as_staff_transaction_types as stt', 'stt.id', '=', 'as_staff_transactions.staff_transaction_type_id')
            ->where('stt.effect', 'credit')
            ->sum('as_staff_transactions.amount');
    }

    /**
     * Current balance = Total Debit - Total Credit.
     */
    public function getCurrentBalanceAttribute()
    {
        return $this->total_debit - $this->total_credit;
    }
}
