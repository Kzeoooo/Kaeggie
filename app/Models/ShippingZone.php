<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingZone extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'courier',
        'service',
        'rate_per_kg',
        'etd_min_days',
        'etd_max_days',
        'provinces',
        'is_active',
    ];

    protected $casts = [
        'rate_per_kg' => 'integer',
        'etd_min_days' => 'integer',
        'etd_max_days' => 'integer',
        'provinces' => 'array',
        'is_active' => 'boolean',
    ];
}
