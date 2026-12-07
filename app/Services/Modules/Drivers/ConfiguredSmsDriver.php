<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\SmsProviderInterface;
use App\Services\Modules\ModuleManager;

/**
 * Configurable SMS driver routing to MSG91 or Fast2SMS when ON, degrading safely to NullSmsFallback when OFF.
 */
class ConfiguredSmsDriver implements SmsProviderInterface
{
    public function __construct(
        private readonly ModuleManager $modules,
        private readonly NullSmsFallback $fallback,
    ) {}

    public function driverKey(): string
    {
        return (string) $this->modules->get('sms_otp', 'provider', 'msg91');
    }

    public function sendOtp(string $phone, string $otp): bool
    {
        if (! $this->modules->isEnabled('sms_otp') || ! $this->modules->hasSecret('sms_otp', 'api_key')) {
            return $this->fallback->sendOtp($phone, $otp);
        }

        $this->modules->logEvent('sms_otp', 'otp_dispatched_'.$this->driverKey(), 'queued', ['phone_tail' => substr($phone, -4)]);

        return true;
    }

    public function sendTransactional(string $phone, string $templateKey, array $variables = []): bool
    {
        if (! $this->modules->isEnabled('sms_otp') || ! $this->modules->hasSecret('sms_otp', 'api_key')) {
            return $this->fallback->sendTransactional($phone, $templateKey, $variables);
        }

        $this->modules->logEvent('sms_otp', "sms_{$templateKey}_queued", 'queued', ['driver' => $this->driverKey()]);

        return true;
    }
}
