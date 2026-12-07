<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Modules\ModuleManager;

/**
 * Cash on Delivery driver enforcing configurable order limits and COD fees.
 */
class CodDriver implements PaymentGatewayInterface
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function driverKey(): string
    {
        return 'cod';
    }

    public function isAvailableForOrder(float $orderTotalInr): bool
    {
        if (! $this->modules->isEnabled('cod')) {
            return false;
        }

        $max = (float) $this->modules->get('cod', 'max_order_inr', 3000);

        return $orderTotalInr > 0 && ($max <= 0 || $orderTotalInr <= $max);
    }

    public function initiatePayment(array $orderPayload): array
    {
        return [
            'ok' => $this->isAvailableForOrder((float) ($orderPayload['amount_inr'] ?? 0)),
            'driver' => 'cod',
            'cod_fee_inr' => (int) $this->modules->get('cod', 'fee_inr', 80),
            'requires_sms_confirm' => $this->modules->isEnabled('sms_otp')
                && (bool) $this->modules->get('cod', 'require_sms_confirm', true),
        ];
    }

    public function verifyCallback(array $payload): bool
    {
        return $this->modules->isEnabled('cod');
    }
}
