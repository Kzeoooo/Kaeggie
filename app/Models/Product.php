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

        $priced = $variants->filter(fn ($v) => (int) $v->price > 0);
        if ($priced->isNotEmpty()) {
            return (int) $priced->min('price');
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

        $priced = $variants->filter(fn ($v) => (int) $v->price > 0);
        if ($priced->isNotEmpty()) {
            return (int) $priced->max('price');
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

    public static function resolvePublicImageUrl(?string $path, ?string $fallbackUrl = null): string
    {
        $fallback = $fallbackUrl ?? asset('images/brand/logo-stacked-dark.png');

        if (empty($path)) {
            return $fallback;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, strlen('storage/'));
        } elseif (str_starts_with($normalized, 'public/')) {
            $normalized = substr($normalized, strlen('public/'));
        }

        if ($normalized === '') {
            return $fallback;
        }

        return Storage::disk('public')->url($normalized);
    }

    public function getImageUrlAttribute(): string
    {
        return static::resolvePublicImageUrl($this->image);
    }
}
