<x-layouts.storefront :announcements="$announcements">
    {{-- 1. SEARCH BAR + 6 CATEGORY ICON TILES --}}
    @module('section_category_tiles')
        <section class="max-w-[1440px] mx-auto px-5 md:px-10 pt-7 pb-6 space-y-6">
            <form action="{{ route('search') }}" method="GET"
                  class="max-w-2xl mx-auto flex items-center rounded-full border border-neutral-300 bg-white shadow-sm p-1.5 focus-within:border-[var(--zp-maroon)]">
                <span class="material-symbols-outlined text-neutral-400 pl-3">search</span>
                <input type="text" name="q" placeholder="Search oversized tees, Kolkata prints, Baul, Durga, anime..."
                       class="flex-1 bg-transparent px-3 py-2 text-sm focus:outline-none">
                <button type="submit"
                        class="px-5 py-2 rounded-full bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider transition">
                    Search
                </button>
            </form>

            @php
                $tiles = [
                    ['label' => 'Oversized', 'icon' => 'checkroom', 'url' => route('collection.show', 'oversized-tees')],
                    ['label' => 'Kolkata Art', 'icon' => 'palette', 'url' => route('collection.show', 'bengali-kolkata-editions')],
                    ['label' => 'Men', 'icon' => 'man', 'url' => route('collection.show', 'man')],
                    ['label' => 'For Her', 'icon' => 'woman', 'url' => route('collection.show', 'for-her')],
                    ['label' => 'Regular Fit', 'icon' => 'apparel', 'url' => route('collection.show', 'regular-fit-tees')],
                    ['label' => 'All Drops', 'icon' => 'local_fire_department', 'url' => route('shop')],
                ];
            @endphp
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-3 max-w-4xl mx-auto">
                @foreach ($tiles as $t)
                    <a href="{{ $t['url'] }}"
                       class="group flex flex-col items-center justify-center gap-2 p-3.5 rounded-xl bg-[var(--zp-surface)] border border-neutral-200/70 hover:bg-[var(--zp-maroon)] hover:border-[var(--zp-maroon)] transition shadow-sm">
                        <span class="material-symbols-outlined text-2xl text-black group-hover:text-white transition">{{ $t['icon'] }}</span>
                        <span class="text-xs font-bold text-neutral-800 group-hover:text-white transition text-center">{{ $t['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endmodule

    {{-- 2. HERO CAROUSEL --}}
    @module('section_hero_slider')
        @if ($heroBanners->isNotEmpty())
            <section class="max-w-[1440px] mx-auto px-5 md:px-10 pb-10"
                     x-data="{
                        active: 0,
                        total: {{ $heroBanners->count() }},
                        paused: false,
                        timer: null,
                        start() { this.timer = setInterval(() => { if (!this.paused) this.next(); }, 4500); },
                        next() { this.active = (this.active + 1) % this.total; },
                        prev() { this.active = (this.active - 1 + this.total) % this.total; }
                     }"
                     x-init="start()"
                     @mouseenter="paused = true"
                     @mouseleave="paused = false">
                <div class="relative rounded-2xl overflow-hidden shadow-xl"
                     style="background: linear-gradient(125deg, var(--zp-black) 0%, #3a0000 52%, var(--zp-maroon) 100%);">
                    <div class="absolute inset-0 flex items-center justify-center pointer-events-none select-none overflow-hidden">
                        <span class="font-headline font-black text-5xl md:text-8xl tracking-tight text-white/[0.06] whitespace-nowrap">
                            TELL YOUR STORY. ZAPITEES.
                        </span>
                    </div>

                    <div class="hero-track" :style="`transform: translateX(-${active * 100}%)`">
                        @foreach ($heroBanners as $idx => $banner)
                            <div class="w-full shrink-0 grid grid-cols-1 md:grid-cols-12 items-center gap-6 p-7 md:p-12 min-h-[380px] md:min-h-[450px] relative z-10">
                                <div class="md:col-span-7 text-white space-y-4">
                                    @if ($banner->eyebrow)
                                        <p class="text-[11px] tracking-[0.28em] uppercase font-bold text-white/75">{{ $banner->eyebrow }}</p>
                                    @endif
                                    <div>
                                        <h1 class="font-headline font-black text-4xl sm:text-5xl md:text-6xl uppercase tracking-tight leading-none">
                                            {{ $banner->title_main }}
                                        </h1>
                                        @if ($banner->title_script)
                                            <div class="font-script text-4xl sm:text-5xl text-[#FF4D4D] -mt-1 md:-mt-2 drop-shadow">
                                                {{ $banner->title_script }}
                                            </div>
                                        @endif
                                    </div>
                                    @if ($banner->subtitle)
                                        <p class="text-sm md:text-base text-white/85 max-w-lg leading-relaxed">
                                            {{ $banner->subtitle }}
                                        </p>
                                    @endif
                                    @if ($banner->cta_text)
                                        <div class="pt-2">
                                            <a href="{{ $banner->cta_url ?: route('shop') }}"
                                               class="inline-flex items-center gap-2 px-7 py-3 rounded-full border-2 border-white text-white font-bold text-sm hover:bg-white hover:text-black transition">
                                                <span>{{ $banner->cta_text }}</span>
                                                <span class="material-symbols-outlined text-base">arrow_forward</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                <div class="md:col-span-5 flex justify-center">
                                    <div class="w-56 sm:w-64 md:w-72 aspect-[3/4] rounded-2xl overflow-hidden border-2 border-white/15 shadow-2xl bg-black/40">
                                        @if ($banner->desktop_image)
                                            <img src="{{ zp_media_url($banner->desktop_image) }}"
                                                 alt="{{ $banner->title_main }}"
                                                 loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                                                 class="w-full h-full object-cover">
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if ($heroBanners->count() > 1)
                        <button type="button" @click="prev()" aria-label="Previous slide"
                                class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/70 backdrop-blur border border-white/25 text-white flex items-center justify-center transition">
                            <span class="material-symbols-outlined">chevron_left</span>
                        </button>
                        <button type="button" @click="next()" aria-label="Next slide"
                                class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-black/40 hover:bg-black/70 backdrop-blur border border-white/25 text-white flex items-center justify-center transition">
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button>

                        <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2">
                            @foreach ($heroBanners as $idx => $b)
                                <button type="button" @click="active = {{ $idx }}" aria-label="Slide {{ $idx + 1 }}"
                                        :class="active === {{ $idx }} ? 'w-6 bg-white' : 'w-2.5 bg-white/40'"
                                        class="h-2.5 rounded-full transition-all"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif
    @endmodule

    {{-- 3. TRUST BAND (DEEP BLOOD MAROON) --}}
    @module('section_trust_band')
        <section class="w-full bg-[var(--zp-maroon)] py-7 border-y border-black/15">
            <div class="max-w-[1440px] mx-auto px-5 md:px-10 grid grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ([
                    ['icon' => 'verified', 'title' => '100% Pure Cotton', 'sub' => 'Breathable heavyweight fabric'],
                    ['icon' => 'brush', 'title' => 'Kolkata Studio Prints', 'sub' => 'Crisp fade-proof artwork'],
                    ['icon' => 'local_shipping', 'title' => 'Free India Shipping', 'sub' => '72h dispatch • COD up to ₹3,000'],
                    ['icon' => 'swap_horiz', 'title' => '7-Day Exchange', 'sub' => 'First size exchange is free'],
                ] as $tb)
                    <div class="bg-white rounded-xl p-4 flex items-center gap-3 shadow-sm">
                        <div class="w-10 h-10 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-xl">{{ $tb['icon'] }}</span>
                        </div>
                        <div>
                            <div class="font-headline font-bold text-sm text-black leading-tight">{{ $tb['title'] }}</div>
                            <div class="text-xs text-neutral-500">{{ $tb['sub'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endmodule

    {{-- 4. DARK STUDIO HANGING T-SHIRT RACK --}}
    @module('section_hanging_rack')
        @if ($rackItems->isNotEmpty())
            <section class="dark-studio-wall relative py-14 md:py-18 overflow-hidden text-white"
                     x-data="{
                        defaultCaption: 'Hover any tee on the studio rail to preview',
                        caption: 'Hover any tee on the studio rail to preview'
                     }">
                {{-- 4 Ceiling Spotlight Cones --}}
                <div class="max-w-7xl mx-auto grid grid-cols-4 gap-4 px-6 pointer-events-none">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="flex flex-col items-center">
                            <div class="w-8 h-2.5 bg-neutral-700 rounded-b-full border-t border-white/30"></div>
                            <div class="w-40 h-44 spotlight-beam -mt-1"></div>
                        </div>
                    @endfor
                </div>

                <div class="max-w-7xl mx-auto px-4 md:px-6 text-center -mt-32 relative z-10 mb-8 space-y-2">
                    <p class="text-[11px] tracking-[0.3em] uppercase text-[#FF4D4D] font-bold">CURATED STUDIO RACK</p>
                    <h2 class="font-headline font-black text-3xl md:text-5xl uppercase tracking-tight">
                        Fresh Off The <span class="font-script text-[#FF4D4D] lowercase font-normal">Hanger</span>
                    </h2>
                </div>

                {{-- Chrome Rail Bar --}}
                <div class="w-full h-1.5 bg-gradient-to-b from-zinc-200 via-zinc-400 to-zinc-700 shadow-lg relative z-10"></div>

                {{-- Infinite Marquee of Real Transparent Zapitees T-Shirt Cutouts --}}
                <div class="rack-marquee-viewport py-6">
                    <div class="rack-marquee-track gap-6 px-4">
                        @foreach ([$rackItems, $rackItems] as $pass)
                            @foreach ($pass as $rIdx => $rackItem)
                                @php
                                    $linked = $rackItem->product;
                                    $rackHref = $linked ? route('product.show', $linked->slug) : route('shop');
                                    $rackCaption = $linked
                                        ? ($linked->title . ' — ₹' . number_format((float) $linked->sale_price, 0))
                                        : $rackItem->title;
                                    $rackTag = $linked
                                        ? ('₹' . number_format((float) $linked->sale_price, 0))
                                        : 'STUDIO PICK';
                                @endphp
                                <a href="{{ $rackHref }}"
                                   @mouseenter="caption = {{ json_encode($rackCaption) }}"
                                   @mouseleave="caption = defaultCaption"
                                   class="rack-item w-48 sm:w-56 shrink-0 flex flex-col items-center group">
                                    {{-- Chrome hook + gold hanger stem --}}
                                    <div class="w-3 h-3 rounded-full border-2 border-zinc-300 -mt-9 bg-transparent"></div>
                                    <div class="w-0.5 h-4 bg-gradient-to-b from-zinc-300 to-[#E5A93C]"></div>

                                    <div class="relative z-10 w-44 sm:w-52 aspect-[3/4] flex items-start justify-center drop-shadow-[0_18px_28px_rgba(0,0,0,0.85)]">
                                        <picture class="w-full h-full flex items-start justify-center">
                                            @if ($rackItem->rack_image_avif)
                                                <source type="image/avif" srcset="{{ zp_media_url($rackItem->rack_image_avif) }}">
                                            @endif
                                            <img src="{{ zp_media_url($rackItem->rack_image_webp) }}"
                                                 alt="{{ $rackItem->title }}"
                                                 loading="lazy"
                                                 class="max-w-full max-h-full object-contain">
                                        </picture>
                                    </div>

                                    <span class="mt-2 px-2.5 py-1 rounded bg-white text-black text-[11px] font-black shadow-md {{ $rIdx % 2 === 0 ? '-rotate-6' : 'rotate-6' }} group-hover:bg-[var(--zp-crimson)] group-hover:text-white transition">
                                        {{ $rackTag }}
                                    </span>
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <div class="max-w-3xl mx-auto px-4 text-center space-y-5 relative z-10 mt-2">
                    <p class="text-sm text-white/80 min-h-[1.5rem] transition-opacity duration-200 font-medium" x-text="caption"></p>
                    <a href="{{ route('shop') }}"
                       class="rack-cta-glow inline-flex items-center gap-2 px-8 py-3.5 rounded-full bg-white text-black font-bold text-sm uppercase tracking-wider">
                        Shop the Collection
                        <span class="material-symbols-outlined text-base">arrow_forward</span>
                    </a>
                </div>
            </section>
        @endif
    @endmodule

    {{-- 5. 3D COVERFLOW FEATURED COLLECTIONS --}}
    @module('section_coverflow')
        @if ($coverflowCollections->isNotEmpty())
            <section class="max-w-[1440px] mx-auto px-5 md:px-10 py-16">
                <div class="text-center space-y-2 mb-8">
                    <p class="text-[11px] tracking-[0.28em] uppercase font-bold text-neutral-500">EXPLORE OUR</p>
                    <h2 class="font-headline font-black text-2xl md:text-4xl uppercase tracking-tight">
                        FEATURED <span class="px-3 py-0.5 rounded bg-[var(--zp-maroon)] text-white">COLLECTIONS</span>
                    </h2>
                    <p class="text-sm text-neutral-500">Curated drops built around Kolkata stories, fits, and bold artwork.</p>
                </div>

                @php
                    $cfData = $coverflowCollections->map(fn ($c) => [
                        'id' => $c->id,
                        'name' => $c->name,
                        'count' => $c->products_count,
                        'url' => route('collection.show', $c->slug),
                        'image' => $c->banner_image_path ? zp_media_url($c->banner_image_path) : zp_media_url('media/brand/zapitees-icon-512.webp'),
                    ])->values();
                @endphp

                <div x-data="{
                        items: {{ json_encode($cfData) }},
                        active: 0,
                        offset(i) {
                            const n = this.items.length;
                            let d = i - this.active;
                            if (d > n / 2) d -= n;
                            if (d < -n / 2) d += n;
                            return d;
                        },
                        cardStyle(i) {
                            const d = this.offset(i);
                            const abs = Math.abs(d);
                            const scale = abs === 0 ? 1 : (abs === 1 ? 0.86 : 0.72);
                            const opacity = abs === 0 ? 1 : (abs === 1 ? 0.9 : 0.62);
                            const z = 30 - abs * 10;
                            return `transform: translateX(${d * 170}px) translateZ(${-abs * 110}px) rotateY(${d * -18}deg) scale(${scale}); opacity: ${opacity}; z-index: ${z};`;
                        }
                    }"
                     class="relative">
                    <div class="perspective-stage relative h-[380px] flex items-center justify-center overflow-hidden">
                        <template x-for="(item, i) in items" :key="item.id">
                            <div :style="cardStyle(i)"
                                 @click="if (i === active) { window.location = item.url } else { active = i }"
                                 class="coverflow-item absolute w-60 sm:w-64 h-[340px] rounded-2xl overflow-hidden border-2 border-white shadow-2xl cursor-pointer select-none bg-black">
                                <img :src="item.image" :alt="item.name" class="w-full h-full object-cover">
                                <div class="absolute inset-x-0 bottom-0 p-5 text-white"
                                     style="background: linear-gradient(to top, rgba(0,0,0,0.92) 0%, rgba(132,0,0,0.72) 55%, transparent 100%);">
                                    <h3 class="font-headline font-black text-lg uppercase leading-tight" x-text="item.name"></h3>
                                    <p class="text-xs text-white/80 mb-3" x-text="`${item.count} Products`"></p>
                                    <span class="inline-block px-4 py-1 rounded-full bg-white text-black text-xs font-bold uppercase tracking-wide">
                                        Shop Now
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex items-center justify-center gap-4 mt-4">
                        <button type="button" @click="active = (active - 1 + items.length) % items.length" aria-label="Previous collection"
                                class="w-9 h-9 rounded-full border border-neutral-300 flex items-center justify-center hover:bg-black hover:text-white transition">
                            <span class="material-symbols-outlined text-lg">chevron_left</span>
                        </button>
                        <div class="flex items-center gap-1.5">
                            <template x-for="(item, i) in items" :key="'dot-' + item.id">
                                <button type="button" @click="active = i" :aria-label="item.name"
                                        :class="active === i ? 'w-6 bg-[var(--zp-maroon)]' : 'w-2 bg-neutral-300'"
                                        class="h-2 rounded-full transition-all"></button>
                            </template>
                        </div>
                        <button type="button" @click="active = (active + 1) % items.length" aria-label="Next collection"
                                class="w-9 h-9 rounded-full border border-neutral-300 flex items-center justify-center hover:bg-black hover:text-white transition">
                            <span class="material-symbols-outlined text-lg">chevron_right</span>
                        </button>
                    </div>
                </div>
            </section>
        @endif
    @endmodule

    {{-- 6. 6-CARD CURATED STRIP --}}
    @module('section_curated_strip')
        @if ($curatedCollections->isNotEmpty())
            <section class="max-w-[1440px] mx-auto px-5 md:px-10 pb-14">
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-5 lg:gap-6">
                    @foreach ($curatedCollections as $col)
                        <a href="{{ route('collection.show', $col->slug) }}"
                           class="group rounded-xl overflow-hidden border border-neutral-200 bg-white shadow-sm hover:shadow-md transition">
                            <div class="aspect-square bg-[var(--zp-surface)] overflow-hidden">
                                @if ($col->promo_poster_path || $col->banner_image_path)
                                    <img src="{{ zp_media_url($col->promo_poster_path ?: $col->banner_image_path) }}" alt="{{ $col->name }}" loading="lazy"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                @endif
                            </div>
                            <div class="p-2.5 text-center font-headline font-bold text-xs uppercase tracking-wide text-black group-hover:text-[var(--zp-maroon)]">
                                {{ $col->name }}
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endmodule

    {{-- 7. NEW ARRIVALS GRID --}}
    @module('section_new_arrivals')
        <section class="max-w-[1440px] mx-auto px-5 md:px-10 py-14">
            <div class="text-center space-y-2.5 mb-10">
                <span class="inline-block px-3.5 py-1 rounded-full bg-black text-white text-[10px] font-bold tracking-[0.24em] uppercase">
                    JUST DROPPED
                </span>
                <h2 class="font-headline font-black text-3xl md:text-4xl uppercase tracking-tight">
                    NEW <span class="skewed-badge px-3.5 py-0.5 rounded bg-[var(--zp-maroon)] text-white"><span>ARRIVALS</span></span>
                </h2>
                <p class="text-sm text-neutral-500">Fresh graphic tees ready to ship from our Kolkata studio.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-7">
                @foreach ($newArrivals as $product)
                    <x-product-card :product="$product" aspect="aspect-[3/4]" />
                @endforeach
            </div>

            <div class="text-center mt-10">
                <a href="{{ route('shop') }}"
                   class="inline-flex items-center gap-2 px-9 py-3.5 rounded-full bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider shadow-md transition">
                    View All
                    <span class="material-symbols-outlined text-base">arrow_forward</span>
                </a>
            </div>
        </section>
    @endmodule

    {{-- 8. TRY THE LOOK INTERACTIVE LOOKBOOK --}}
    @module('section_try_the_look')
        @if ($lookbookLooks->isNotEmpty())
            @php
                $lookData = $lookbookLooks->map(fn ($l, $k) => [
                    'id' => $l->id,
                    'num' => str_pad((string) ($k + 1), 2, '0', STR_PAD_LEFT),
                    'title' => $l->title,
                    'image' => zp_media_url($l->image_path),
                    'hx' => (float) $l->hotspot_x,
                    'hy' => (float) $l->hotspot_y,
                    'product_name' => $l->product?->title ?? $l->title,
                    'product_price' => $l->product ? number_format((float) $l->product->sale_price, 0) : '',
                    'url' => $l->product ? route('product.show', $l->product->slug) : route('shop'),
                ])->values();
            @endphp
            <section class="py-16 bg-[#F3F1F1] overflow-hidden"
                     x-data="{
                        looks: {{ json_encode($lookData) }},
                        active: 0,
                        playing: true,
                        timer: null,
                        start() { this.timer = setInterval(() => { if (this.playing) this.next(); }, 4000); },
                        next() { this.active = (this.active + 1) % this.looks.length; },
                        prev() { this.active = (this.active - 1 + this.looks.length) % this.looks.length; },
                        relIndex(slotOffset) {
                            const n = this.looks.length;
                            return (this.active + slotOffset + n) % n;
                        }
                     }"
                     x-init="start()">
                <div class="max-w-7xl mx-auto px-4 md:px-6 text-center space-y-2 mb-10">
                    <h2 class="font-headline font-light text-4xl md:text-5xl text-neutral-900">Try the Look.</h2>
                    <p class="text-sm text-neutral-600">Real Zapitees streetwear silhouettes. Tap the pulsing crimson pin to shop the tee.</p>
                </div>

                <div class="max-w-7xl mx-auto px-4 flex items-center justify-center gap-3 md:gap-6 h-[420px]">
                    @foreach ([-2, -1, 0, 1, 2] as $slotOffset)
                        @php
                            $slotClass = match(abs($slotOffset)) {
                                0 => 'is-center w-64 sm:w-72 shrink-0',
                                1 => 'is-near hidden sm:block w-52 shrink-0',
                                default => 'is-outer hidden lg:block w-44 shrink-0',
                            };
                        @endphp
                        <div class="look-card {{ $slotClass }} relative aspect-[3/4] rounded-2xl overflow-hidden shadow-xl bg-black cursor-pointer"
                             @if ($slotOffset !== 0)
                                 @click="active = relIndex({{ $slotOffset }})"
                             @endif>
                            <img :src="looks[relIndex({{ $slotOffset }})].image"
                                 :alt="looks[relIndex({{ $slotOffset }})].title"
                                 class="w-full h-full object-cover">

                            @if ($slotOffset === 0)
                                <a :href="looks[active].url"
                                   :style="`left: ${looks[active].hx}%; top: ${looks[active].hy}%;`"
                                   class="group absolute -translate-x-1/2 -translate-y-1/2 z-30">
                                    <span class="hotspot-pin flex w-7 h-7 rounded-full bg-white border-2 border-[var(--zp-crimson)] items-center justify-center shadow-lg">
                                        <span class="w-2.5 h-2.5 rounded-full bg-[var(--zp-crimson)]"></span>
                                    </span>
                                    <span class="opacity-0 group-hover:opacity-100 transition whitespace-nowrap absolute left-1/2 -translate-x-1/2 -top-11 px-3 py-1.5 rounded-lg bg-black text-white text-xs font-bold shadow-xl pointer-events-none">
                                        Shop ₹<span x-text="looks[active].product_price"></span> &rarr;
                                    </span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Segmented Timeline 01..08 + Controls --}}
                <div class="max-w-4xl mx-auto px-4 mt-8 flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex-1 w-full grid gap-2" :style="`grid-template-columns: repeat(${looks.length}, minmax(0, 1fr))`">
                        <template x-for="(lk, i) in looks" :key="lk.id">
                            <button type="button" @click="active = i" class="text-left group">
                                <div class="h-1 rounded-full transition-colors"
                                     :class="active === i ? 'bg-[var(--zp-crimson)]' : 'bg-black/20 group-hover:bg-black/40'"></div>
                                <div class="mt-1.5 text-[10px] font-bold flex items-center gap-1.5 truncate"
                                     :class="active === i ? 'text-black' : 'text-neutral-400'">
                                    <span x-text="lk.num"></span>
                                    <span x-show="active === i" x-text="lk.title" class="truncate"></span>
                                </div>
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="prev()" aria-label="Previous look"
                                class="w-8 h-8 rounded-full border border-neutral-400 flex items-center justify-center hover:bg-black hover:text-white transition">
                            <span class="material-symbols-outlined text-base">chevron_left</span>
                        </button>
                        <button type="button" @click="playing = !playing" aria-label="Pause or play lookbook"
                                class="w-8 h-8 rounded-full border border-neutral-400 flex items-center justify-center hover:bg-black hover:text-white transition">
                            <span class="material-symbols-outlined text-base" x-text="playing ? 'pause' : 'play_arrow'"></span>
                        </button>
                        <button type="button" @click="next()" aria-label="Next look"
                                class="w-8 h-8 rounded-full border border-neutral-400 flex items-center justify-center hover:bg-black hover:text-white transition">
                            <span class="material-symbols-outlined text-base">chevron_right</span>
                        </button>
                    </div>
                </div>
            </section>
        @endif
    @endmodule

    {{-- 9. GRAPH-GRID CUSTOMER REVIEWS (REAL APPROVED BUYERS ONLY) --}}
    @module('section_reviews')
        <section class="graph-grid py-16 border-t border-neutral-200">
            <div class="max-w-[1440px] mx-auto px-5 md:px-10 space-y-8">
                <div class="text-center space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1 rounded-full bg-black text-white text-xs font-bold">
                        <span class="material-symbols-outlined text-sm text-[#FF4D4D]" style="font-variation-settings:'FILL' 1">verified</span>
                        VERIFIED BUYER REVIEWS
                    </span>
                    <h2 class="font-headline font-black text-2xl md:text-4xl uppercase tracking-tight">
                        Worn Across <span class="text-[var(--zp-maroon)]">India</span>
                    </h2>
                </div>

                @if ($homeReviews->isNotEmpty())
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        @foreach ($homeReviews->take(3) as $rev)
                            <div class="rounded-2xl p-6 text-white shadow-lg flex flex-col justify-between gap-4"
                                 style="background: linear-gradient(145deg, var(--zp-black), var(--zp-maroon));">
                                <div class="space-y-3">
                                    <div class="flex gap-0.5 text-[#FF4D4D]">
                                        @for ($i = 0; $i < $rev->rating; $i++)
                                            <span class="material-symbols-outlined text-base" style="font-variation-settings:'FILL' 1">star</span>
                                        @endfor
                                    </div>
                                    <p class="text-sm text-white/90 leading-relaxed">"{{ $rev->quote }}"</p>
                                </div>
                                <div class="pt-3 border-t border-white/15 flex items-center justify-between text-xs">
                                    <div class="font-bold">{{ $rev->author_name }}</div>
                                    @if ($rev->is_verified_buyer)
                                        <span class="text-emerald-300 font-semibold">Verified Buyer</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="max-w-2xl mx-auto rounded-2xl bg-black text-white p-7 text-center space-y-2 shadow-lg">
                        <p class="text-sm font-semibold">100% Authentic Verified Customer Reviews</p>
                        <p class="text-xs text-white/75">
                            No fake reviews are ever published on Zapitees. Verified buyers can review any product directly on its page once delivered, and approved reviews appear here automatically.
                        </p>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 text-center">
                    <div class="bg-white/90 rounded-xl p-4 border border-neutral-200 font-semibold text-sm">Free Shipping Across India</div>
                    <div class="bg-white/90 rounded-xl p-4 border border-neutral-200 font-semibold text-sm">7-Day Easy Return &amp; Free Size Exchange</div>
                    <div class="bg-white/90 rounded-xl p-4 border border-neutral-200 font-semibold text-sm">Razorpay UPI, Cards &amp; COD Available</div>
                </div>
            </div>
        </section>
    @endmodule

    {{-- 10. NEWSLETTER CARD (OVERLAPPING FOOTER) --}}
    @module('section_newsletter')
        <section class="max-w-5xl mx-auto px-4 md:px-6 relative z-20 translate-y-12">
            <div class="rounded-2xl p-8 md:p-10 text-white shadow-2xl flex flex-col md:flex-row items-center justify-between gap-6"
                 style="background: linear-gradient(125deg, var(--zp-black) 0%, var(--zp-maroon) 100%);"
                 x-data="{
                    email: '',
                    loading: false,
                    async subscribe() {
                        if (!this.email) return;
                        this.loading = true;
                        const r = await fetch('/api/newsletter', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                            body: JSON.stringify({ email: this.email })
                        });
                        const d = await r.json();
                        this.loading = false;
                        window.ZapiteesStore.showToast(d.message || 'Subscribed!', false);
                        if (r.ok) this.email = '';
                    }
                 }">
                <div class="space-y-1.5 text-center md:text-left">
                    <p class="text-[11px] tracking-[0.28em] uppercase text-[#FF8080] font-bold">JOIN THE ZAPITEES DROP CLUB</p>
                    <h3 class="font-headline font-black text-2xl md:text-3xl">Get Early Access to Limited Kolkata Tees</h3>
                </div>
                <form @submit.prevent="subscribe()" class="w-full md:w-auto flex items-center bg-white rounded-full p-1.5 min-w-[280px] sm:min-w-[340px]">
                    <input type="email" x-model="email" required placeholder="Enter your email address"
                           class="flex-1 px-4 py-2 text-sm text-black bg-transparent focus:outline-none">
                    <button type="submit" :disabled="loading" aria-label="Subscribe"
                            class="w-10 h-10 rounded-full bg-black hover:bg-[var(--zp-crimson)] text-white flex items-center justify-center shrink-0 transition">
                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                    </button>
                </form>
            </div>
        </section>
    @endmodule
</x-layouts.storefront>
