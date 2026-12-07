<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SizeChart extends Model
{
    protected $fillable = [
        'fit_type',
        'size',
        'chest_in',
        'length_in',
        'shoulder_in',
        'notes',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'chest_in' => 'decimal:2',
            'length_in' => 'decimal:2',
            'shoulder_in' => 'decimal:2',
        ];
    }
}
