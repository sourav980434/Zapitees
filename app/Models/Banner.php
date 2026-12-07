<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = [
        'slot',
        'eyebrow',
        'title_main',
        'title_script',
        'subtitle',
        'cta_text',
        'cta_url',
        'desktop_image',
        'mobile_image',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
