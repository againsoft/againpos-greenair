<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class InvestorTransaction extends Model
{
    protected $table = 'as_investor_transactions';

    const TYPE_INVEST = 'invest';
    const TYPE_WITHDRAW = 'withdraw';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function investor()
    {
        return $this->belongsTo(\App\Investor::class, 'investor_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
