@props([
    'product',
    'aspect' => 'aspect-[3/4]',
])
@php
    $primaryImg = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
    $hoverImg = $product->images->skip(1)->first();
    $defaultVariant = $product->variants->firstWhere('stock_qty', '>', 0) ?? $product->variants->first();
    $colors = $product->variants->pluck('color_hex', 'color')->filter()->take(4);
    $extraColors = max(0, $product->variants->pluck('color')->unique()->count() - 4);
    $shortFit = str_contains(strtolower((string) $product->fit), 'oversized') ? 'Oversized Fit' : 'Regular Fit';
@endphp

<article class="group bg-white rounded-2xl border border-neutral-200/80 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between">
    <div>
        <div class="relative {{ $aspect }} bg-[var(--zp-surface)] overflow-hidden">
            <a href="{{ route('product.show', $product->slug) }}" class="block w-full h-full">
                <div class="w-full h-full transition duration-500 group-hover:scale-105">
                    <x-responsive-picture :image="$primaryImg" :alt="$product->title" />
                </div>
                @if ($hoverImg)
                    <div class="absolute inset-0 opacity-0 group-hover:opacity-100 transition duration-500 pointer-events-none bg-[var(--zp-surface)]">
                        <x-responsive-picture :image="$hoverImg" :alt="$product->title . ' alternate view'" />
                    </div>
                @endif
            </a>

            @if ($product->badge)
                <span class="absolute top-3 -left-7 w-24 text-center py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-white bg-[var(--zp-maroon)] -rotate-45 shadow-sm pointer-events-none">
                    {{ $product->badge }}
                </span>
            @endif

            @module('wishlist')
                <button type="button"
                        data-wishlist-btn
                        data-product-id="{{ $product->id }}"
                        onclick="window.ZapiteesStore.toggleWishlist({{ $product->id }}, this)"
                        aria-label="Save to wishlist"
                        class="absolute top-3 right-3 w-9 h-9 rounded-full bg-white/95 shadow-md flex items-center justify-center text-neutral-700 hover:scale-110 transition">
                    <span class="material-symbols-outlined text-[18px]">favorite</span>
                </button>
            @endmodule
        </div>

        <div class="p-4 sm:p-5 space-y-2.5">
            <div class="flex items-center justify-between gap-2 text-[11px] font-bold uppercase tracking-wider text-neutral-400">
                <span>{{ $shortFit }}</span>
                @if (zp_module('reviews') && $product->review_count > 0)
                    <span class="inline-flex items-center gap-0.5 text-[var(--zp-crimson)]">
                        <span class="material-symbols-outlined text-[13px]" style="font-variation-settings:'FILL' 1">star</span>
                        {{ number_format((float) $product->rating_avg, 1) }}
                    </span>
                @endif
            </div>

            <a href="{{ route('product.show', $product->slug) }}"
               class="block font-headline font-bold text-[15px] text-neutral-900 leading-snug line-clamp-2 min-h-[2.65rem] hover:text-[var(--zp-maroon)] transition">
                {{ $product->title }}
            </a>

            <div class="flex items-center justify-between gap-2 pt-0.5">
                <div class="flex items-baseline flex-wrap gap-2">
                    <span class="font-headline font-extrabold text-lg text-black">₹{{ number_format((float) $product->sale_price, 0) }}</span>
                    @if ($product->regular_price > $product->sale_price)
                        <span class="text-xs text-neutral-400 line-through">₹{{ number_format((float) $product->regular_price, 0) }}</span>
                    @endif
                </div>

                @if ($product->discount_percent > 0 && $product->regular_price > $product->sale_price)
                    <span class="px-2 py-0.5 rounded-full bg-[var(--zp-crimson)] text-white text-[10px] font-extrabold tracking-wide shrink-0">
                        {{ $product->discount_percent }}% OFF
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-1.5 min-h-[1rem]">
                @foreach ($colors as $cName => $cHex)
                    <span title="{{ $cName }}" class="w-3.5 h-3.5 rounded-full border border-neutral-300 shadow-xs" style="background-color: {{ $cHex }}"></span>
                @endforeach
                @if ($extraColors > 0)
                    <span class="text-[11px] text-neutral-500">+{{ $extraColors }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="px-4 sm:px-5 pb-4 sm:pb-5">
        @if ($defaultVariant)
            <button type="button"
                    onclick="window.ZapiteesStore.addToCart({ variant_id: {{ $defaultVariant->id }}, qty: 1 }, this)"
                    class="w-full py-2.5 px-4 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">add_shopping_cart</span>
                Add to Cart
            </button>
        @else
            <a href="{{ route('product.show', $product->slug) }}"
               class="block text-center w-full py-2.5 px-4 rounded-xl bg-neutral-200 text-neutral-700 text-xs font-bold uppercase">
                View Options
            </a>
        @endif
    </div>
</article>
