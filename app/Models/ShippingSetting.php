<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ShippingSetting extends Model
{
    public const CACHE_KEY = 'shipping_setting_current';

    protected $fillable = [
        'handling_fee',
        'free_shipping_min',
    ];

    protected $casts = [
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
