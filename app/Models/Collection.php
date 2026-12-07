<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'eyebrow',
        'subtitle',
        'rule_type',
        'rule_value',
        'banner_image_path',
        'promo_poster_path',
        'is_featured_coverflow',
        'is_curated_strip',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_featured_coverflow' => 'boolean',
            'is_curated_strip' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort_order');
    }
}
