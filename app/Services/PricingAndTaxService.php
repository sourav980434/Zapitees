<?php

namespace App\Services;

use App\Models\Coupon;
use App\Services\Modules\ModuleManager;

/**
 * Computes cart totals, coupons, free-shipping/COD rules, and Indian GST breakdown (CGST+SGST vs IGST).
 * All prices in Zapitees storefront are GST-inclusive (back-calculated cleanly for GST invoice reporting).
 */
class PricingAndTaxService
{
    public function __construct(private readonly ModuleManager $modules) {}

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function calculateCart(
        array $items,
        string $paymentMethod = 'razorpay',
        ?string $couponCode = null,
        string $destinationState = 'West Bengal'
    ): array {
        $subtotal = 0.0;
        $mrpTotal = 0.0;
        foreach ($items as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $price = (float) ($item['unit_price'] ?? 0);
            $mrp = max($price, (float) ($item['mrp'] ?? $price));
            $subtotal += $price * $qty;
            $mrpTotal += $mrp * $qty;
        }
        $subtotal = round($subtotal, 2);

        // Coupon discount evaluation
        $discountTotal = 0.0;
        $appliedCoupon = null;
        $couponError = null;
        if ($couponCode && $this->modules->isEnabled('coupons')) {
            $coupon = Coupon::query()->where('code', strtoupper(trim($couponCode)))->first();
            if ($coupon && $coupon->isValidForAmount($subtotal)) {
                $discountTotal = $coupon->computeDiscount($subtotal);
                $appliedCoupon = $coupon->code;
            } else {
                $couponError = 'Coupon is invalid, expired, or minimum order amount not met.';
            }
        }

        // Shipping fee (defaults to free pan-India unless threshold configured > 0)
        $freeAbove = (float) $this->modules->get('cod', 'free_shipping_threshold_inr', 0);
        $flatShip = (float) $this->modules->get('cod', 'flat_shipping_fee_inr', 0);
        $shippingFee = ($freeAbove > 0 && ($subtotal - $discountTotal) < $freeAbove) ? $flatShip : 0.0;
        if ($couponCode && isset($coupon) && $coupon && $coupon->type === 'free_shipping' && $coupon->isValidForAmount($subtotal)) {
            $shippingFee = 0.0;
        }

        // COD fee + max order cap
        $codFee = 0.0;
        $codEligible = $this->modules->isEnabled('cod');
        $codMax = (float) $this->modules->get('cod', 'max_order_inr', 3000);
        $preCodPayable = max(0.0, $subtotal - $discountTotal + $shippingFee);
        if ($codMax > 0 && $preCodPayable > $codMax) {
            $codEligible = false;
        }
        if ($paymentMethod === 'cod') {
            $codFee = $codEligible ? (float) $this->modules->get('cod', 'fee_inr', 80) : 0.0;
        }

        $grandTotal = round($preCodPayable + $codFee, 2);

        // GST inclusive breakdown (configurable tax slabs from Admin Module Manager)
        $gstEnabled = $this->modules->isEnabled('gst_invoice');
        $originState = strtolower(trim((string) $this->modules->get('gst_invoice', 'origin_state_code', 'West Bengal')));
        $isIntraState = strtolower(trim($destinationState)) === $originState;
        $lowMax = (float) $this->modules->get('gst_invoice', 'low_slab_max_price', 1000);
        $lowRate = (float) $this->modules->get('gst_invoice', 'low_slab_rate', 5);
        $highRate = (float) $this->modules->get('gst_invoice', 'high_slab_rate', 12);

        $taxableAmount = 0.0;
        $cgstTotal = 0.0;
        $sgstTotal = 0.0;
        $igstTotal = 0.0;
        $itemBreakdowns = [];

        $discountRatio = $subtotal > 0 ? ($discountTotal / $subtotal) : 0.0;

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $unit = (float) ($item['unit_price'] ?? 0);
            $effectiveUnit = round($unit * (1 - $discountRatio), 2);
            $lineGross = round($effectiveUnit * $qty, 2);

            $rate = $gstEnabled ? ($effectiveUnit <= $lowMax ? $lowRate : $highRate) : 0.0;
            $taxable = $rate > 0 ? round($lineGross / (1 + ($rate / 100)), 2) : $lineGross;
            $taxAmt = round($lineGross - $taxable, 2);

            if ($isIntraState) {
                $cgst = round($taxAmt / 2, 2);
                $sgst = round($taxAmt - $cgst, 2);
                $igst = 0.0;
            } else {
                $cgst = 0.0;
                $sgst = 0.0;
                $igst = $taxAmt;
            }

            $taxableAmount += $taxable;
            $cgstTotal += $cgst;
            $sgstTotal += $sgst;
            $igstTotal += $igst;

            $itemBreakdowns[] = [
                'variant_id' => $item['variant_id'],
                'gst_rate' => $rate,
                'taxable' => $taxable,
                'cgst' => $cgst,
                'sgst' => $sgst,
                'igst' => $igst,
                'line_total' => round($unit * $qty, 2),
            ];
        }

        return [
            'subtotal' => $subtotal,
            'mrp_total' => round($mrpTotal, 2),
            'discount_total' => $discountTotal,
            'applied_coupon' => $appliedCoupon,
            'coupon_error' => $couponError,
            'shipping_fee' => $shippingFee,
            'cod_fee' => $codFee,
            'cod_eligible' => $codEligible,
            'cod_max_inr' => $codMax,
            'taxable_amount' => round($taxableAmount, 2),
            'cgst_total' => round($cgstTotal, 2),
            'sgst_total' => round($sgstTotal, 2),
            'igst_total' => round($igstTotal, 2),
            'tax_total' => round($cgstTotal + $sgstTotal + $igstTotal, 2),
            'grand_total' => $grandTotal,
            'is_intra_state' => $isIntraState,
            'items' => $itemBreakdowns,
        ];
    }
}
