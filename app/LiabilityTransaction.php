<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LiabilityTransaction extends Model
{
    protected $table = 'liability_transactions';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function liability()
    {
        return $this->belongsTo(\App\Liability::class, 'liability_id');
    }

    public function account()
    {
        return $this->belongsTo(\App\Account::class, 'account_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
