<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Liability extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'liability_management';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'liability_value' => 'decimal:4',
    ];

    /**
     * Get the business that owns the liability.
     */
    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    /**
     * Get the user who created the liability.
     */
    public function createdBy()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }

    public function transactions()
    {
        return $this->hasMany(\App\LiabilityTransaction::class, 'liability_id');
    }
}
