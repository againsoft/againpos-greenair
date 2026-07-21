<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $table = 'as_payroll';

    protected $guarded = ['id'];

    protected $casts = [
        'payroll_month' => 'date',
        'basic_salary' => 'decimal:4',
        'allowance' => 'decimal:4',
        'deduction' => 'decimal:4',
        'advance_adjustment' => 'decimal:4',
        'net_salary' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function staff()
    {
        return $this->belongsTo(\App\Staff::class, 'staff_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(\App\PayrollPayment::class, 'payroll_id');
    }

    public function isPaid()
    {
        return $this->payment_status === 'paid';
    }
}
