<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PayrollPayment extends Model
{
    protected $table = 'as_payroll_payments';

    const METHOD_CASH = 'cash';
    const METHOD_BANK = 'bank';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function payroll()
    {
        return $this->belongsTo(\App\Payroll::class, 'payroll_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
