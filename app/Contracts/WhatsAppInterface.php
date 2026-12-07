<?php

namespace App\Contracts;

/**
 * Unified WhatsApp messaging abstraction (Click-to-Chat wa.me or Meta Cloud API when ON).
 */
interface WhatsAppInterface
{
    public function driverKey(): string;

    public function buildOrderChatUrl(string $message): string;

    public function sendOrderNotification(string $phone, string $templateName, array $params = []): bool;
}
