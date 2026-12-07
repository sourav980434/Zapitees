<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductImage extends Model
{
    protected $fillable = [
        'product_id',
        'color',
        'role',
        'is_primary',
        'sort_order',
        'width',
        'height',
        'blur_data_uri',
        'webp_320',
        'avif_320',
        'webp_640',
        'avif_640',
        'webp_1080',
        'avif_1080',
        'webp_1600',
        'avif_1600',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Keep only a single primary card image per product automatically.
        static::saved(function (ProductImage $image): void {
            if ($image->is_primary) {
                static::query()
                    ->where('product_id', $image->product_id)
                    ->where('id', '!=', $image->id)
                    ->where('is_primary', true)
                    ->update(['is_primary' => false]);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
