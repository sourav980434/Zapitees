<x-layouts.storefront :title="'Order Confirmed ' . $order->order_number" :compactFooter="true">
    <div class="max-w-3xl mx-auto px-4 md:px-6 py-12 space-y-6">
        <div class="rounded-2xl bg-[var(--zp-surface)] border border-neutral-200 p-8 text-center space-y-3">
            <span class="material-symbols-outlined text-5xl text-[#15803D]" style="font-variation-settings:'FILL' 1">check_circle</span>
            <p class="text-xs font-bold uppercase tracking-[0.25em] text-[var(--zp-maroon)]">Order Placed</p>
            <h1 class="font-headline font-black text-3xl text-black">Thank You, {{ $order->customer_name }}!</h1>
            <p class="text-sm text-neutral-600">
                Order Number: <strong class="text-black">{{ $order->order_number }}</strong> &bull;
                Payment: <strong class="uppercase">{{ $order->payment_method }} ({{ $order->payment_status }})</strong>
            </p>

            <div class="pt-4 flex flex-wrap justify-center gap-3">
                <a href="{{ route('order.invoice', $order->order_number) }}"
                   class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider">
                    <span class="material-symbols-outlined text-base">download</span>
                    Download GST Invoice (PDF)
                </a>
                @module('guest_tracking')
                    <a href="{{ route('track_order', ['order_number' => $order->order_number, 'phone' => $order->customer_phone]) }}"
                       class="inline-flex items-center gap-1.5 px-6 py-2.5 rounded-full border border-black text-black text-xs font-bold uppercase tracking-wider hover:bg-neutral-100">
                        Track Shipment
                    </a>
                @endmodule
            </div>
        </div>

        <div class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-4">
            <h2 class="font-headline font-bold text-lg uppercase">Items &amp; Tax Breakdown</h2>
            <div class="divide-y divide-neutral-200">
                @foreach ($order->items as $item)
                    <div class="py-3 flex justify-between text-sm">
                        <div>
                            <div class="font-semibold">{{ $item->title }}</div>
                            <div class="text-xs text-neutral-500">Size: {{ $item->size }} &bull; Color: {{ $item->color }} &bull; Qty: {{ $item->qty }} &bull; HSN: {{ $item->hsn_code }}</div>
                        </div>
                        <div class="font-bold">₹{{ number_format((float) $item->line_total, 2) }}</div>
                    </div>
                @endforeach
            </div>

            <div class="border-t border-neutral-200 pt-3 text-xs space-y-1 text-neutral-600">
                <div class="flex justify-between"><span>Subtotal</span><span>₹{{ number_format((float) $order->subtotal, 2) }}</span></div>
                @if ($order->discount_total > 0)
                    <div class="flex justify-between text-[#15803D]"><span>Discount ({{ $order->coupon_code }})</span><span>-₹{{ number_format((float) $order->discount_total, 2) }}</span></div>
                @endif
                @if ($order->cod_fee > 0)
                    <div class="flex justify-between"><span>COD Handling Fee</span><span>₹{{ number_format((float) $order->cod_fee, 2) }}</span></div>
                @endif
                <div class="flex justify-between"><span>Taxable Value</span><span>₹{{ number_format((float) $order->taxable_amount, 2) }}</span></div>
                @if ($order->cgst_total > 0)
                    <div class="flex justify-between"><span>CGST + SGST (Included)</span><span>₹{{ number_format((float) ($order->cgst_total + $order->sgst_total), 2) }}</span></div>
                @elseif ($order->igst_total > 0)
                    <div class="flex justify-between"><span>IGST (Included)</span><span>₹{{ number_format((float) $order->igst_total, 2) }}</span></div>
                @endif
                <div class="flex justify-between font-black text-base text-black pt-2 border-t border-neutral-200">
                    <span>Grand Total</span>
                    <span>₹{{ number_format((float) $order->grand_total, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</x-layouts.storefront>
