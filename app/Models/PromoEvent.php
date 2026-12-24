<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class PromoEvent extends Model
{
    public const TYPE_PAY1GET3 = 'pay1get3';
    public const TYPE_TRADE_IN = 'trade_in';
    public const TYPE_UNIT_PROMO = 'unit_promo';

    public const TYPES = [
        self::TYPE_PAY1GET3 => 'Pay 1 Get 3',
        self::TYPE_TRADE_IN => 'Trade-In',
        self::TYPE_UNIT_PROMO => 'Promo Satuan',
    ];

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'discount_value' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(PromoEventPrice::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            })
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getBadgeLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_PAY1GET3 => 'Pay 1 Get 3',
            self::TYPE_TRADE_IN => 'Trade-In',
            self::TYPE_UNIT_PROMO => 'Promo',
            default => 'Event',
        };
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $this->starts_at->gt($now)) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->lt($now)) {
            return false;
        }

        return true;
    }

    public function formatDiscountSummary(): string
    {
        if ($this->type === self::TYPE_PAY1GET3) {
            return 'Paket 3 pcs harga spesial';
        }

        if (! $this->discount_type || ! $this->discount_value) {
            return 'Diskon belum diatur';
        }

        if ($this->discount_type === 'percent') {
            return 'Diskon ' . $this->discount_value . '%';
        }

        return 'Diskon Rp ' . number_format((int) $this->discount_value, 0, ',', '.');
    }

    public static function resolveTradeInUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($clean, 'storage/')) {
            $clean = substr($clean, strlen('storage/'));
        }
        if (str_starts_with($clean, 'public/')) {
            $clean = substr($clean, strlen('public/'));
        }

        return Storage::disk('public')->url($clean);
    }
}
