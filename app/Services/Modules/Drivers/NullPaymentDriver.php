<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\PaymentGatewayInterface;

/**
 * Safe non-throwing payment fallback when requested payment method is switched OFF.
 */
class NullPaymentDriver implements PaymentGatewayInterface
{
    public function driverKey(): string
    {
        return 'none';
    }

    public function isAvailableForOrder(float $orderTotalInr): bool
    {
        return false;
    }

    public function initiatePayment(array $orderPayload): array
    {
        return ['ok' => false, 'driver' => 'none', 'reason' => 'Selected payment method is currently turned off.'];
    }

    public function verifyCallback(array $payload): bool
    {
        return false;
    }
}
