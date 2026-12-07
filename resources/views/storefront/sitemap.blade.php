<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ url('/') }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
    <url><loc>{{ route('shop') }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
    @foreach ($collections as $c)
        <url><loc>{{ route('collection.show', $c->slug) }}</loc><lastmod>{{ $c->updated_at->toAtomString() }}</lastmod><priority>0.8</priority></url>
    @endforeach
    @foreach ($products as $p)
        <url><loc>{{ route('product.show', $p->slug) }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod><priority>0.8</priority></url>
    @endforeach
    @foreach ($pages as $pg)
        <url><loc>{{ route('page.show', $pg->slug) }}</loc><lastmod>{{ $pg->updated_at->toAtomString() }}</lastmod><priority>0.5</priority></url>
    @endforeach
</urlset>
