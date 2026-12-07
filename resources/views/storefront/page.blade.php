<x-layouts.storefront :title="$page->meta_title ?: $page->title" :compactFooter="true">
    <div class="max-w-4xl mx-auto px-4 md:px-6 py-12">
        <nav class="text-xs text-neutral-500 mb-6 flex items-center gap-2">
            <a href="{{ route('home') }}" class="hover:text-black">Home</a>
            <span>/</span>
            <span class="text-black font-semibold">{{ $page->title }}</span>
        </nav>

        <article class="bg-white rounded-2xl border border-neutral-200 p-7 md:p-10 shadow-sm prose max-w-none">
            <h1 class="font-headline font-black text-3xl uppercase text-black mb-6">{{ $page->title }}</h1>
            {!! $page->content_html !!}
        </article>
    </div>
</x-layouts.storefront>
