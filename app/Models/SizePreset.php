<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SizePreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'flat_width_cm',
        'flat_length_cm',
        'age_recommendation',
        'pack_weight_g',
        'pack_length_cm',
        'pack_width_cm',
        'pack_height_cm',
        'is_provisional',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'flat_width_cm' => 'integer',
        'flat_length_cm' => 'integer',
        'pack_weight_g' => 'integer',
        'pack_length_cm' => 'integer',
        'pack_width_cm' => 'integer',
        'pack_height_cm' => 'integer',
        'is_provisional' => 'boolean',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'size_preset_id');
    }

    public function hasMissingDimensions(): bool
    {
        if ($this->pack_weight_g === null || $this->pack_weight_g <= 0) {
            return true;
        }

        if (ShippingSetting::current()->use_volumetric) {
            return $this->pack_length_cm === null
                || $this->pack_width_cm === null
                || $this->pack_height_cm === null;
        }

        return false;
    }
}
