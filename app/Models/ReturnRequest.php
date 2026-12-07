<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnRequest extends Model
{
    protected $table = 'returns';

    protected $fillable = [
        'order_id',
        'customer_id',
        'rma_number',
        'type',
        'reason',
        'requested_size',
        'reverse_fee',
        'refund_amount',
        'status',
        'payout_details',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'reverse_fee' => 'decimal:2',
            'refund_amount' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
