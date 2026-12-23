<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class ShippingRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'courier',
        'service',
        'province',
        'city_keyword',
        'rate_per_kg',
        'etd_min_days',
        'etd_max_days',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'rate_per_kg' => 'integer',
        'etd_min_days' => 'integer',
        'etd_max_days' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (ShippingRate $rate) {
            $rate->courier = strtoupper(trim((string) ($rate->courier ?: 'JNE')));
            $rate->service = strtoupper(trim((string) ($rate->service ?: 'REG')));
            $rate->province = trim((string) $rate->province);

            $keyword = $rate->city_keyword !== null ? trim((string) $rate->city_keyword) : '';
            $rate->city_keyword = $keyword !== '' ? mb_strtolower($keyword) : null;

            if ($rate->rate_per_kg === null || (int) $rate->rate_per_kg <= 0) {
                $rate->is_active = false;
            }

            $duplicateQuery = static::query()
                ->where('courier', $rate->courier)
                ->where('service', $rate->service)
                ->where('province', $rate->province);

            if ($rate->city_keyword === null) {
                $duplicateQuery->whereNull('city_keyword');
            } else {
                $duplicateQuery->whereRaw('LOWER(city_keyword) = ?', [$rate->city_keyword]);
            }

            if ($rate->exists) {
                $duplicateQuery->whereKeyNot($rate->getKey());
            }

            if ($duplicateQuery->exists()) {
                throw ValidationException::withMessages([
                    'city_keyword' => 'Tarif dengan kombinasi kurir, layanan, provinsi, dan kata kunci kota tersebut sudah ada.',
                ]);
            }
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'shipping_rate_id');
    }

    public function getEtdLabelAttribute(): ?string
    {
        if ($this->etd_min_days && $this->etd_max_days) {
            return "{$this->etd_min_days}-{$this->etd_max_days} hari";
        }

        if ($this->etd_min_days) {
            return "{$this->etd_min_days} hari";
        }

        if ($this->etd_max_days) {
            return "{$this->etd_max_days} hari";
        }

        return null;
    }
}
