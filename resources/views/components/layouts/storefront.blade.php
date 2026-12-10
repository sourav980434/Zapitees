@props([
    'title' => null,
    'description' => null,
    'compactFooter' => false,
    'announcements' => [],
])
@php
    $brandName = zp_setting('brand.name', 'ZAPITEES');
    $brandTagline = zp_setting('brand.tagline', 'TELL YOUR STORY');
    $pageTitle = $title ? "{$title} — {$brandName}" : "{$brandName} — {$brandTagline} | Kolkata Graphic Streetwear";
    $pageDesc = $description ?? 'Bold Bengali & Kolkata culture oversized and regular cotton graphic T-shirts. Free pan-India shipping & easy 7-day exchanges.';
    $publicFlags = zp_modules()->publicFlags();

    $cartSession = session('zapitees_cart', []);
    $initialCartQty = array_sum(array_column($cartSession, 'qty'));
    $initialWishlist = session('zapitees_wishlist', []);

    if (empty($announcements)) {
        $hasDbAnnouncements = \App\Models\Banner::query()->where('slot', 'announcement')->exists();
        if ($hasDbAnnouncements) {
            $announcements = \App\Models\Banner::query()
                ->where('slot', 'announcement')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['eyebrow', 'title_main', 'cta_url'])
                ->all();
        } else {
            $announcements = [
                ['title_main' => 'FREE SHIPPING ACROSS INDIA • COD AVAILABLE UP TO RS. 3,000'],
                ['title_main' => 'TELL YOUR STORY — KOLKATA & STREETWEAR TEES DISPATCHED IN 72 HOURS'],
                ['title_main' => '100% PURE COMBED COTTON • 7-DAY EASY EXCHANGE & RETURN'],
            ];
        }
    }

    $resolveAnnouncementIcon = static function (?string $explicitIcon, string $text): string {
        $clean = trim((string) $explicitIcon);
        if ($clean !== '' && preg_match('/^[a-z0-9_]+$/', $clean)) {
            return $clean;
        }
        $lower = strtolower($text);

        return match (true) {
            str_contains($lower, 'shipping') || str_contains($lower, 'cod') || str_contains($lower, 'dispatch') => 'local_shipping',
            str_contains($lower, 'cotton') || str_contains($lower, 'gsm') || str_contains($lower, 'pure') => 'verified',
            str_contains($lower, 'exchange') || str_contains($lower, 'return') => 'sync_alt',
            str_contains($lower, 'off') || str_contains($lower, 'sale') || str_contains($lower, 'discount') || str_contains($lower, 'drop') => 'local_offer',
            default => 'bolt',
        };
    };

    $tickerItems = collect($announcements)
        ->map(static function ($item) use ($resolveAnnouncementIcon): ?array {
            $text = is_string($item)
                ? trim($item)
                : trim((string) (is_array($item) ? ($item['title_main'] ?? $item['text'] ?? '') : ($item->title_main ?? '')));
            if ($text === '') {
                return null;
            }
            $iconRaw = is_array($item) ? ($item['eyebrow'] ?? $item['icon'] ?? null) : (is_object($item) ? ($item->eyebrow ?? null) : null);
            $url = is_array($item) ? ($item['cta_url'] ?? $item['url'] ?? null) : (is_object($item) ? ($item->cta_url ?? null) : null);

            return [
                'text' => $text,
                'icon' => $resolveAnnouncementIcon($iconRaw, $text),
                'url' => filled($url) ? (string) $url : null,
            ];
        })
        ->filter()
        ->values()
        ->all();

    $halfRepeatCount = match (count($tickerItems)) {
        0 => 0,
        1 => 4,
        2 => 3,
        default => 2,
    };
    $tickerHalf = [];
    for ($r = 0; $r < $halfRepeatCount; $r++) {
        foreach ($tickerItems as $ti) {
            $tickerHalf[] = $ti;
        }
    }
    $tickerDurationSec = max(32, count($tickerHalf) * 10);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">

    @if (! empty($publicFlags['gsc_meta']))
        <meta name="google-site-verification" content="{{ $publicFlags['gsc_meta'] }}">
    @endif

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('media/brand/zapitees-icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('media/brand/zapitees-icon-180.png') }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDesc }}">
    <meta property="og:image" content="{{ asset('media/brand/zapitees-icon-512.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800;900&family=Public+Sans:wght@500;600;700&family=Satisfy&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --zp-black: {{ zp_setting('theme.primary_container', '#000000') }};
            --zp-maroon: {{ zp_setting('theme.brand_maroon', '#840000') }};
            --zp-crimson: {{ zp_setting('theme.brand_crimson', '#BD0000') }};
            --zp-red: {{ zp_setting('theme.accent_red', '#FF0000') }};
            --zp-surface: {{ zp_setting('theme.surface_low', '#F5F5F5') }};
            --zp-studio: {{ zp_setting('theme.dark_studio', '#080808') }};
            --zp-footer: {{ zp_setting('theme.footer_bg', '#000000') }};
            --zp-success: {{ zp_setting('theme.success_color', '#15803D') }};
        }
    </style>

    @if (! empty($publicFlags['ga4_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $publicFlags['ga4_id'] }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ $publicFlags['ga4_id'] }}');
        </script>
    @endif

    @if (! empty($publicFlags['meta_pixel_id']))
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
            n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '{{ $publicFlags['meta_pixel_id'] }}'); fbq('track', 'PageView');
        </script>
    @endif
</head>
<body class="bg-white text-neutral-900 antialiased selection:bg-[var(--zp-maroon)] selection:text-white"
      x-data="{ mobileMenu: false, searchOpen: false }"
      x-init="window.ZapiteesStore && window.ZapiteesStore.init({{ $initialCartQty }}, {{ json_encode(array_values($initialWishlist)) }})">

    {{-- 1. Full-Width Continuous Announcement Marquee --}}
    @module('section_announcement_bar')
        @if (! empty($tickerHalf))
            <div class="announcement-marquee-viewport w-full text-white text-[11px] md:text-xs font-semibold tracking-wider py-2 select-none"
                 style="background: linear-gradient(90deg, var(--zp-black) 0%, var(--zp-maroon) 50%, var(--zp-black) 100%); --announcement-duration: {{ $tickerDurationSec }}s;">
                <div class="announcement-marquee-track">
                    @foreach ([$tickerHalf, $tickerHalf] as $passIdx => $passItems)
                        <div class="flex items-center shrink-0" @if ($passIdx === 1) aria-hidden="true" @endif>
                            @foreach ($passItems as $tickerItem)
                                @if ($tickerItem['url'])
                                    <a href="{{ $tickerItem['url'] }}" class="inline-flex items-center gap-2 whitespace-nowrap hover:underline underline-offset-4">
                                        <span class="material-symbols-outlined text-[15px] text-[var(--zp-red)] shrink-0">{{ $tickerItem['icon'] }}</span>
                                        <span>{{ $tickerItem['text'] }}</span>
                                    </a>
                                @else
                                    <span class="inline-flex items-center gap-2 whitespace-nowrap">
                                        <span class="material-symbols-outlined text-[15px] text-[var(--zp-red)] shrink-0">{{ $tickerItem['icon'] }}</span>
                                        <span>{{ $tickerItem['text'] }}</span>
                                    </span>
                                @endif
                                <span aria-hidden="true" class="mx-6 text-[var(--zp-red)] font-black tracking-widest opacity-85 shrink-0">||</span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endmodule

    {{-- 2. Sticky Header --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-neutral-200 shadow-sm">
        <div class="max-w-[1440px] mx-auto px-5 md:px-10 h-16 md:h-[72px] flex items-center justify-between gap-4">
            {{-- Mobile Hamburger + Desktop Nav --}}
            <div class="flex items-center gap-2 lg:flex-1">
                <button type="button" @click="mobileMenu = !mobileMenu" aria-label="Toggle Menu"
                        class="lg:hidden p-2 -ml-2 rounded-lg text-neutral-800 hover:bg-neutral-100">
                    <span class="material-symbols-outlined text-2xl" x-text="mobileMenu ? 'close' : 'menu'">menu</span>
                </button>

                <nav class="hidden lg:flex items-center gap-5 text-[13px] font-semibold tracking-wide text-neutral-800">
                    <a href="{{ route('home') }}" class="py-1 border-b-2 transition {{ request()->routeIs('home') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">Home</a>
                    <a href="{{ route('shop') }}" class="py-1 border-b-2 transition {{ request()->routeIs('shop') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">All T-Shirts</a>
                    <a href="{{ route('collection.show', 'oversized-tees') }}" class="py-1 border-b-2 transition {{ request()->is('collections/oversized-tees') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">Oversized</a>
                    <a href="{{ route('collection.show', 'regular-fit-tees') }}" class="py-1 border-b-2 transition {{ request()->is('collections/regular-fit-tees') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">Regular Fit</a>
                    <a href="{{ route('collection.show', 'bengali-kolkata-editions') }}" class="py-1 border-b-2 transition {{ request()->is('collections/bengali-kolkata-editions') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">Kolkata Edit</a>
                    <a href="{{ route('collection.show', 'for-her') }}" class="py-1 border-b-2 transition {{ request()->is('collections/for-her') ? 'border-[var(--zp-maroon)] text-[var(--zp-maroon)] font-bold' : 'border-transparent hover:text-[var(--zp-crimson)]' }}">For Her</a>
                </nav>
            </div>

            {{-- Center Brand Mark --}}
            <a href="{{ route('home') }}" class="flex items-center justify-center shrink-0 group py-1">
                <img src="{{ zp_media_url(zp_setting('brand.logo_light', 'media/brand/zapitees-logo-light.webp')) }}"
                     alt="{{ $brandName }} — {{ $brandTagline }}"
                     class="h-11 md:h-12 w-auto object-contain group-hover:scale-[1.03] transition">
                <span class="sr-only">{{ $brandName }} — {{ $brandTagline }}</span>
            </a>

            {{-- Right Icons --}}
            <div class="flex items-center justify-end gap-1.5 sm:gap-2.5 lg:flex-1">
                <button type="button" @click="searchOpen = !searchOpen" aria-label="Search catalog"
                        class="p-2 rounded-full hover:bg-neutral-100 text-neutral-800 transition">
                    <span class="material-symbols-outlined text-[22px]">search</span>
                </button>

                @module('guest_tracking')
                    <a href="{{ route('track_order') }}" title="Track Order"
                       class="hidden sm:inline-flex p-2 rounded-full hover:bg-neutral-100 text-neutral-800 transition">
                        <span class="material-symbols-outlined text-[22px]">local_shipping</span>
                    </a>
                @endmodule

                <a href="{{ route('account') }}" title="My Account"
                   class="p-2 rounded-full hover:bg-neutral-100 text-neutral-800 transition">
                    <span class="material-symbols-outlined text-[22px]">person</span>
                </a>

                @module('wishlist')
                    <a href="{{ route('account') }}#wishlist" title="Wishlist"
                       class="relative p-2 rounded-full hover:bg-neutral-100 text-neutral-800 transition">
                        <span class="material-symbols-outlined text-[22px]">favorite</span>
                        <span data-wishlist-badge
                              class="{{ count($initialWishlist) ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[var(--zp-crimson)] text-white text-[10px] font-bold flex items-center justify-center">
                            {{ count($initialWishlist) }}
                        </span>
                    </a>
                @endmodule

                <a href="{{ route('cart') }}" title="Shopping Bag"
                   class="relative p-2 rounded-full hover:bg-neutral-100 text-neutral-900 transition">
                    <span class="material-symbols-outlined text-[22px]">shopping_bag</span>
                    <span data-cart-badge
                          class="{{ $initialCartQty > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-[var(--zp-red)] text-white text-[10px] font-bold flex items-center justify-center">
                        {{ $initialCartQty }}
                    </span>
                </a>
            </div>
        </div>

        {{-- Expandable Search Bar --}}
        <div x-show="searchOpen" x-cloak x-transition class="border-t border-neutral-100 bg-neutral-50 px-4 py-3">
            <form action="{{ route('search') }}" method="GET" class="max-w-2xl mx-auto flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search Bong Connection, Oversized, Baul, Samurai Panda..."
                       class="flex-1 rounded-full border border-neutral-300 px-4 py-2 text-sm focus:outline-none focus:border-[var(--zp-maroon)]">
                <button type="submit" class="px-5 py-2 rounded-full bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider transition">
                    Search
                </button>
            </form>
        </div>

        {{-- Mobile Hamburger Drawer --}}
        <div x-show="mobileMenu" x-cloak x-transition class="lg:hidden border-t border-neutral-200 bg-white px-4 py-4 space-y-2 shadow-lg">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">Home</a>
            <a href="{{ route('shop') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">All T-Shirts</a>
            <a href="{{ route('collection.show', 'oversized-tees') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">Oversized Streetwear</a>
            <a href="{{ route('collection.show', 'regular-fit-tees') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">Regular Fit Classics</a>
            <a href="{{ route('collection.show', 'bengali-kolkata-editions') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">Kolkata &amp; Bengali Edit</a>
            <a href="{{ route('collection.show', 'for-her') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm hover:bg-neutral-100">For Her</a>
            @module('guest_tracking')
                <a href="{{ route('track_order') }}" class="block px-3 py-2 rounded-lg font-semibold text-sm text-[var(--zp-maroon)] hover:bg-neutral-100">Track Order</a>
            @endmodule
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    {{-- Global Bottom Toast (#global-cart-toast) --}}
    <div id="global-cart-toast"
         class="is-hidden fixed bottom-6 left-1/2 z-50 bg-black text-white px-5 py-3 rounded-full shadow-2xl border border-[var(--zp-maroon)] flex items-center gap-4 text-sm font-medium">
        <span class="material-symbols-outlined text-[var(--zp-red)] text-lg">check_circle</span>
        <span data-toast-msg>Added to cart</span>
        <a data-toast-link href="{{ route('cart') }}" class="underline font-bold text-white hover:text-[#FF8080]">View cart</a>
    </div>

    {{-- Optional WhatsApp Click-to-Chat Floating Button --}}
    @if (zp_module('whatsapp_api') && zp_module_config('whatsapp_api', 'driver', 'click_to_chat') === 'click_to_chat')
        <a href="{{ zp_drivers()->whatsapp()->buildOrderChatUrl('Hi Zapitees! I need help choosing a T-shirt.') }}"
           target="_blank" rel="noopener" title="Chat on WhatsApp"
           class="fixed bottom-5 right-5 z-40 w-12 h-12 rounded-full bg-[#15803D] text-white shadow-xl flex items-center justify-center hover:scale-110 transition">
            <span class="material-symbols-outlined">chat</span>
        </a>
    @endif

    {{-- Jet Black Footer --}}
    <footer class="bg-[var(--zp-footer)] text-white {{ $compactFooter ? 'py-8' : 'pt-24 pb-10' }}">
        <div class="max-w-[1440px] mx-auto px-5 md:px-10">
            @if (! $compactFooter)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-10 pb-12 border-b border-white/10">
                    <div class="lg:col-span-2 space-y-4">
                        <div class="flex items-center gap-3">
                            <img src="{{ zp_media_url(zp_setting('brand.logo_dark', 'media/brand/zapitees-logo-dark.webp')) }}"
                                 alt="{{ $brandName }} — {{ $brandTagline }}"
                                 class="h-12 md:h-14 w-auto object-contain">
                        </div>
                        <p class="text-sm text-neutral-400 max-w-sm leading-relaxed">
                            {{ $brandTagline }} — Kolkata-born streetwear blending Bengali heritage, pop art, and 100% breathable cotton comfort.
                        </p>
                        <div class="text-xs text-neutral-400 space-y-1">
                            <div>{{ zp_setting('brand.address', 'Narayan Apartment, Santoshpur, Bidhannagar, Kolkata') }}</div>
                            <div>Support: {{ zp_setting('brand.email', 'helpdesk@zapitees.com') }} &bull; {{ zp_setting('brand.phone', '+91 98043 49061') }}</div>
                        </div>
                    </div>

                    <div class="space-y-3 text-sm">
                        <h4 class="font-headline font-bold uppercase tracking-wider text-xs text-[var(--zp-red)]">Quick Links</h4>
                        <ul class="space-y-2 text-neutral-300">
                            <li><a href="{{ route('home') }}" class="hover:text-white">Home</a></li>
                            <li><a href="{{ route('shop') }}" class="hover:text-white">Shop All Tees</a></li>
                            <li><a href="{{ route('page.show', 'about') }}" class="hover:text-white">About Us</a></li>
                            <li><a href="{{ route('page.show', 'contact') }}" class="hover:text-white">Contact Support</a></li>
                        </ul>
                    </div>

                    <div class="space-y-3 text-sm">
                        <h4 class="font-headline font-bold uppercase tracking-wider text-xs text-[var(--zp-red)]">Collections</h4>
                        <ul class="space-y-2 text-neutral-300">
                            <li><a href="{{ route('collection.show', 'new-arrivals') }}" class="hover:text-white">New Arrivals</a></li>
                            <li><a href="{{ route('collection.show', 'oversized-tees') }}" class="hover:text-white">Oversized Drops</a></li>
                            <li><a href="{{ route('collection.show', 'bengali-kolkata-editions') }}" class="hover:text-white">Kolkata &amp; Bengali</a></li>
                            <li><a href="{{ route('collection.show', 'for-her') }}" class="hover:text-white">For Her</a></li>
                        </ul>
                    </div>

                    <div class="space-y-3 text-sm">
                        <h4 class="font-headline font-bold uppercase tracking-wider text-xs text-[var(--zp-red)]">Customer Care</h4>
                        <ul class="space-y-2 text-neutral-300">
                            @module('guest_tracking')
                                <li><a href="{{ route('track_order') }}" class="hover:text-white">Track Order</a></li>
                            @endmodule
                            <li><a href="{{ route('account') }}" class="hover:text-white">Account &amp; Returns</a></li>
                            <li><a href="{{ route('page.show', 'shipping-policy') }}" class="hover:text-white">Shipping Policy</a></li>
                            <li><a href="{{ route('page.show', 'refund-policy') }}" class="hover:text-white">Refund &amp; Exchange</a></li>
                            <li><a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-white">Privacy Policy</a></li>
                            <li><a href="{{ route('page.show', 'terms-conditions') }}" class="hover:text-white">Terms &amp; Conditions</a></li>
                        </ul>
                    </div>
                </div>
            @endif

            <div class="{{ $compactFooter ? '' : 'pt-8' }} flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-neutral-400">
                <div class="flex items-center gap-3">
                    @if ($compactFooter)
                        <img src="{{ zp_media_url(zp_setting('brand.logo_dark', 'media/brand/zapitees-logo-dark.webp')) }}"
                             alt="{{ $brandName }}"
                             class="h-8 w-auto object-contain">
                    @endif
                    <span>&copy; {{ date('Y') }} {{ $brandName }}. All rights reserved.</span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ zp_setting('brand.instagram', 'https://www.instagram.com/zapitees/') }}" target="_blank" rel="noopener" class="hover:text-white">Instagram</a>
                    <a href="{{ zp_setting('brand.facebook', 'https://www.facebook.com/zapitees') }}" target="_blank" rel="noopener" class="hover:text-white">Facebook</a>
                    <a href="{{ route('page.show', 'terms-conditions') }}" class="hover:text-white">Terms</a>
                    <a href="{{ route('page.show', 'privacy-policy') }}" class="hover:text-white">Privacy</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
