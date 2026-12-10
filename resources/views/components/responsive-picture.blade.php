@props([
    'image' => null,
    'alt' => 'Zapitees T-Shirt',
    'sizes' => '(max-width: 768px) 50vw, 25vw',
    'class' => 'w-full h-full object-cover',
    'priority' => false,
])
@if ($image)
    @php
        $avifSet = collect([
            $image->avif_320 ? zp_media_url($image->avif_320).' 320w' : null,
            $image->avif_640 ? zp_media_url($image->avif_640).' 640w' : null,
            $image->avif_1080 ? zp_media_url($image->avif_1080).' 1080w' : null,
            $image->avif_1600 ? zp_media_url($image->avif_1600).' 1600w' : null,
        ])->filter()->implode(', ');

        $webpSet = collect([
            $image->webp_320 ? zp_media_url($image->webp_320).' 320w' : null,
            $image->webp_640 ? zp_media_url($image->webp_640).' 640w' : null,
            $image->webp_1080 ? zp_media_url($image->webp_1080).' 1080w' : null,
            $image->webp_1600 ? zp_media_url($image->webp_1600).' 1600w' : null,
        ])->filter()->implode(', ');

        $fallbackSrc = zp_media_url((string) ($image->webp_640 ?? $image->webp_1080 ?? $image->webp_320));
        $blurStyle = $image->blur_data_uri
            ? "background-image: url('{$image->blur_data_uri}'); background-size: cover; background-position: center;"
            : '';
    @endphp
    <picture class="block w-full h-full">
        @if ($avifSet !== '')
            <source type="image/avif" srcset="{{ $avifSet }}" sizes="{{ $sizes }}">
        @endif
        @if ($webpSet !== '')
            <source type="image/webp" srcset="{{ $webpSet }}" sizes="{{ $sizes }}">
        @endif
        <img src="{{ $fallbackSrc }}"
             alt="{{ $alt }}"
             loading="{{ $priority ? 'eager' : 'lazy' }}"
             decoding="{{ $priority ? 'sync' : 'async' }}"
             @if($priority) fetchpriority="high" @endif
             @if($blurStyle) style="{{ $blurStyle }}" @endif
             class="{{ $class }}">
    </picture>
@else
    <img src="{{ zp_media_url('media/brand/zapitees-icon-512.webp') }}" alt="{{ $alt }}" class="{{ $class }}">
@endif
