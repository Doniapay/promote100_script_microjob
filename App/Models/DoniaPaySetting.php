<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoniaPaySetting extends Model
{
    protected $table = 'doniapay_settings';

    protected $fillable = [
        'app_key',
        'status'
    ];
}