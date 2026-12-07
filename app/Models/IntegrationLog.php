<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail for external integration health checks, webhooks, and safe fallback executions.
 */
class IntegrationLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'module_key',
        'event',
        'status',
        'payload_summary',
        'error_message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_summary' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
