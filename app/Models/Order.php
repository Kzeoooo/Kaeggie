<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'number',
        'subtotal',
        'total',
        'status',
        'recipient_name',
        'address',
        'phone',
        'shipping_province',
        'shipping_city',
        'destination_area_id',
        'destination_area_name',
        'destination_postal_code',
        'shipping_courier',
        'shipping_service',
        'shipping_service_name',
        'shipping_handling_fee',
        'shipping_etd',
        'shipping_weight_g',
        'shipping_volumetric_g',
        'shipping_chargeable_kg',
        'shipping_cost',
        'tracking_number',
        'shipped_at',
        'shipping_actual_cost',
        'promo_event_id',
        'promo_event_name',
        'promo_event_type',
        'discount_amount',
        'trade_in_image_path',
        'trade_in_status',
        'trade_in_notes',
        'motif_note',
        'payment_method',
        'payment_status',
        'payment_reference',
        'qris_url',
        'va_number',
        'biller_code',
        'expires_at',
        'paid_at',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'total' => 'integer',
        'shipping_handling_fee' => 'integer',
        'shipping_weight_g' => 'integer',
        'shipping_volumetric_g' => 'integer',
        'shipping_chargeable_kg' => 'integer',
        'shipping_cost' => 'integer',
        'shipping_actual_cost' => 'integer',
        'discount_amount' => 'integer',
        'shipped_at' => 'datetime',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function promoEvent(): BelongsTo
    {
        return $this->belongsTo(PromoEvent::class);
    }

    public function getTradeInImageUrlAttribute(): ?string
    {
        if (! $this->trade_in_image_path) {
            return null;
        }

        return route('orders.tradeInImage', $this);
    }
}
