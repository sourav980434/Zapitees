<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\SmsProviderInterface;
use App\Services\Modules\ModuleManager;

/**
 * Non-blocking log fallback when SMS/OTP gateway is OFF.
 */
class NullSmsFallback implements SmsProviderInterface
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function driverKey(): string
    {
        return 'log_fallback';
    }

    public function sendOtp(string $phone, string $otp): bool
    {
        $this->modules->logEvent('sms_otp', 'otp_skipped_module_off', 'logged', ['phone_tail' => substr($phone, -4)]);

        return true;
    }

    public function sendTransactional(string $phone, string $templateKey, array $variables = []): bool
    {
        $this->modules->logEvent('sms_otp', "sms_{$templateKey}_skipped", 'logged', ['phone_tail' => substr($phone, -4)]);

        return true;
    }
}
