<x-layouts.storefront title="Track Your Order" :compactFooter="true">
    <div class="max-w-3xl mx-auto px-4 md:px-6 py-12 space-y-8">
        <div class="text-center space-y-2">
            <h1 class="font-headline font-black text-3xl uppercase">Track Your Order</h1>
            <p class="text-sm text-neutral-600">Enter your Zapitees Order ID and registered phone number.</p>
        </div>

        <form action="{{ route('track_order') }}" method="GET" class="bg-[var(--zp-surface)] rounded-2xl p-6 border border-neutral-200 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="text" name="order_number" value="{{ $orderNumber }}" required placeholder="Order ID (e.g. ZT-202612-...)" class="rounded-xl border border-neutral-300 bg-white px-4 py-2.5 text-sm">
            <input type="tel" name="phone" value="{{ $phone }}" required placeholder="Mobile Number" class="rounded-xl border border-neutral-300 bg-white px-4 py-2.5 text-sm">
            <button type="submit" class="rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider py-2.5 transition">
                Track Now
            </button>
        </form>

        @if ($notFound)
            <div class="p-4 rounded-xl bg-red-50 text-[var(--zp-crimson)] text-sm font-semibold text-center">
                No matching order found. Please verify Order ID and Mobile Number.
            </div>
        @endif

        @if ($order)
            <div class="rounded-2xl border border-neutral-200 bg-white p-6 space-y-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-neutral-200 pb-4">
                    <div>
                        <div class="text-xs text-neutral-500">Order Number</div>
                        <div class="font-headline font-black text-xl">{{ $order->order_number }}</div>
                    </div>
                    <span class="px-4 py-1.5 rounded-full bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase">
                        {{ str_replace('_', ' ', $order->status) }}
                    </span>
                </div>

                @if ($order->awb_code)
                    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-xs space-y-1">
                        <div class="font-bold text-[#15803D]">Courier: {{ $order->courier_name ?: 'Shiprocket' }} &bull; AWB: {{ $order->awb_code }}</div>
                        @if ($order->tracking_url)
                            <a href="{{ $order->tracking_url }}" target="_blank" class="underline font-semibold text-black">Open Live Tracking Link &rarr;</a>
                        @endif
                    </div>
                @endif

                <div class="space-y-3">
                    <h2 class="font-bold text-sm uppercase tracking-wide">Order Timeline</h2>
                    @foreach ($order->statusHistory as $hist)
                        <div class="flex items-start gap-3 text-xs">
                            <span class="w-2.5 h-2.5 mt-1 rounded-full bg-[var(--zp-crimson)] shrink-0"></span>
                            <div>
                                <div class="font-bold uppercase">{{ str_replace('_', ' ', $hist->to_status) }}</div>
                                <div class="text-neutral-500">{{ $hist->note }} &bull; {{ $hist->created_at->format('d M Y, H:i') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="pt-3 border-t border-neutral-200 flex justify-between items-center">
                    <span class="text-sm font-bold">Total: ₹{{ number_format((float) $order->grand_total, 2) }}</span>
                    <a href="{{ route('order.invoice', $order->order_number) }}" class="text-xs font-bold text-[var(--zp-maroon)] underline">Download GST Invoice PDF</a>
                </div>
            </div>
        @endif
    </div>
</x-layouts.storefront>
