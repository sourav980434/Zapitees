<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\StockMovement;
use App\Services\Modules\ModuleManager;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Handles atomic order placement, stock ledger deductions, invoice issuance, and return/RMA processing.
 */
class OrderService
{
    public function __construct(
        private readonly PricingAndTaxService $pricing,
        private readonly ModuleManager $modules,
    ) {}

    /**
     * Place an order inside a database transaction with locked variant inventory rows.
     *
     * @param  list<array<string, mixed>>  $cartItems
     * @param  array<string, mixed>  $customerInput
     * @param  array<string, mixed>  $addressInput
     */
    public function createOrder(
        array $cartItems,
        array $customerInput,
        array $addressInput,
        string $paymentMethod,
        ?string $couponCode = null
    ): Order {
        if (empty($cartItems)) {
            throw new RuntimeException('Cannot create order with an empty cart.');
        }

        return DB::transaction(function () use ($cartItems, $customerInput, $addressInput, $paymentMethod, $couponCode): Order {
            $normalizedItems = [];

            foreach ($cartItems as $item) {
                $variant = ProductVariant::query()
                    ->with('product.images')
                    ->lockForUpdate()
                    ->findOrFail($item['variant_id']);

                $qty = max(1, (int) ($item['qty'] ?? 1));
                if ($variant->stock_qty < $qty) {
                    throw new RuntimeException("Insufficient stock for {$variant->product->title} ({$variant->size}).");
                }

                $unitPrice = (float) $variant->sale_price > 0 ? (float) $variant->sale_price : (float) $variant->product->sale_price;
                $mrp = (float) $variant->regular_price > 0 ? (float) $variant->regular_price : (float) $variant->product->regular_price;

                $normalizedItems[] = [
                    'variant' => $variant,
                    'variant_id' => $variant->id,
                    'product_id' => $variant->product_id,
                    'title' => $variant->product->title,
                    'sku' => $variant->sku,
                    'size' => $variant->size,
                    'color' => $variant->color,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'mrp' => max($unitPrice, $mrp),
                    'hsn_code' => $variant->product->hsn_code ?: '6109',
                    'image_path' => $variant->product->primaryImage()?->webp_320,
                ];
            }

            $totals = $this->pricing->calculateCart(
                $normalizedItems,
                $paymentMethod,
                $couponCode,
                (string) ($addressInput['state'] ?? 'West Bengal')
            );

            if ($paymentMethod === 'cod' && ! $totals['cod_eligible']) {
                throw new RuntimeException('Cash on Delivery is unavailable for this order amount or disabled.');
            }

            $phone = preg_replace('/\D+/', '', (string) $customerInput['phone']);
            if (strlen($phone) === 10) {
                $phone = '91'.$phone;
            }

            $customer = Customer::query()->firstOrCreate(
                ['phone' => $phone],
                [
                    'name' => $customerInput['name'] ?? ($addressInput['full_name'] ?? 'Zapitees Guest'),
                    'email' => $customerInput['email'] ?? null,
                ]
            );

            $orderNumber = 'ZT-'.now()->format('Ym').'-'.strtoupper(Str::random(6));
            $initialStatus = $paymentMethod === 'cod' ? 'processing' : 'pending_payment';

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'customer_name' => $customerInput['name'] ?? ($addressInput['full_name'] ?? 'Customer'),
                'customer_phone' => $phone,
                'customer_email' => $customerInput['email'] ?? null,
                'shipping_address' => $addressInput,
                'billing_state' => $addressInput['state'] ?? 'West Bengal',
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'status' => $initialStatus,
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'shipping_fee' => $totals['shipping_fee'],
                'cod_fee' => $totals['cod_fee'],
                'taxable_amount' => $totals['taxable_amount'],
                'cgst_total' => $totals['cgst_total'],
                'sgst_total' => $totals['sgst_total'],
                'igst_total' => $totals['igst_total'],
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'coupon_code' => $totals['applied_coupon'],
            ]);

            foreach ($normalizedItems as $idx => $line) {
                $taxLine = $totals['items'][$idx];
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'product_variant_id' => $line['variant_id'],
                    'title' => $line['title'],
                    'sku' => $line['sku'],
                    'size' => $line['size'],
                    'color' => $line['color'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'mrp' => $line['mrp'],
                    'hsn_code' => $line['hsn_code'],
                    'gst_rate' => $taxLine['gst_rate'],
                    'cgst_amount' => $taxLine['cgst'],
                    'sgst_amount' => $taxLine['sgst'],
                    'igst_amount' => $taxLine['igst'],
                    'line_total' => $taxLine['line_total'],
                    'image_path' => $line['image_path'],
                ]);

                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $newStock = max(0, $variant->stock_qty - $line['qty']);
                $variant->update([
                    'stock_qty' => $newStock,
                    'stock_status' => $newStock > 0 ? 'instock' : 'outofstock',
                ]);

                StockMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'delta' => -$line['qty'],
                    'balance_after' => $newStock,
                    'reason' => 'order',
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'note' => "Reserved for {$orderNumber}",
                ]);
            }

            if ($totals['applied_coupon']) {
                Coupon::query()->where('code', $totals['applied_coupon'])->increment('used_count');
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => $initialStatus,
                'note' => "Order placed via {$paymentMethod}",
            ]);

            if ($paymentMethod === 'cod') {
                $this->issueInvoice($order);
                zp_drivers()->sms()->sendTransactional($phone, 'order_confirmed', ['order' => $orderNumber]);
            }

            return $order->load('items', 'invoice');
        });
    }

    public function markPaid(Order $order, string $gateway, string $gatewayPaymentId, ?string $gatewayOrderId = null, array $rawPayload = []): Order
    {
        return DB::transaction(function () use ($order, $gateway, $gatewayPaymentId, $gatewayOrderId, $rawPayload): Order {
            $oldStatus = $order->status;
            $order->update([
                'payment_status' => 'paid',
                'status' => $oldStatus === 'pending_payment' ? 'paid' : $oldStatus,
            ]);

            Payment::query()->create([
                'order_id' => $order->id,
                'gateway' => $gateway,
                'gateway_order_id' => $gatewayOrderId,
                'gateway_payment_id' => $gatewayPaymentId,
                'amount' => $order->grand_total,
                'currency' => 'INR',
                'status' => 'captured',
                'raw_payload' => $rawPayload,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $oldStatus,
                'to_status' => $order->status,
                'note' => "Payment verified ({$gateway}: {$gatewayPaymentId})",
            ]);

            $this->issueInvoice($order);
            zp_drivers()->sms()->sendTransactional($order->customer_phone, 'order_paid', ['order' => $order->order_number]);

            return $order->fresh(['items', 'invoice']);
        });
    }

    public function transitionStatus(Order $order, string $toStatus, ?string $note = null, ?int $actorUserId = null): Order
    {
        return DB::transaction(function () use ($order, $toStatus, $note, $actorUserId): Order {
            $from = $order->status;
            $updates = ['status' => $toStatus];
            if ($toStatus === 'shipped' && $order->dispatched_at === null) {
                $updates['dispatched_at'] = now();
            }
            if ($toStatus === 'delivered' && $order->delivered_at === null) {
                $updates['delivered_at'] = now();
            }

            // Restore inventory cleanly on cancellation / RTO when coming from non-restored state
            if (in_array($toStatus, ['cancelled', 'rto'], true) && ! in_array($from, ['cancelled', 'rto', 'returned', 'refunded'], true)) {
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        $variant = ProductVariant::query()->lockForUpdate()->find($item->product_variant_id);
                        if ($variant) {
                            $newQty = $variant->stock_qty + $item->qty;
                            $variant->update(['stock_qty' => $newQty, 'stock_status' => 'instock']);
                            StockMovement::query()->create([
                                'product_variant_id' => $variant->id,
                                'delta' => $item->qty,
                                'balance_after' => $newQty,
                                'reason' => 'cancel_restore',
                                'reference_type' => Order::class,
                                'reference_id' => $order->id,
                                'actor_user_id' => $actorUserId,
                                'note' => "Restored after {$toStatus} ({$order->order_number})",
                            ]);
                        }
                    }
                }
            }

            $order->update($updates);
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $toStatus,
                'note' => $note ?: "Status changed to {$toStatus}",
                'actor_user_id' => $actorUserId,
            ]);

            return $order->fresh();
        });
    }

    public function issueInvoice(Order $order): Invoice
    {
        if ($order->invoice) {
            return $order->invoice;
        }

        $prefix = (string) $this->modules->get('gst_invoice', 'invoice_prefix', 'ZT/26-27/');
        $seq = str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

        return Invoice::query()->create([
            'order_id' => $order->id,
            'invoice_number' => $prefix.$seq,
            'gstin' => $this->modules->get('gst_invoice', 'gstin', ''),
            'subtotal' => $order->taxable_amount,
            'tax_total' => $order->tax_total,
            'grand_total' => $order->grand_total,
            'issued_at' => now(),
        ]);
    }

    public function renderInvoicePdf(Order $order): \Barryvdh\DomPDF\PDF
    {
        $order->loadMissing('items', 'invoice');
        if (! $order->invoice) {
            $this->issueInvoice($order);
            $order->load('invoice');
        }

        return Pdf::loadView('pdf.gst-invoice', [
            'order' => $order,
            'invoice' => $order->invoice,
            'gstEnabled' => $this->modules->isEnabled('gst_invoice'),
            'legalName' => $this->modules->get('gst_invoice', 'legal_name', 'Zapitees'),
            'gstin' => $this->modules->get('gst_invoice', 'gstin', ''),
            'originState' => $this->modules->get('gst_invoice', 'origin_state_code', 'West Bengal'),
        ]);
    }

    public function requestReturn(Order $order, string $type, string $reason, ?string $requestedSize = null, ?string $payoutDetails = null): ReturnRequest
    {
        if (! $this->modules->isEnabled('returns_exchange')) {
            throw new RuntimeException('Returns & Exchange portal is currently turned off.');
        }

        $windowDays = (int) $this->modules->get('returns_exchange', 'window_days', 7);
        $anchor = $order->delivered_at ?? $order->created_at;
        if (now()->diffInDays($anchor) > $windowDays) {
            throw new RuntimeException("Return window of {$windowDays} days has expired for this order.");
        }

        $itemCount = max(1, (int) $order->items()->sum('qty'));
        $perItemFee = (float) $this->modules->get('returns_exchange', 'reverse_pickup_fee_inr', 100);
        $reverseFee = $type === 'refund' ? round($perItemFee * $itemCount, 2) : 0.0;
        $refundAmount = $type === 'refund'
            ? max(0.0, round((float) $order->subtotal - (float) $order->discount_total - $reverseFee, 2))
            : 0.0;

        return ReturnRequest::query()->create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'rma_number' => 'RMA-'.now()->format('ymd').'-'.strtoupper(Str::random(4)),
            'type' => $type,
            'reason' => $reason,
            'requested_size' => $requestedSize,
            'reverse_fee' => $reverseFee,
            'refund_amount' => $refundAmount,
            'status' => 'requested',
            'payout_details' => $payoutDetails,
        ]);
    }
}
