<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ShippingSetting extends Model
{
    public const CACHE_KEY = 'shipping_setting_current';

    protected $fillable = [
        'use_volumetric',
        'volumetric_divisor',
        'rounding_tolerance_g',
        'min_chargeable_kg',
        'max_chargeable_kg',
        'handling_fee',
        'free_shipping_min',
    ];

    protected $casts = [
        'use_volumetric' => 'boolean',
        'volumetric_divisor' => 'integer',
        'rounding_tolerance_g' => 'integer',
        'min_chargeable_kg' => 'integer',
        'max_chargeable_kg' => 'integer',
        'handling_fee' => 'integer',
        'free_shipping_min' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function current(): self
    {
        return Cache::remember(self::CACHE_KEY, 60, function () {
            $setting = static::query()->first();

            if (! $setting) {
                $setting = static::create([
                    'use_volumetric' => false,
                    'volumetric_divisor' => max(1, (int) config('shipping.volumetric_divisor', 6000)),
                    'rounding_tolerance_g' => 0,
                    'min_chargeable_kg' => max(1, (int) config('shipping.min_chargeable_kg', 1)),
                    'max_chargeable_kg' => max(1, (int) config('shipping.max_chargeable_kg', 100)),
                    'handling_fee' => 0,
                    'free_shipping_min' => null,
                ]);
            }

            return $setting;
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
