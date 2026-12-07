<?php

namespace App\Services\Modules;

use App\Contracts\CourierInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\SmsProviderInterface;
use App\Contracts\WhatsAppInterface;
use App\Services\Modules\Drivers\CodDriver;
use App\Services\Modules\Drivers\ConfiguredSmsDriver;
use App\Services\Modules\Drivers\ConfiguredWhatsAppDriver;
use App\Services\Modules\Drivers\ManualCourierFallback;
use App\Services\Modules\Drivers\NullPaymentDriver;
use App\Services\Modules\Drivers\NullSmsFallback;
use App\Services\Modules\Drivers\RazorpayDriver;
use App\Services\Modules\Drivers\ShiprocketCourier;

/**
 * Resolves live integration drivers or safe fallbacks based on active module switches.
 */
class DriverFactory
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function payment(string $method): PaymentGatewayInterface
    {
        return match ($method) {
            'razorpay' => $this->modules->isEnabled('razorpay')
                ? new RazorpayDriver($this->modules)
                : new NullPaymentDriver(),
            'cod' => $this->modules->isEnabled('cod')
                ? new CodDriver($this->modules)
                : new NullPaymentDriver(),
            default => new NullPaymentDriver(),
        };
    }

    public function courier(): CourierInterface
    {
        $fallback = new ManualCourierFallback($this->modules);

        return $this->modules->isEnabled('shiprocket')
            ? new ShiprocketCourier($this->modules, $fallback)
            : $fallback;
    }

    public function sms(): SmsProviderInterface
    {
        $fallback = new NullSmsFallback($this->modules);

        return $this->modules->isEnabled('sms_otp')
            ? new ConfiguredSmsDriver($this->modules, $fallback)
            : $fallback;
    }

    public function whatsapp(): WhatsAppInterface
    {
        return new ConfiguredWhatsAppDriver($this->modules);
    }
}
