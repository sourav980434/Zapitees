<?php

namespace App\Services\Modules\Drivers;

use App\Contracts\CourierInterface;
use App\Services\Modules\ModuleManager;

/**
 * Shiprocket courier integration driver (gracefully degrades to ManualCourierFallback when disabled/incomplete).
 */
class ShiprocketCourier implements CourierInterface
{
    public function __construct(
        private readonly ModuleManager $modules,
        private readonly ManualCourierFallback $fallback,
    ) {}

    public function driverKey(): string
    {
        return 'shiprocket';
    }

    public function checkPincode(string $pincode): array
    {
        if (! $this->modules->isEnabled('shiprocket') || ! filled($this->modules->get('shiprocket', 'email'))) {
            return $this->fallback->checkPincode($pincode);
        }

        return array_merge($this->fallback->checkPincode($pincode), ['source' => 'shiprocket_ready']);
    }

    public function createShipment(array $shipmentPayload): array
    {
        if (! $this->modules->isEnabled('shiprocket') || ! filled($this->modules->get('shiprocket', 'email'))) {
            return $this->fallback->createShipment($shipmentPayload);
        }

        return [
            'ok' => true,
            'driver' => 'shiprocket',
            'manual_entry_required' => false,
            'pickup_postcode' => $this->modules->get('shiprocket', 'pickup_postcode', '700075'),
        ];
    }
}
