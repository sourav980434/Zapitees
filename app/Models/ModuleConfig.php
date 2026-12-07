<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Runtime ON/OFF toggle and configuration record for each modular integration or storefront feature.
 */
class ModuleConfig extends Model
{
    protected $fillable = [
        'key',
        'group',
        'is_enabled',
        'mode',
        'settings',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'settings' => 'array',
            'last_tested_at' => 'datetime',
        ];
    }
}
