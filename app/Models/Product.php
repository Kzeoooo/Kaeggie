<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'image',
        'category_id',
    ];

    protected $casts = [
        'stock' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function getPriceFromAttribute(): int
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)
            : $this->activeVariants()->get();

        if ($variants->isEmpty()) {
            return (int) round((float) ($this->price ?? 0));
        }

        return (int) $variants->min('price');
    }

    public function getPriceToAttribute(): int
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)
            : $this->activeVariants()->get();

        if ($variants->isEmpty()) {
            return (int) round((float) ($this->price ?? 0));
        }

        return (int) $variants->max('price');
    }

    public function getTotalStockAttribute(): int
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)
            : $this->activeVariants()->get();

        if ($variants->isEmpty()) {
            return max(0, (int) ($this->stock ?? 0));
        }

        return (int) $variants->sum('stock');
    }

    public function getHasMultipleVariantsAttribute(): bool
    {
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)
            : $this->activeVariants()->get();

        return $variants->count() > 1;
    }

    public function getImageUrlAttribute(): string
    {
        if (! empty($this->image)) {
            return Storage::url($this->image);
        }

        return asset('images/brand/logo-stacked-dark.png');
    }
}
