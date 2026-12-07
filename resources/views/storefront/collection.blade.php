<x-layouts.storefront :title="$title" :compactFooter="true">
    <div class="max-w-[1440px] mx-auto px-5 md:px-10 py-10 space-y-8">
        {{-- Breadcrumb --}}
        <nav class="text-xs font-medium text-neutral-500 flex items-center gap-2">
            <a href="{{ route('home') }}" class="hover:text-black">Home</a>
            <span>/</span>
            <span class="text-black font-semibold">{{ $title }}</span>
        </nav>

        {{-- Promo Header + 9:16 Portrait Poster --}}
        <div class="rounded-2xl bg-[var(--zp-surface)] border border-neutral-200 p-6 md:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-2 max-w-2xl">
                <span class="inline-block px-3 py-0.5 rounded bg-[var(--zp-maroon)] text-white text-[10px] font-bold tracking-[0.24em] uppercase">
                    {{ $eyebrow }}
                </span>
                <h1 class="font-headline font-black text-3xl md:text-4xl uppercase tracking-tight text-black">
                    {{ $title }}
                </h1>
                <p class="text-sm text-neutral-600">{{ $subtitle }}</p>
            </div>

            @if ($promoPoster)
                <div class="w-28 md:w-36 aspect-[9/16] rounded-xl overflow-hidden shadow-lg border-2 border-[var(--zp-maroon)] shrink-0 relative">
                    <img src="{{ zp_media_url($promoPoster) }}" alt="{{ $title }}" class="w-full h-full object-cover">
                    <div class="absolute inset-x-0 bottom-0 h-1 bg-[var(--zp-crimson)]"></div>
                </div>
            @endif
        </div>

        {{-- Filter & Sort Toolbar --}}
        <div x-data="{ showFilters: true }" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-y border-neutral-200 py-3">
                <div class="flex items-center gap-3">
                    <button type="button" @click="showFilters = !showFilters"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-neutral-300 text-xs font-bold uppercase hover:bg-neutral-100">
                        <span class="material-symbols-outlined text-base">tune</span>
                        Filter
                    </button>
                    <span class="text-xs font-semibold text-neutral-500">{{ $products->total() }} Products</span>
                </div>

                <form method="GET" class="flex items-center gap-2">
                    @if ($searchQuery) <input type="hidden" name="q" value="{{ $searchQuery }}"> @endif
                    @if ($activeFit && $activeFit !== 'All') <input type="hidden" name="fit" value="{{ $activeFit }}"> @endif
                    @if ($activeSize) <input type="hidden" name="size" value="{{ $activeSize }}"> @endif
                    <label for="sort-select" class="text-xs font-semibold text-neutral-600">Sort By:</label>
                    <select id="sort-select" name="sort" onchange="this.form.submit()"
                            class="rounded-lg border border-neutral-300 px-3 py-1.5 text-xs font-semibold bg-white">
                        <option value="relevant" @selected($sort === 'relevant')>Most Relevant</option>
                        <option value="newest" @selected($sort === 'newest')>Newest Drops</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Price: Low to High</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Price: High to Low</option>
                    </select>
                </form>
            </div>

            <div x-show="showFilters" class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach (['All', 'Oversized', 'Regular Fit'] as $fitOpt)
                        @php
                            $isActiveFit = strtolower($activeFit) === strtolower($fitOpt) || ($fitOpt === 'All' && empty($activeFit));
                            $url = request()->fullUrlWithQuery(['fit' => $fitOpt === 'All' ? null : $fitOpt, 'page' => 1]);
                        @endphp
                        <a href="{{ $url }}"
                           class="px-4 py-1.5 rounded-full text-xs font-bold transition {{ $isActiveFit ? 'bg-[var(--zp-maroon)] text-white' : 'bg-neutral-100 text-neutral-700 hover:bg-neutral-200' }}">
                            {{ $fitOpt === 'All' ? 'All Fits' : $fitOpt }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-xs text-neutral-500 font-semibold mr-1">Size:</span>
                    @foreach (['S', 'M', 'L', 'XL', 'XXL'] as $sz)
                        @php
                            $szActive = $activeSize === $sz;
                            $szUrl = request()->fullUrlWithQuery(['size' => $szActive ? null : $sz, 'page' => 1]);
                        @endphp
                        <a href="{{ $szUrl }}"
                           class="px-3 py-1 rounded-md text-xs font-bold border transition {{ $szActive ? 'bg-black text-white border-black' : 'border-neutral-300 text-neutral-700 hover:border-black' }}">
                            {{ $sz }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 4-Column Product Grid --}}
        @if ($products->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 lg:gap-7">
                @foreach ($products as $product)
                    <x-product-card :product="$product" aspect="aspect-[3/4]" />
                @endforeach
            </div>

            <div class="pt-4">
                {{ $products->links() }}
            </div>
        @else
            <div class="text-center py-16 rounded-2xl bg-[var(--zp-surface)] space-y-4">
                <p class="font-headline font-bold text-xl">No matching tees found</p>
                <a href="{{ url()->current() }}" class="inline-block px-6 py-2.5 rounded-full bg-black text-white text-xs font-bold uppercase">
                    Reset Filters
                </a>
            </div>
        @endif
    </div>
</x-layouts.storefront>
