<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'product_id',
        'customer_id',
        'order_id',
        'author_name',
        'rating',
        'quote',
        'photo_path',
        'is_verified_buyer',
        'is_approved',
        'featured_on_home',
        'admin_reply',
    ];

    protected function casts(): array
    {
        return [
            'is_verified_buyer' => 'boolean',
            'is_approved' => 'boolean',
            'featured_on_home' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
