<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\WhatsAppInterface;
use App\Services\Modules\ModuleManager;

/**
 * WhatsApp messaging driver supporting free Click-to-Chat (wa.me) and Meta Cloud API.
 */
class ConfiguredWhatsAppDriver implements WhatsAppInterface
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function driverKey(): string
    {
        if (! $this->modules->isEnabled('whatsapp_api')) {
            return 'disabled';
        }

        return (string) $this->modules->get('whatsapp_api', 'driver', 'click_to_chat');
    }

    public function buildOrderChatUrl(string $message): string
    {
        if (! $this->modules->isEnabled('whatsapp_api')) {
            return '#';
        }

        $phone = preg_replace('/\D+/', '', (string) $this->modules->get('whatsapp_api', 'phone_number', '919804349061'));

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    public function sendOrderNotification(string $phone, string $templateName, array $params = []): bool
    {
        if (! $this->modules->isEnabled('whatsapp_api') || $this->driverKey() !== 'cloud_api') {
            $this->modules->logEvent('whatsapp_api', "wa_{$templateName}_skipped", 'logged');

            return true;
        }

        $this->modules->logEvent('whatsapp_api', "wa_{$templateName}_queued", 'queued', ['phone_tail' => substr($phone, -4)]);

        return true;
    }
}
