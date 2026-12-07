<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LookbookLook extends Model
{
    protected $fillable = [
        'title',
        'product_id',
        'image_path',
        'hotspot_x',
        'hotspot_y',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'hotspot_x' => 'decimal:2',
            'hotspot_y' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
