<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key-value store for global theme tokens, legal policies, and brand contact metadata.
 */
class Setting extends Model
{
    protected $fillable = [
        'key',
        'group',
        'value',
    ];
}
