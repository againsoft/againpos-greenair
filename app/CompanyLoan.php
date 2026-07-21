<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CompanyLoan extends Model
{
    protected $table = 'as_company_loans';

    protected $guarded = ['id'];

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
        return $this->hasMany(\App\CompanyLoanTransaction::class, 'company_loan_id');
    }
}

