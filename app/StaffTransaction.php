<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StaffTransaction extends Model
{
    protected $table = 'as_staff_transactions';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function staff()
    {
        return $this->belongsTo(\App\Staff::class, 'staff_id');
    }

    public function transactionType()
    {
        return $this->belongsTo(\App\StaffTransactionType::class, 'staff_transaction_type_id');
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

    public function isDebit(): bool
    {
        return $this->transactionType && $this->transactionType->effect === 'debit';
    }

    public function isCredit(): bool
    {
        return $this->transactionType && $this->transactionType->effect === 'credit';
    }

    public function getDebitAmountAttribute()
    {
        return $this->isDebit() ? (float) $this->amount : 0;
    }

    public function getCreditAmountAttribute()
    {
        return $this->isCredit() ? (float) $this->amount : 0;
    }
}
