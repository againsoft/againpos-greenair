<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CompanyLoanTransaction extends Model
{
    protected $table = 'as_company_loan_transactions';

    const TYPE_LOAN = 'loan';
    const TYPE_REPAY = 'repay';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function companyLoan()
    {
        return $this->belongsTo(\App\CompanyLoan::class, 'company_loan_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}

