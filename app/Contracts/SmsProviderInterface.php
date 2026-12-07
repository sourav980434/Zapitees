<?php

namespace App\Contracts;

/**
 * Unified SMS/OTP provider abstraction (MSG91 / Fast2SMS when ON, non-blocking log fallback when OFF).
 */
interface SmsProviderInterface
{
    public function driverKey(): string;

    public function sendOtp(string $phone, string $otp): bool;

    public function sendTransactional(string $phone, string $templateKey, array $variables = []): bool;
}
