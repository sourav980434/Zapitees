<x-layouts.storefront :title="$product->meta_title ?: $product->title" :description="$product->meta_description ?: $product->short_description" :compactFooter="true">
    @php
        $galleryImages = $product->images->map(fn ($img) => [
            'id' => $img->id,
            'color' => $img->color,
            'src1080' => zp_media_url((string) ($img->webp_1080 ?? $img->webp_640)),
            'src320' => zp_media_url((string) ($img->webp_320 ?? $img->webp_640)),
            'blur' => $img->blur_data_uri,
        ])->values();

        $variantsData = $product->variants->map(fn ($v) => [
            'id' => $v->id,
            'size' => $v->size,
            'color' => $v->color,
            'color_hex' => $v->color_hex,
            'sku' => $v->sku,
            'sale_price' => (float) $v->sale_price,
            'regular_price' => (float) $v->regular_price,
            'stock_qty' => (int) $v->stock_qty,
        ])->values();

        $uniqueColors = $variantsData->unique('color')->values();
        $firstVar = $variantsData->firstWhere('stock_qty', '>', 0) ?? $variantsData->first();
        $sizeOrder = ['S', 'M', 'L', 'XL', 'XXL'];
    @endphp

    @module('seo_redirects')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->title,
                'sku' => $product->sku,
                'description' => strip_tags($product->short_description ?: $product->description_html),
                'image' => $galleryImages->pluck('src1080')->all(),
                'brand' => ['@type' => 'Brand', 'name' => 'Zapitees'],
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'INR',
                    'price' => (float) $product->sale_price,
                    'availability' => $variantsData->sum('stock_qty') > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                    'url' => url()->current(),
                ],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endmodule

    <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-10 space-y-12"
         x-data="{
            images: {{ json_encode($galleryImages) }},
            variants: {{ json_encode($variantsData) }},
            imgIdx: 0,
            showVideo: false,
            selectedColor: {{ json_encode($firstVar['color'] ?? 'Black') }},
            selectedSize: {{ json_encode($firstVar['size'] ?? 'M') }},
            qty: 1,
            sizeModal: false,
            pincode: '700075',
            etaText: {{ json_encode($deliveryEstimate['eta_text'] ?? '5-7 business days across India') }},
            etaNote: 'Free Pan-India Shipping • COD eligible up to ₹3,000',
            openTab: 'desc',
            get activeVariant() {
                return this.variants.find(v => v.color === this.selectedColor && v.size === this.selectedSize)
                    || this.variants.find(v => v.size === this.selectedSize)
                    || this.variants[0]
                    || null;
            },
            pickColor(colorName) {
                this.selectedColor = colorName;
                const matchedImgIdx = this.images.findIndex(i => i.color && i.color.toLowerCase() === colorName.toLowerCase());
                if (matchedImgIdx >= 0) {
                    this.imgIdx = matchedImgIdx;
                    this.showVideo = false;
                }
                const matchSize = this.variants.find(v => v.color === colorName && v.size === this.selectedSize);
                if (!matchSize) {
                    const anyForColor = this.variants.find(v => v.color === colorName && v.stock_qty > 0) || this.variants.find(v => v.color === colorName);
                    if (anyForColor) this.selectedSize = anyForColor.size;
                }
            },
            hasVariant(sz) {
                return this.variants.some(v => v.color === this.selectedColor && v.size === sz && v.stock_qty > 0);
            },
            async checkPincode() {
                const res = await fetch('/api/pincode-check?pincode=' + encodeURIComponent(this.pincode));
                const d = await res.json();
                this.etaText = d.eta_text || 'Enter a valid 6-digit Indian pincode';
                this.etaNote = d.serviceable ? (d.cod_available ? 'Express Dispatch • COD Available' : 'Prepaid Delivery Available') : 'Check another pincode';
            },
            async add(goCheckout = false) {
                if (!this.activeVariant) return;
                const ok = await window.ZapiteesStore.addToCart({
                    variant_id: this.activeVariant.id,
                    qty: this.qty
                });
                if (ok && goCheckout) {
                    window.location = '{{ route('cart', ['checkout' => 1]) }}';
                }
            }
         }">

        {{-- Breadcrumb --}}
        <nav class="text-xs text-neutral-500 flex items-center gap-2 flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-black">Home</a>
            <span>/</span>
            <a href="{{ route('shop') }}" class="hover:text-black">Shop</a>
            <span>/</span>
            <span class="text-black font-semibold truncate">{{ $product->title }}</span>
        </nav>

        {{-- 50/50 Product Split --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
            {{-- Left Gallery --}}
            <div class="lg:col-span-6 space-y-4">
                <div class="relative aspect-[3/4] rounded-2xl bg-[var(--zp-surface)] border border-neutral-200 overflow-hidden group">
                    <template x-if="!showVideo && images.length > 0">
                        <img :src="images[imgIdx].src1080" :alt="{{ json_encode($product->title) }}"
                             class="w-full h-full object-cover transition duration-500 group-hover:scale-105">
                    </template>

                    @if ($product->video_mp4)
                        <template x-if="showVideo">
                            <video controls autoplay muted loop playsinline preload="none"
                                   poster="{{ $product->video_poster ? zp_media_url($product->video_poster) : '' }}"
                                   class="w-full h-full object-cover bg-black">
                                <source src="{{ zp_media_url($product->video_mp4) }}" type="video/mp4">
                                @if ($product->video_webm)
                                    <source src="{{ zp_media_url($product->video_webm) }}" type="video/webm">
                                @endif
                            </video>
                        </template>
                    @endif

                    @module('wishlist')
                        <button type="button" data-wishlist-btn data-product-id="{{ $product->id }}"
                                onclick="window.ZapiteesStore.toggleWishlist({{ $product->id }}, this)"
                                class="absolute top-3.5 right-3.5 w-10 h-10 rounded-full bg-white/95 shadow-md flex items-center justify-center hover:scale-110 transition">
                            <span class="material-symbols-outlined">favorite</span>
                        </button>
                    @endmodule

                    <template x-if="!showVideo && images.length > 1">
                        <div>
                            <button type="button" @click="imgIdx = (imgIdx - 1 + images.length) % images.length"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/80 hover:bg-white backdrop-blur shadow flex items-center justify-center">
                                <span class="material-symbols-outlined">chevron_left</span>
                            </button>
                            <button type="button" @click="imgIdx = (imgIdx + 1) % images.length"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/80 hover:bg-white backdrop-blur shadow flex items-center justify-center">
                                <span class="material-symbols-outlined">chevron_right</span>
                            </button>
                            <span class="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-black/75 text-white text-xs font-bold"
                                  x-text="`${imgIdx + 1} / ${images.length}`"></span>
                        </div>
                    </template>
                </div>

                {{-- 4-Column Thumbnail Strip + Optional Video Tile --}}
                <div class="grid grid-cols-5 gap-2.5">
                    <template x-for="(im, idx) in images" :key="im.id">
                        <button type="button" @click="imgIdx = idx; showVideo = false"
                                :class="!showVideo && imgIdx === idx ? 'border-2 border-[var(--zp-maroon)] ring-1 ring-[var(--zp-maroon)]' : 'border border-neutral-200 opacity-75 hover:opacity-100'"
                                class="aspect-square rounded-xl overflow-hidden bg-[var(--zp-surface)] transition">
                            <img :src="im.src320" alt="Thumbnail" class="w-full h-full object-cover">
                        </button>
                    </template>

                    @if ($product->video_mp4)
                        <button type="button" @click="showVideo = true"
                                :class="showVideo ? 'border-2 border-[var(--zp-crimson)]' : 'border border-neutral-200'"
                                class="aspect-square rounded-xl overflow-hidden bg-black text-white flex flex-col items-center justify-center gap-0.5 text-[10px] font-bold uppercase">
                            <span class="material-symbols-outlined text-2xl text-[#FF4D4D]">play_circle</span>
                            Video
                        </button>
                    @endif
                </div>
            </div>

            {{-- Right Details Panel --}}
            <div class="lg:col-span-6 space-y-6">
                <div class="space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[var(--zp-maroon)]">
                        <span>{{ $product->fit }}</span>
                        <span>&bull;</span>
                        <span>SKU: <span x-text="activeVariant ? activeVariant.sku : '{{ $product->sku }}'"></span></span>
                    </div>
                    <h1 class="font-headline font-black text-2xl sm:text-3xl text-black leading-tight">
                        {{ $product->title }}
                    </h1>
                    @if ($product->story)
                        <p class="text-sm text-neutral-600 italic">"{{ $product->story }}"</p>
                    @endif
                </div>

                {{-- Price Row --}}
                <div class="space-y-1">
                    <div class="flex items-baseline gap-3">
                        <span class="font-headline font-black text-3xl text-black">
                            ₹<span x-text="activeVariant ? activeVariant.sale_price.toFixed(0) : {{ (int) $product->sale_price }}"></span>
                        </span>
                        <template x-if="activeVariant && activeVariant.regular_price > activeVariant.sale_price">
                            <span class="text-base text-neutral-400 line-through">
                                ₹<span x-text="activeVariant.regular_price.toFixed(0)"></span>
                            </span>
                        </template>
                        @if ($product->discount_percent > 0)
                            <span class="px-2.5 py-0.5 rounded-full bg-[var(--zp-crimson)] text-white text-xs font-bold">
                                {{ $product->discount_percent }}% OFF
                            </span>
                        @endif
                    </div>
                    <p class="text-xs font-semibold text-[#15803D]">Inclusive of all taxes (GST Ready Invoice)</p>
                </div>

                {{-- Color Selector --}}
                @if ($uniqueColors->isNotEmpty())
                    <div class="space-y-2">
                        <div class="text-xs font-bold uppercase tracking-wider text-neutral-700">
                            Color: <span class="text-black" x-text="selectedColor"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            @foreach ($uniqueColors as $c)
                                <button type="button" @click="pickColor({{ json_encode($c['color']) }})"
                                        title="{{ $c['color'] }}"
                                        :class="selectedColor === {{ json_encode($c['color']) }} ? 'ring-2 ring-[var(--zp-maroon)] ring-offset-2' : 'ring-1 ring-neutral-300'"
                                        class="w-8 h-8 rounded-full hover:scale-110 transition"
                                        style="background-color: {{ $c['color_hex'] }}"></button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Size Selector + Official Size Guide --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-neutral-700">
                            Select Size: <span class="text-black" x-text="selectedSize"></span>
                        </span>
                        @module('pdp_size_guide')
                            <button type="button" @click="sizeModal = true"
                                    class="text-xs font-bold text-[var(--zp-maroon)] underline inline-flex items-center gap-1 hover:text-[var(--zp-crimson)]">
                                <span class="material-symbols-outlined text-sm">straighten</span>
                                Size Guide
                            </button>
                        @endmodule
                    </div>

                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($sizeOrder as $sz)
                            <button type="button"
                                    @click="if (hasVariant('{{ $sz }}')) selectedSize = '{{ $sz }}'"
                                    :disabled="!hasVariant('{{ $sz }}')"
                                    :class="selectedSize === '{{ $sz }}'
                                        ? 'bg-[var(--zp-maroon)] text-white border-[var(--zp-maroon)]'
                                        : (hasVariant('{{ $sz }}') ? 'bg-white text-black border-neutral-300 hover:border-black' : 'bg-neutral-100 text-neutral-400 border-neutral-200 line-through cursor-not-allowed')"
                                    class="min-w-[52px] h-11 px-3 rounded-lg border font-bold text-sm transition">
                                {{ $sz }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Quantity & CTA Buttons --}}
                <div class="flex flex-col sm:flex-row gap-3 pt-1">
                    <div class="inline-flex items-center border border-neutral-300 rounded-xl h-12 px-2 bg-white w-fit">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-8 h-8 flex items-center justify-center font-bold">-</button>
                        <span class="w-8 text-center text-sm font-bold" x-text="qty"></span>
                        <button type="button" @click="qty = Math.min(10, qty + 1)" class="w-8 h-8 flex items-center justify-center font-bold">+</button>
                    </div>

                    <button type="button" @click="add(false)"
                            class="flex-1 h-12 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white font-bold text-sm uppercase tracking-wider flex items-center justify-center gap-2 shadow transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">shopping_bag</span>
                        Add to Cart
                    </button>

                    <button type="button" @click="add(true)"
                            class="flex-1 h-12 rounded-xl border-2 border-black text-black hover:bg-[var(--zp-maroon)] hover:border-[var(--zp-maroon)] hover:text-white font-bold text-sm uppercase tracking-wider flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span class="material-symbols-outlined text-lg">bolt</span>
                        Buy Now
                    </button>
                </div>

                {{-- Estimated Delivery Card --}}
                @module('pdp_delivery_card')
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-2.5">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-[#15803D]">local_shipping</span>
                            <div class="text-xs space-y-0.5">
                                <div class="font-bold text-[#15803D]">Estimated Delivery: <span x-text="etaText"></span></div>
                                <div class="text-emerald-800" x-text="etaNote"></div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <input type="text" x-model="pincode" maxlength="6" placeholder="Enter 6-digit pincode"
                                   class="w-40 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-xs focus:outline-none">
                            <button type="button" @click="checkPincode()"
                                    class="px-3 py-1.5 rounded-lg bg-[#15803D] text-white text-xs font-bold hover:opacity-90">
                                Check
                            </button>
                        </div>
                    </div>
                @endmodule

                {{-- 4 Highlight Badges --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center text-xs font-semibold">
                    <div class="p-3 rounded-xl bg-[var(--zp-surface)]">100% Cotton</div>
                    <div class="p-3 rounded-xl bg-[var(--zp-surface)]">Breathable Fit</div>
                    <div class="p-3 rounded-xl bg-[var(--zp-surface)]">Durable Print</div>
                    <div class="p-3 rounded-xl bg-[var(--zp-surface)]">7-Day Exchange</div>
                </div>

                {{-- 3 Accordions --}}
                <div class="divide-y divide-neutral-200 border-y border-neutral-200">
                    <div>
                        <button type="button" @click="openTab = openTab === 'desc' ? '' : 'desc'"
                                class="w-full py-3.5 flex items-center justify-between text-sm font-bold text-left">
                            <span>Product Description</span>
                            <span class="material-symbols-outlined transition-transform" :class="openTab === 'desc' ? 'rotate-180' : ''">expand_more</span>
                        </button>
                        <div x-show="openTab === 'desc'" class="pb-4 text-sm text-neutral-600 prose prose-sm max-w-none leading-relaxed">
                            {!! $product->description_html ?: nl2br(e($product->short_description)) !!}
                        </div>
                    </div>

                    <div>
                        <button type="button" @click="openTab = openTab === 'fabric' ? '' : 'fabric'"
                                class="w-full py-3.5 flex items-center justify-between text-sm font-bold text-left">
                            <span>Fabric &amp; Care</span>
                            <span class="material-symbols-outlined transition-transform" :class="openTab === 'fabric' ? 'rotate-180' : ''">expand_more</span>
                        </button>
                        <div x-show="openTab === 'fabric'" class="pb-4 text-sm text-neutral-600 space-y-1">
                            <div><strong>Fabric:</strong> {{ $product->fabric }} ({{ $product->gsm ?: 'Heavyweight' }})</div>
                            <div><strong>Fit &amp; Neck:</strong> {{ $product->fit }} &bull; {{ $product->neck }}</div>
                            <div><strong>Care:</strong> {{ $product->care_instructions }}</div>
                        </div>
                    </div>

                    <div>
                        <button type="button" @click="openTab = openTab === 'shipping' ? '' : 'shipping'"
                                class="w-full py-3.5 flex items-center justify-between text-sm font-bold text-left">
                            <span>Shipping, COD &amp; Returns</span>
                            <span class="material-symbols-outlined transition-transform" :class="openTab === 'shipping' ? 'rotate-180' : ''">expand_more</span>
                        </button>
                        <div x-show="openTab === 'shipping'" class="pb-4 text-sm text-neutral-600 space-y-1.5">
                            <p>{{ zp_setting('policy.shipping_summary') }}</p>
                            <p>{{ zp_setting('policy.return_summary') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Approved Reviews + Review Form --}}
        @module('reviews')
            <section class="pt-8 border-t border-neutral-200 grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-7 space-y-4">
                    <h2 class="font-headline font-black text-2xl uppercase">Customer Reviews ({{ $product->approvedReviews->count() }})</h2>
                    @if ($product->approvedReviews->isNotEmpty())
                        <div class="space-y-3">
                            @foreach ($product->approvedReviews as $rev)
                                <div class="p-4 rounded-xl bg-[var(--zp-surface)] border border-neutral-200 space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold">{{ $rev->author_name }}</span>
                                        <span class="text-[var(--zp-crimson)] font-bold">{{ str_repeat('★', $rev->rating) }}</span>
                                    </div>
                                    <p class="text-sm text-neutral-700">{{ $rev->quote }}</p>
                                    @if ($rev->admin_reply)
                                        <p class="text-xs text-[var(--zp-maroon)] font-semibold pt-1">Zapitees Reply: {{ $rev->admin_reply }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-neutral-500">No verified reviews on this tee yet. Share your experience if you ordered this drop!</p>
                    @endif
                </div>

                <div class="lg:col-span-5 bg-[var(--zp-surface)] rounded-2xl p-6 border border-neutral-200 space-y-4">
                    <h3 class="font-headline font-bold text-lg">Write a Review</h3>
                    @if (session('status'))
                        <div class="p-3 rounded-lg bg-emerald-100 text-emerald-900 text-xs font-semibold">{{ session('status') }}</div>
                    @endif
                    <form action="{{ route('reviews.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="text" name="author_name" required placeholder="Your Name" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white">
                        <select name="rating" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white">
                            <option value="5">★★★★★ — Loved it</option>
                            <option value="4">★★★★☆ — Great quality</option>
                            <option value="3">★★★☆☆ — Good</option>
                            <option value="2">★★☆☆☆ — Fair</option>
                            <option value="1">★☆☆☆☆ — Needs improvement</option>
                        </select>
                        <textarea name="quote" rows="3" required placeholder="How is the print, cotton feel & fit?" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm bg-white"></textarea>
                        <button type="submit" class="w-full py-2.5 rounded-lg bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider transition">
                            Submit Review
                        </button>
                    </form>
                </div>
            </section>
        @endmodule

        {{-- You May Also Like --}}
        @if ($related->isNotEmpty())
            <section class="pt-8 border-t border-neutral-200 space-y-6">
                <h2 class="font-headline font-black text-2xl uppercase">You May Also Like</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($related as $rel)
                        <x-product-card :product="$rel" aspect="aspect-[3/4]" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Size Guide Modal --}}
        @module('pdp_size_guide')
            <div x-show="sizeModal" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
                <div @click.away="sizeModal = false" class="bg-white rounded-2xl max-w-lg w-full p-6 space-y-5 shadow-2xl">
                    <div class="flex items-center justify-between border-b border-neutral-200 pb-3">
                        <h3 class="font-headline font-black text-lg uppercase">Official Zapitees Size Guide (Inches)</h3>
                        <button type="button" @click="sizeModal = false" class="text-2xl leading-none text-neutral-400 hover:text-black">&times;</button>
                    </div>

                    <div class="space-y-4 text-xs">
                        <div>
                            <h4 class="font-bold text-[var(--zp-maroon)] uppercase mb-2">Oversized Unisex T-Shirt</h4>
                            <table class="w-full border border-neutral-200 text-center">
                                <thead class="bg-black text-white">
                                    <tr><th class="py-1.5">Size</th><th>Chest (in)</th><th>Length (in)</th></tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    @foreach ($sizeCharts['oversized'] as $sc)
                                        <tr><td class="py-1.5 font-bold">{{ $sc->size }}</td><td>{{ $sc->chest_in }}</td><td>{{ $sc->length_in }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div>
                            <h4 class="font-bold text-black uppercase mb-2">Regular Fit T-Shirt</h4>
                            <table class="w-full border border-neutral-200 text-center">
                                <thead class="bg-neutral-800 text-white">
                                    <tr><th class="py-1.5">Size</th><th>Chest (in)</th><th>Length (in)</th></tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200">
                                    @foreach ($sizeCharts['regular'] as $sc)
                                        <tr><td class="py-1.5 font-bold">{{ $sc->size }}</td><td>{{ $sc->chest_in }}</td><td>{{ $sc->length_in }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endmodule
    </div>
</x-layouts.storefront>
