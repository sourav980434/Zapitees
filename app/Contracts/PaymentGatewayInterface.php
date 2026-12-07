<?php

namespace App\Contracts;

/**
 * Unified payment gateway abstraction (Razorpay, COD, or safe Null fallback).
 */
interface PaymentGatewayInterface
{
    public function driverKey(): string;

    public function isAvailableForOrder(float $orderTotalInr): bool;

    /**
     * Initiate a payment intent/order or confirm offline COD readiness.
     *
     * @param  array<string, mixed>  $orderPayload
     * @return array<string, mixed>
     */
    public function initiatePayment(array $orderPayload): array;

    /**
     * Verify gateway callback/webhook signature safely.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload): bool;
}
