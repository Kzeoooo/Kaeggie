<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'image_path',
        'price',
        'stock',
        'pack_weight_g',
        'pack_length_cm',
        'pack_width_cm',
        'pack_height_cm',
        'flat_width_cm',
        'flat_length_cm',
        'age_recommendation',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'product_id' => 'integer',
        'price' => 'integer',
        'stock' => 'integer',
        'pack_weight_g' => 'integer',
        'pack_length_cm' => 'integer',
        'pack_width_cm' => 'integer',
        'pack_height_cm' => 'integer',
        'flat_width_cm' => 'integer',
        'flat_length_cm' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    public function hasCompleteShippingDimensions(): bool
    {
        return $this->pack_weight_g !== null && $this->pack_weight_g > 0;
    }

    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image_path)) {
            return Storage::url($this->image_path);
        }

        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();
        if ($product && ! empty($product->image)) {
            return Storage::url($product->image);
        }

        return asset('images/brand/logo-stacked-dark.png');
    }
}
