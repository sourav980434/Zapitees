<x-layouts.storefront title="My Account & Returns" :compactFooter="true">
    <div class="max-w-5xl mx-auto px-4 md:px-6 py-12 space-y-10">
        <h1 class="font-headline font-black text-3xl uppercase">My Account &amp; Orders</h1>

        @if (session('status'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm font-semibold">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-[var(--zp-crimson)] text-sm font-semibold">{{ $errors->first() }}</div>
        @endif

        @if (! $phone)
            <div class="max-w-md rounded-2xl bg-[var(--zp-surface)] p-6 border border-neutral-200 space-y-4">
                <h2 class="font-headline font-bold text-lg">View Your Orders</h2>
                <p class="text-xs text-neutral-600">Enter the mobile number used during checkout to load your order history and returns portal.</p>
                <form action="{{ route('account.lookup') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="tel" name="phone" required placeholder="10-digit mobile number" class="flex-1 rounded-xl border border-neutral-300 bg-white px-3 py-2 text-sm">
                    <button type="submit" class="px-5 py-2 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase">
                        Continue
                    </button>
                </form>
            </div>
        @else
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-neutral-600">Signed in as <strong>+{{ $phone }}</strong></p>
                </div>

                @if ($orders->isNotEmpty())
                    <div class="space-y-4">
                        @foreach ($orders as $ord)
                            <div class="rounded-2xl border border-neutral-200 bg-white p-5 space-y-3 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="font-headline font-bold text-base">{{ $ord->order_number }}</span>
                                        <span class="text-xs text-neutral-500 ml-2">{{ $ord->created_at->format('d M Y') }}</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="px-3 py-1 rounded-full bg-black text-white text-[11px] font-bold uppercase">{{ str_replace('_', ' ', $ord->status) }}</span>
                                        <a href="{{ route('order.invoice', $ord->order_number) }}" class="text-xs font-bold text-[var(--zp-maroon)] underline">Invoice PDF</a>
                                    </div>
                                </div>

                                <div class="text-xs text-neutral-600">
                                    @foreach ($ord->items as $it)
                                        <div>{{ $it->qty }}x {{ $it->title }} ({{ $it->size }} / {{ $it->color }}) — ₹{{ number_format((float) $it->line_total, 0) }}</div>
                                    @endforeach
                                </div>

                                @module('returns_exchange')
                                    <details class="pt-2 border-t border-neutral-100">
                                        <summary class="text-xs font-bold text-[var(--zp-maroon)] cursor-pointer">Request 7-Day Return / Size Exchange</summary>
                                        <form action="{{ route('returns.submit') }}" method="POST" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            @csrf
                                            <input type="hidden" name="order_number" value="{{ $ord->order_number }}">
                                            <input type="hidden" name="phone" value="{{ $ord->customer_phone }}">
                                            <select name="type" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                                                <option value="exchange">Size Exchange (1st Free)</option>
                                                <option value="refund">Refund (₹100 Reverse Pickup Fee/Item)</option>
                                            </select>
                                            <input type="text" name="requested_size" placeholder="Requested Size (if exchange)" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                                            <input type="text" name="reason" required placeholder="Reason (e.g. Need larger size)" class="sm:col-span-2 rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                                            <input type="text" name="payout_details" placeholder="UPI ID (if COD refund)" class="sm:col-span-2 rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                                            <button type="submit" class="sm:col-span-2 py-2 rounded-lg bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase">
                                                Submit Request
                                            </button>
                                        </form>
                                    </details>
                                @endmodule
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-neutral-500">No orders placed with this phone number yet.</p>
                @endif
            </div>
        @endif

        @module('wishlist')
            <section id="wishlist" class="pt-8 border-t border-neutral-200 space-y-5">
                <h2 class="font-headline font-black text-2xl uppercase">Saved Wishlist ({{ $wishlist->count() }})</h2>
                @if ($wishlist->isNotEmpty())
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-5">
                        @foreach ($wishlist as $wp)
                            <x-product-card :product="$wp" aspect="aspect-[3/4]" />
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-neutral-500">Tap the heart icon on any T-shirt to save it here.</p>
                @endif
            </section>
        @endmodule
    </div>
</x-layouts.storefront>
