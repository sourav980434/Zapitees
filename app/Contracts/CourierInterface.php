<?php

namespace App\Contracts;

/**
 * Unified courier/EDD abstraction (Shiprocket API when ON, configurable static fallback when OFF).
 */
interface CourierInterface
{
    public function driverKey(): string;

    /**
     * Check delivery serviceability & EDD for a target 6-digit Indian pincode.
     *
     * @return array{serviceable: bool, cod_available: bool, min_days: int, max_days: int, eta_text: string, source: string}
     */
    public function checkPincode(string $pincode): array;

    /**
     * Create shipment / request AWB or return manual dispatch payload when Shiprocket is OFF.
     *
     * @param  array<string, mixed>  $shipmentPayload
     * @return array<string, mixed>
     */
    public function createShipment(array $shipmentPayload): array;
}
