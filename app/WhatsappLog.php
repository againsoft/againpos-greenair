<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class WhatsappLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    const UPDATED_AT = null;
}
