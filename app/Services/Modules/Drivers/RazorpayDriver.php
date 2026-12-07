<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Modules\ModuleManager;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay gateway driver (active only when `razorpay` module is ON).
 */
class RazorpayDriver implements PaymentGatewayInterface
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function driverKey(): string
    {
        return 'razorpay';
    }

    public function isAvailableForOrder(float $orderTotalInr): bool
    {
        return $this->modules->isEnabled('razorpay')
            && filled($this->modules->get('razorpay', 'key_id'))
            && $this->modules->hasSecret('razorpay', 'key_secret')
            && $orderTotalInr > 0;
    }

    public function initiatePayment(array $orderPayload): array
    {
        if (! $this->isAvailableForOrder((float) ($orderPayload['amount_inr'] ?? 0))) {
            return ['ok' => false, 'reason' => 'Razorpay module is disabled or unconfigured.'];
        }

        $response = Http::withBasicAuth(
            (string) $this->modules->get('razorpay', 'key_id'),
            (string) $this->modules->get('razorpay', 'key_secret')
        )->timeout(12)->post('https://api.razorpay.com/v1/orders', [
            'amount' => (int) round(((float) $orderPayload['amount_inr']) * 100),
            'currency' => 'INR',
            'receipt' => (string) ($orderPayload['receipt'] ?? 'ZT-ORDER'),
        ]);

        if (! $response->successful()) {
            $this->modules->logEvent('razorpay', 'create_order', 'failed', ['receipt' => $orderPayload['receipt'] ?? null], $response->body());

            return ['ok' => false, 'reason' => 'Unable to initialize Razorpay payment.'];
        }

        return [
            'ok' => true,
            'driver' => 'razorpay',
            'key_id' => $this->modules->get('razorpay', 'key_id'),
            'order' => $response->json(),
        ];
    }

    public function verifyCallback(array $payload): bool
    {
        $secret = (string) $this->modules->get('razorpay', 'key_secret');
        if ($secret === '' || empty($payload['razorpay_order_id']) || empty($payload['razorpay_payment_id']) || empty($payload['razorpay_signature'])) {
            return false;
        }

        $expected = hash_hmac('sha256', $payload['razorpay_order_id'].'|'.$payload['razorpay_payment_id'], $secret);

        return hash_equals($expected, (string) $payload['razorpay_signature']);
    }
}
