<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\HangingRackItem;
use App\Models\LookbookLook;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Redirect;
use App\Models\SizeChart;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Idempotent importer loading the verified 89 Zapitees products, 360 variants,
 * optimized media tiers, 83 Rack cutouts, size charts, CMS banners, lookbook,
 * legal pages, and 89 SEO 301 redirects from migration/export/products.json.
 */
class CatalogImporter
{
    private const COLOR_HEX_MAP = [
        'Black' => '#111111',
        'Red' => '#BD0000',
        'White' => '#F8FAFC',
        'Navy' => '#1E293B',
        'Beige' => '#E5D3B3',
        'Yellow' => '#FACC15',
        'Blue' => '#2563EB',
        'Green' => '#166534',
        'Original' => '#171717',
    ];

    /**
     * @return array<string, int>
     */
    public function import(?string $jsonPath = null): array
    {
        $path = $jsonPath ?? base_path('migration/export/products.json');
        if (! is_file($path)) {
            throw new RuntimeException("Catalog JSON not found at [{$path}].");
        }

        $payload = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $rawProducts = $payload['products'] ?? [];

        return DB::transaction(function () use ($rawProducts): array {
            $stats = [
                'products' => 0,
                'variants' => 0,
                'images' => 0,
                'rack_cutouts' => 0,
                'redirects' => 0,
            ];

            $categoryCache = $this->seedCategories();
            $importedProducts = [];

            foreach ($rawProducts as $idx => $item) {
                $legacyId = (int) $item['legacy_id'];
                $slug = (string) $item['slug'];

                // Clean short/full HTML & generate Zapitees story blurb
                $descHtml = (string) ($item['description_html'] ?: nl2br(e((string) $item['description_text'])));
                $shortDesc = (string) ($item['short_description_text'] ?? '');
                $rack = $item['rack_cutout'] ?? null;

                $badge = match (true) {
                    in_array($legacyId, [4650, 4659, 4670, 4678, 4686, 3542], true) => 'NEW',
                    $idx < 14 => 'NEW',
                    in_array($legacyId, [3583, 3600, 3967, 4007], true) => 'Bestseller',
                    default => null,
                };

                // Attach real product videos where available
                $videoMp4 = null;
                $videoWebm = null;
                $videoPoster = null;
                if ($legacyId === 3688) {
                    $videoMp4 = 'media/videos/nishkriti_human_tshirt.mp4';
                    $videoWebm = 'media/videos/nishkriti_human_tshirt.webm';
                    $videoPoster = 'media/videos/nishkriti_human_tshirt-poster.webp';
                } elseif (in_array($legacyId, [3542, 3583, 3614], true)) {
                    $videoMp4 = 'media/videos/zapitees_jamaisosti.mp4';
                    $videoWebm = 'media/videos/zapitees_jamaisosti.webm';
                    $videoPoster = 'media/videos/zapitees_jamaisosti-poster.webp';
                }

                $product = Product::query()->updateOrCreate(
                    ['legacy_id' => $legacyId],
                    [
                        'title' => (string) $item['title'],
                        'slug' => $slug,
                        'media_slug' => (string) $item['media_slug'],
                        'sku' => (string) $item['sku'],
                        'short_description' => $shortDesc,
                        'description_html' => $descHtml,
                        'story' => $this->inferDesignStory((string) $item['title']),
                        'fabric' => (string) ($item['fabric'] ?: '100% Pure Combed Cotton'),
                        'gsm' => (string) ($item['gsm'] ?: '220 GSM'),
                        'fit' => (string) ($item['fit'] ?: 'Oversized'),
                        'neck' => (string) ($item['neck'] ?: 'Classic Round Neck'),
                        'print_side' => str_contains(strtolower((string) $item['title']), 'both') ? 'Front & Back Print' : 'High-Density DTF Print',
                        'care_instructions' => 'Machine wash cold inside-out with like colors. Do not bleach or iron directly on print. Tumble dry low.',
                        'hsn_code' => '6109',
                        'regular_price' => (float) $item['regular_price'],
                        'sale_price' => (float) $item['sale_price'],
                        'discount_percent' => (int) ($item['discount_percent'] ?? 0),
                        'badge' => $badge,
                        'is_hanging_rack' => false,
                        'rack_image_webp' => null,
                        'rack_image_avif' => null,
                        'video_mp4' => $videoMp4,
                        'video_webm' => $videoWebm,
                        'video_poster' => $videoPoster,
                        'tags_csv' => implode(', ', $item['tags'] ?? []),
                        'meta_title' => $item['title'].' | Zapitees Streetwear',
                        'meta_description' => Str::limit(preg_replace('/\s+/', ' ', strip_tags($shortDesc ?: $descHtml)), 155),
                        'is_published' => true,
                        'sort_order' => $idx + 1,
                    ]
                );

                if ($rack !== null && $stats['rack_cutouts'] < 16) {
                    $rackShortSlug = Str::limit(Str::slug($slug), 56, '');
                    $legacyRackWebp = "media/hanging-rack/rack-cutout-{$rackShortSlug}.webp";
                    $legacyRackAvif = "media/hanging-rack/rack-cutout-{$rackShortSlug}.avif";
                    $resolvedWebp = is_file(public_path($legacyRackWebp)) ? $legacyRackWebp : ($rack['webp'] ?? null);
                    $resolvedAvif = is_file(public_path($legacyRackAvif)) ? $legacyRackAvif : ($rack['avif'] ?? null);

                    if ($resolvedWebp) {
                        HangingRackItem::query()->updateOrCreate(
                            ['rack_image_webp' => $resolvedWebp],
                            [
                                'product_id' => null,
                                'title' => (string) $item['title'],
                                'rack_image_avif' => $resolvedAvif,
                                'is_active' => true,
                                'sort_order' => $stats['rack_cutouts'] + 1,
                            ]
                        );
                        $stats['rack_cutouts']++;
                    }
                }

                // Sync categories
                $catIds = [];
                foreach ($item['categories'] ?? [] as $catName) {
                    $cSlug = Str::slug($catName);
                    if (isset($categoryCache[$cSlug])) {
                        $catIds[] = $categoryCache[$cSlug]->id;
                    }
                }
                $product->categories()->sync($catIds);

                // Sync variations (size x color)
                foreach ($item['variations'] ?? [] as $var) {
                    $rawColor = (string) ($var['color'] ?? 'Default');
                    $colorName = $rawColor === 'Default' ? $this->inferColorName((string) $item['title'], $legacyId) : ucfirst($rawColor);
                    $hex = self::COLOR_HEX_MAP[$colorName] ?? '#171717';

                    $rawStock = (int) ($var['stock_qty'] ?? 25);
                    $stockStatus = (string) ($var['stock_status'] ?? 'instock');
                    $effectiveStock = ($stockStatus === 'instock' && $rawStock <= 0) ? 25 : $rawStock;

                    $variant = ProductVariant::query()->updateOrCreate(
                        [
                            'product_id' => $product->id,
                            'size' => strtoupper((string) $var['size']),
                            'color' => $colorName,
                        ],
                        [
                            'legacy_variation_id' => $var['legacy_variation_id'] ?? null,
                            'color_hex' => $hex,
                            'sku' => (string) $var['sku'],
                            'regular_price' => (float) $var['regular_price'],
                            'sale_price' => (float) $var['sale_price'],
                            'stock_qty' => $effectiveStock,
                            'stock_status' => $stockStatus,
                            'weight_grams' => str_contains(strtolower($product->fit), 'oversized') ? 280 : 210,
                            'is_active' => true,
                        ]
                    );

                    if ($variant->wasRecentlyCreated) {
                        StockMovement::query()->create([
                            'product_variant_id' => $variant->id,
                            'delta' => $variant->stock_qty,
                            'balance_after' => $variant->stock_qty,
                            'reason' => 'import',
                            'note' => 'Initial catalog import stock',
                        ]);
                    }
                    $stats['variants']++;
                }

                // Sync product gallery images (excluding embedded WooCommerce size-chart images)
                $product->images()->delete();
                $imgOrder = 0;
                foreach ($item['media'] ?? [] as $m) {
                    $srcRel = strtolower((string) ($m['source_rel_path'] ?? ''));
                    if (str_contains($srcRel, 'size-chart') || str_contains($srcRel, 'size_chart')) {
                        continue;
                    }

                    $resp = $m['responsive'] ?? [];
                    $role = (string) ($m['role'] ?? 'gallery');
                    $imgColor = null;
                    if (str_starts_with($role, 'variant_')) {
                        $imgColor = ucfirst(str_replace('variant_', '', $role));
                    }

                    ProductImage::query()->create([
                        'product_id' => $product->id,
                        'color' => $imgColor,
                        'role' => $imgOrder === 0 ? 'main' : ($imgColor ? 'variant' : 'gallery'),
                        'is_primary' => $imgOrder === 0,
                        'sort_order' => $imgOrder,
                        'width' => (int) ($m['width'] ?? 0),
                        'height' => (int) ($m['height'] ?? 0),
                        'blur_data_uri' => $m['blur_data_uri'] ?? null,
                        'webp_320' => $resp['320']['webp'] ?? null,
                        'avif_320' => $resp['320']['avif'] ?? null,
                        'webp_640' => $resp['640']['webp'] ?? null,
                        'avif_640' => $resp['640']['avif'] ?? null,
                        'webp_1080' => $resp['1080']['webp'] ?? null,
                        'avif_1080' => $resp['1080']['avif'] ?? null,
                        'webp_1600' => $resp['1600']['webp'] ?? null,
                        'avif_1600' => $resp['1600']['avif'] ?? null,
                    ]);
                    $imgOrder++;
                    $stats['images']++;
                }

                // Register 301 SEO redirects for legacy WordPress paths
                $legacyUrl = trim((string) $item['legacy_url'], '/');
                $decodedUrl = trim(urldecode($legacyUrl), '/');
                foreach (array_unique([$legacyUrl, $decodedUrl]) as $fromPath) {
                    Redirect::query()->updateOrCreate(
                        ['from_path' => '/'.$fromPath],
                        ['to_path' => '/products/'.$slug, 'status_code' => 301, 'is_active' => true]
                    );
                    $stats['redirects']++;
                }

                $importedProducts[$legacyId] = $product;
                $stats['products']++;
            }

            $this->seedCollections($importedProducts);
            $this->seedSizeCharts();
            $this->seedBannersAndLookbook($importedProducts);
            $this->seedLegalPages();

            return $stats;
        });
    }

    /**
     * @return array<string, Category>
     */
    private function seedCategories(): array
    {
        $defs = [
            ['name' => 'Oversized', 'slug' => 'oversized', 'icon' => 'checkroom', 'sort' => 1],
            ['name' => 'Regular', 'slug' => 'regular', 'icon' => 'apparel', 'sort' => 2],
            ['name' => 'Man', 'slug' => 'man', 'icon' => 'man', 'sort' => 3],
            ['name' => 'Women', 'slug' => 'women', 'icon' => 'woman', 'sort' => 4],
            ['name' => 'Tshirts', 'slug' => 'tshirts', 'icon' => 'styler', 'sort' => 5],
        ];

        $map = [];
        foreach ($defs as $d) {
            $map[$d['slug']] = Category::query()->updateOrCreate(
                ['slug' => $d['slug']],
                [
                    'name' => $d['name'],
                    'icon_name' => $d['icon'],
                    'sort_order' => $d['sort'],
                    'is_active' => true,
                ]
            );
        }

        return $map;
    }

    /**
     * @param  array<int, Product>  $productsByLegacyId
     */
    private function seedCollections(array $productsByLegacyId): void
    {
        $products = collect($productsByLegacyId)->values();
        $firstImg = fn (Product $p): ?string => $p->images()->first()?->webp_640;

        $colDefs = [
            [
                'name' => 'New Arrivals',
                'slug' => 'new-arrivals',
                'eyebrow' => 'JUST DROPPED',
                'subtitle' => 'Fresh prints crafted in Kolkata & built for bold streets.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 1,
                'cover_id' => 4650,
                'poster_id' => 4659,
                'filter' => fn (Product $p): bool => $p->badge === 'NEW' || $p->sort_order <= 16,
            ],
            [
                'name' => 'Oversized Streetwear',
                'slug' => 'oversized-tees',
                'eyebrow' => 'HEAVYWEIGHT DROP',
                'subtitle' => 'Relaxed drop-shoulder silhouettes with zero-fade prints.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 2,
                'cover_id' => 4678,
                'poster_id' => 4686,
                'filter' => fn (Product $p): bool => str_contains(strtolower($p->fit.' '.$p->title), 'oversized'),
            ],
            [
                'name' => 'Kolkata & Bengali Soul',
                'slug' => 'bengali-kolkata-editions',
                'eyebrow' => 'TELL YOUR STORY',
                'subtitle' => 'Howrah Bridge, Durga Pujo, Baul Ektara, Mohun Bagan & Bengali adda.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 3,
                'cover_id' => 3542,
                'poster_id' => 3583,
                'filter' => fn (Product $p): bool => (bool) preg_match('/bengali|bong|kolkata|durga|dugga|baul|mohun|calcutta|shrav|khorcha|maach|paribartan|jibon|tomay/i', $p->title.' '.$p->tags_csv),
            ],
            [
                'name' => 'Anime & Pop Culture',
                'slug' => 'anime-pop-culture',
                'eyebrow' => 'GRAPHIC ARCHIVE',
                'subtitle' => 'Samurai Panda, Gear 5, Venom, Joker, Psychonaut & Ace of Spades.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 4,
                'cover_id' => 3967,
                'poster_id' => 3982,
                'filter' => fn (Product $p): bool => (bool) preg_match('/panda|samurai|gear|venom|joker|spades|dragon|cr7|psychonaut|night rider|labubu|panther|ling/i', $p->title),
            ],
            [
                'name' => 'For Her',
                'slug' => 'for-her',
                'eyebrow' => 'WOMEN EDIT',
                'subtitle' => 'Effortless oversized & regular cuts tailored for everyday style.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 5,
                'cover_id' => 4670,
                'poster_id' => 3762,
                'filter' => fn (Product $p): bool => $p->categories()->where('slug', 'women')->exists() || str_contains(strtolower($p->title), 'women'),
            ],
            [
                'name' => 'Regular Fit Classics',
                'slug' => 'regular-fit-tees',
                'eyebrow' => 'EVERYDAY ROTATION',
                'subtitle' => 'Crisp 100% pure cotton crew-necks for daily comfort.',
                'coverflow' => true,
                'curated' => true,
                'sort' => 6,
                'cover_id' => 3659,
                'poster_id' => 3688,
                'filter' => fn (Product $p): bool => str_contains(strtolower($p->fit.' '.$p->title), 'regular'),
            ],
        ];

        $usedCoverIds = [];
        foreach ($colDefs as $def) {
            $matched = $products->filter($def['filter'])->values();

            $coverProduct = $productsByLegacyId[$def['cover_id']] ?? null;
            if (! $coverProduct || in_array($coverProduct->id, $usedCoverIds, true)) {
                $coverProduct = $matched->first(fn (Product $p): bool => ! in_array($p->id, $usedCoverIds, true))
                    ?? $products->first(fn (Product $p): bool => ! in_array($p->id, $usedCoverIds, true))
                    ?? $matched->first();
            }
            if ($coverProduct) {
                $usedCoverIds[] = $coverProduct->id;
            }

            $posterProduct = $productsByLegacyId[$def['poster_id']] ?? null;
            if (! $posterProduct || in_array($posterProduct->id, $usedCoverIds, true)) {
                $posterProduct = $matched->first(fn (Product $p): bool => ! in_array($p->id, $usedCoverIds, true))
                    ?? $products->first(fn (Product $p): bool => ! in_array($p->id, $usedCoverIds, true))
                    ?? $coverProduct;
            }
            if ($posterProduct) {
                $usedCoverIds[] = $posterProduct->id;
            }

            $collection = Collection::query()->updateOrCreate(
                ['slug' => $def['slug']],
                [
                    'name' => $def['name'],
                    'eyebrow' => $def['eyebrow'],
                    'subtitle' => $def['subtitle'],
                    'rule_type' => 'manual',
                    'banner_image_path' => $coverProduct ? $firstImg($coverProduct) : null,
                    'promo_poster_path' => $posterProduct ? $firstImg($posterProduct) : ($coverProduct ? $firstImg($coverProduct) : null),
                    'is_featured_coverflow' => $def['coverflow'],
                    'is_curated_strip' => $def['curated'],
                    'is_active' => true,
                    'sort_order' => $def['sort'],
                ]
            );

            $syncPayload = [];
            foreach ($matched as $pos => $prod) {
                $syncPayload[$prod->id] = ['sort_order' => $pos + 1];
            }
            $collection->products()->sync($syncPayload);
        }
    }

    private function seedSizeCharts(): void
    {
        $rows = [
            ['fit_type' => 'Oversized Unisex', 'size' => 'S', 'chest_in' => 42.00, 'length_in' => 29.00, 'sort_order' => 1, 'notes' => 'Official Zapitees Oversized Chart'],
            ['fit_type' => 'Oversized Unisex', 'size' => 'M', 'chest_in' => 44.00, 'length_in' => 29.75, 'sort_order' => 2, 'notes' => 'Official Zapitees Oversized Chart'],
            ['fit_type' => 'Oversized Unisex', 'size' => 'L', 'chest_in' => 46.00, 'length_in' => 30.50, 'sort_order' => 3, 'notes' => 'Official Zapitees Oversized Chart'],
            ['fit_type' => 'Oversized Unisex', 'size' => 'XL', 'chest_in' => 48.00, 'length_in' => 31.50, 'sort_order' => 4, 'notes' => 'Official Zapitees Oversized Chart'],
            ['fit_type' => 'Regular Fit', 'size' => 'S', 'chest_in' => 38.00, 'length_in' => 27.50, 'sort_order' => 1, 'notes' => 'Official Zapitees Regular Chart'],
            ['fit_type' => 'Regular Fit', 'size' => 'M', 'chest_in' => 40.00, 'length_in' => 28.00, 'sort_order' => 2, 'notes' => 'Official Zapitees Regular Chart'],
            ['fit_type' => 'Regular Fit', 'size' => 'L', 'chest_in' => 42.00, 'length_in' => 28.50, 'sort_order' => 3, 'notes' => 'Official Zapitees Regular Chart'],
            ['fit_type' => 'Regular Fit', 'size' => 'XL', 'chest_in' => 44.00, 'length_in' => 29.00, 'sort_order' => 4, 'notes' => 'Official Zapitees Regular Chart'],
        ];

        foreach ($rows as $r) {
            SizeChart::query()->updateOrCreate(
                ['fit_type' => $r['fit_type'], 'size' => $r['size']],
                $r
            );
        }
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function seedBannersAndLookbook(array $products): void
    {
        $pickImg = function (int $id) use ($products): ?string {
            $p = $products[$id] ?? reset($products);

            return $p ? $p->images()->first()?->webp_1080 : null;
        };

        $announcements = [
            'FREE SHIPPING ACROSS INDIA • COD AVAILABLE UP TO RS. 3,000',
            'TELL YOUR STORY — BENGALI & STREETWEAR DROPS DISPATCHED IN 72 HOURS',
            '100% PURE BREATHABLE COTTON • 7-DAY EASY EXCHANGE & RETURN',
        ];
        Banner::query()->where('slot', 'announcement')->delete();
        foreach ($announcements as $i => $msg) {
            Banner::query()->create([
                'slot' => 'announcement',
                'title_main' => $msg,
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);
        }

        Banner::query()->where('slot', 'hero')->delete();
        $heroes = [
            [
                'eyebrow' => '— THE —',
                'title_main' => 'SIGNATURE',
                'title_script' => 'Streetwear',
                'subtitle' => 'Kolkata culture meets heavyweight crimson & jet-black graphic drops.',
                'cta_text' => 'Shop The Drop',
                'cta_url' => '/collections/new-arrivals',
                'desktop_image' => $pickImg(3542),
                'sort_order' => 1,
            ],
            [
                'eyebrow' => '— BENGALI SOUL —',
                'title_main' => 'HERITAGE',
                'title_script' => 'Stories',
                'subtitle' => 'Bong Connection, Baul Ektara, Durga Pujo & Mohun Bagan Legacy tees.',
                'cta_text' => 'Explore Bengali Edit',
                'cta_url' => '/collections/bengali-kolkata-editions',
                'desktop_image' => $pickImg(4686),
                'sort_order' => 2,
            ],
            [
                'eyebrow' => '— BOLD ARCHIVE —',
                'title_main' => 'OVERSIZED',
                'title_script' => 'Edition',
                'subtitle' => 'Relaxed silhouettes built from 100% breathable cotton for everyday wear.',
                'cta_text' => 'Shop Oversized',
                'cta_url' => '/collections/oversized-tees',
                'desktop_image' => $pickImg(4678),
                'sort_order' => 3,
            ],
        ];
        foreach ($heroes as $h) {
            Banner::query()->create(['slot' => 'hero', 'is_active' => true, ...$h]);
        }

        // Seed 8 real Try-The-Look slides from verified model-worn products
        LookbookLook::query()->delete();
        $lookIds = [3542, 4686, 4678, 4670, 4650, 4659, 4113, 3967];
        $order = 1;
        foreach ($lookIds as $lid) {
            $prod = $products[$lid] ?? null;
            if (! $prod) {
                continue;
            }
            $img = $prod->images()->first();
            if (! $img) {
                continue;
            }
            LookbookLook::query()->create([
                'title' => Str::limit(str_replace(['Zapitees ', 'Oversized Cotton T-Shirt – ', 'Oversized Men’s Cotton T-Shirt', 'Oversized Women’s Cotton T-Shirt'], '', $prod->title), 36),
                'product_id' => $prod->id,
                'image_path' => $img->webp_1080 ?? $img->webp_640,
                'hotspot_x' => 50,
                'hotspot_y' => 45,
                'sort_order' => $order++,
                'is_active' => true,
            ]);
        }
    }

    private function seedLegalPages(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Zapitees',
                'html' => '<h2>Tell Your Story with Zapitees</h2><p>Born in Kolkata, Zapitees brings together Bengali heritage, street art, and ultra-comfortable 100% combed cotton apparel. From Oversized drops and Regular Fit everyday tees to bold cultural illustrations, every print is crafted to last.</p><ul><li><strong>Store Address:</strong> Narayan Apartment, Santoshpur, Bidhannagar, Kolkata</li><li><strong>Support Email:</strong> helpdesk@zapitees.com</li><li><strong>Phone / WhatsApp:</strong> +91 98043 49061</li></ul>',
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact Us',
                'html' => '<h2>Say Hello</h2><p>We are here to help with sizing, custom drops, or order support.</p><ul><li><strong>Address:</strong> Narayan Apartment, Santoshpur, Bidhannagar, Kolkata</li><li><strong>Email:</strong> helpdesk@zapitees.com</li><li><strong>Phone &amp; WhatsApp:</strong> +91 98043 49061</li><li><strong>Instagram:</strong> @Zapitees</li></ul>',
            ],
            [
                'slug' => 'shipping-policy',
                'title' => 'Shipping Policy',
                'html' => '<h2>Shipping Policy</h2><p>We offer <strong>Free Shipping across India</strong> on all Zapitees orders.</p><ul><li><strong>Dispatch Time:</strong> Orders are processed and dispatched within 72 hours.</li><li><strong>Delivery Window:</strong> Standard delivery takes 5–7 business days depending on your pincode.</li><li><strong>Cash on Delivery (COD):</strong> Available up to ₹3,000 with a non-refundable ₹80 COD handling fee.</li><li><strong>Delivery Issues:</strong> Any damaged, missing, or incorrect items must be reported within 72 hours of delivery along with a continuous unboxing video.</li></ul>',
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund, Cancellation & Exchange Policy',
                'html' => '<h2>Return &amp; Exchange Policy</h2><ul><li><strong>Return Window:</strong> Returns or size exchanges may be requested within <strong>7 days of delivery</strong>.</li><li><strong>Condition:</strong> Items must be unused, unwashed, and returned with original tags and packaging intact.</li><li><strong>Size Exchange:</strong> First size exchange per order is <strong>free</strong> (subject to stock availability).</li><li><strong>Refund Reverse Pickup Fee:</strong> A ₹100 per-item reverse pickup fee applies on refund requests. Sale and clearance items are not eligible for return.</li><li><strong>Refund Timeline:</strong> Prepaid refunds settle to the original payment method within 5–7 business days after quality inspection. COD refunds are processed via UPI/bank payout link within 5–7 business days (COD fee of ₹80 is non-refundable).</li><li><strong>Cancellations:</strong> Free full cancellation before dispatch. Post-dispatch cancellations or refused COD parcels incur a ₹100 deduction.</li></ul>',
            ],
            [
                'slug' => 'terms-conditions',
                'title' => 'Terms & Conditions',
                'html' => '<h2>Terms &amp; Conditions</h2><p>By accessing Zapitees and placing an order, you agree to our pricing, GST billing, shipping, and return guidelines. Product colors may vary slightly by screen calibration. For legal or SPDI grievance inquiries, email helpdesk@zapitees.com.</p>',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'html' => '<h2>Privacy Policy</h2><p>Zapitees collects only the details needed to fulfill orders, dispatch shipments, and provide order support. Payment card/UPI credentials are never stored on our servers and are processed securely by our payment partners. To review or delete personal data under India DPDP guidelines, contact helpdesk@zapitees.com.</p>',
            ],
        ];

        foreach ($pages as $p) {
            Page::query()->updateOrCreate(
                ['slug' => $p['slug']],
                [
                    'title' => $p['title'],
                    'content_html' => $p['html'],
                    'meta_title' => $p['title'].' | Zapitees',
                    'is_published' => true,
                ]
            );
        }
    }

    private function inferColorName(string $title, int $legacyId): string
    {
        if (in_array($legacyId, [4095, 4189, 4221, 3702, 3762, 4294, 4670], true)) {
            return 'White';
        }
        if (in_array($legacyId, [4084, 4104, 4113, 4422, 4686, 3659, 3672], true)) {
            return 'Beige';
        }
        if (in_array($legacyId, [4197, 4245, 4253], true)) {
            return 'Yellow';
        }
        if (in_array($legacyId, [4157, 4173, 4270, 4370], true)) {
            return 'Blue';
        }
        if (in_array($legacyId, [4181, 3820], true)) {
            return 'Red';
        }
        if (in_array($legacyId, [4278], true)) {
            return 'Green';
        }
        if ($legacyId === 4678) {
            return 'Navy';
        }

        return 'Black';
    }

    private function inferDesignStory(string $title): string
    {
        if (preg_match('/bong|kolkata|durga|baul|mohun|bengali|calcutta/i', $title)) {
            return 'Crafted as an ode to Kolkata and Bengal — blending nostalgia, street adda, and timeless hand-illustrated graphic craft on heavyweight cotton.';
        }

        return 'Designed by the Zapitees Kolkata studio to let you wear your attitude boldly without compromising on breathable everyday comfort.';
    }
}
