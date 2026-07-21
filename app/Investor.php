<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Investor extends Model
{
    protected $table = 'as_investors';

    protected $guarded = ['id'];

    protected $casts = [
        //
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
        return $this->hasMany(\App\InvestorTransaction::class, 'investor_id');
    }

    /**
     * Total invested amount (sum of invest transactions).
     */
    public function getTotalInvestedAttribute()
    {
        return (float) $this->transactions()->where('transaction_type', 'invest')->sum('amount');
    }

    /**
     * Total withdrawn amount (sum of withdraw transactions).
     */
    public function getTotalWithdrawnAttribute()
    {
        return (float) $this->transactions()->where('transaction_type', 'withdraw')->sum('amount');
    }

    /**
     * Current balance = total invest - total withdraw.
     */
    public function getCurrentBalanceAttribute()
    {
        return $this->total_invested - $this->total_withdrawn;
    }
}
