<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\CourierInterface;
use App\Services\Modules\ModuleManager;

/**
 * Static delivery rule fallback when Shiprocket integration is OFF.
 */
class ManualCourierFallback implements CourierInterface
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function driverKey(): string
    {
        return 'manual_fallback';
    }

    public function checkPincode(string $pincode): array
    {
        $valid = preg_match('/^[1-9][0-9]{5}$/', trim($pincode)) === 1;
        $minDays = (int) $this->modules->get('shiprocket', 'fallback_edd_min_days', 5);
        $maxDays = (int) $this->modules->get('shiprocket', 'fallback_edd_max_days', 7);

        return [
            'serviceable' => $valid,
            'cod_available' => $valid && $this->modules->isEnabled('cod'),
            'min_days' => $minDays,
            'max_days' => $maxDays,
            'eta_text' => $valid
                ? now()->addDays($minDays)->format('D, M j').' - '.now()->addDays($maxDays)->format('D, M j')
                : 'Enter a valid 6-digit Indian pincode',
            'source' => 'manual_fallback',
        ];
    }

    public function createShipment(array $shipmentPayload): array
    {
        $this->modules->logEvent('shiprocket', 'manual_shipment_fallback', 'skipped', [
            'order_number' => $shipmentPayload['order_number'] ?? null,
        ]);

        return [
            'ok' => true,
            'driver' => 'manual_fallback',
            'manual_entry_required' => true,
            'awb' => null,
        ];
    }
}
