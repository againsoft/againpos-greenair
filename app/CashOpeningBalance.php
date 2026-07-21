<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CashOpeningBalance extends Model
{
    protected $table = 'as_cash_opening_balance';

    public $timestamps = false;

    const CREATED_AT = 'created_at';

    protected $guarded = ['id'];

    protected $casts = [
        'amount' => 'decimal:4',
    ];

    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    /**
     * Get opening balance for business (0 if not set).
     */
    public static function getForBusiness($business_id)
    {
        $row = self::where('business_id', $business_id)->first();

        return $row ? (float) $row->amount : 0;
    }

    /**
     * Set opening balance for business.
     */
    public static function setForBusiness($business_id, $amount, $created_by = null)
    {
        $row = self::firstOrCreate(
            ['business_id' => $business_id],
            ['amount' => 0, 'created_by' => null, 'created_at' => now()]
        );
        $row->amount = $amount;
        $row->created_by = $created_by;
        $row->save();

        return $row;
    }
}
