<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromoEventPrice extends Model
{
    protected $fillable = [
        'promo_event_id',
        'size_preset_id',
        'bundle_price',
    ];

    protected $casts = [
        'bundle_price' => 'integer',
    ];

    public function promoEvent(): BelongsTo
    {
        return $this->belongsTo(PromoEvent::class);
    }

    public function sizePreset(): BelongsTo
    {
        return $this->belongsTo(SizePreset::class);
    }

    public function getUnitPromoPriceAttribute(): int
    {
        return (int) round(((int) $this->bundle_price) / 3);
    }
}
