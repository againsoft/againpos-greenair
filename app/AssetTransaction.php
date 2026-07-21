<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class AssetTransaction extends Model
{
    protected $table = 'asset_transactions';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function asset()
    {
        return $this->belongsTo(\App\Asset::class, 'asset_id');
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
