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
        'size_preset_id',
        'custom_specs',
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
        'size_preset_id' => 'integer',
        'custom_specs' => 'boolean',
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

    public function sizePreset(): BelongsTo
    {
        return $this->belongsTo(SizePreset::class, 'size_preset_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'variant_id');
    }

    private function resolveEffectiveSpec(string $field): mixed
    {
        if ($this->custom_specs || ! $this->size_preset_id) {
            return $this->{$field};
        }

        $preset = $this->relationLoaded('sizePreset')
            ? $this->sizePreset
            : $this->sizePreset()->first();

        return $preset ? $preset->{$field} : $this->{$field};
    }

    public function getEffectivePackWeightGAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('pack_weight_g');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectivePackLengthCmAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('pack_length_cm');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectivePackWidthCmAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('pack_width_cm');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectivePackHeightCmAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('pack_height_cm');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectiveFlatWidthCmAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('flat_width_cm');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectiveFlatLengthCmAttribute(): ?int
    {
        $value = $this->resolveEffectiveSpec('flat_length_cm');

        return $value !== null ? (int) $value : null;
    }

    public function getEffectiveAgeRecommendationAttribute(): ?string
    {
        $value = $this->resolveEffectiveSpec('age_recommendation');

        return $value !== null ? (string) $value : null;
    }

    public function hasCompleteShippingDimensions(): bool
    {
        return $this->effective_pack_weight_g !== null && $this->effective_pack_weight_g > 0;
    }

    public function getImageUrlAttribute(): string
    {
        $product = $this->relationLoaded('product') ? $this->product : $this->product()->first();
        $fallback = $product ? $product->image_url : asset('images/brand/logo-stacked-dark.png');

        return Product::resolvePublicImageUrl($this->image_path, $fallback);
    }
}
