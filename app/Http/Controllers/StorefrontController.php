<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\HangingRackItem;
use App\Models\LookbookLook;
use App\Models\Page;
use App\Models\Product;
use App\Models\Review;
use App\Models\SizeChart;
use App\Services\Modules\ModuleManager;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function home(): View
    {
        $announcements = Banner::query()
            ->where('slot', 'announcement')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['eyebrow', 'title_main', 'cta_url'])
            ->all();

        $heroBanners = Banner::query()
            ->where('slot', 'hero')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $rackItems = HangingRackItem::query()
            ->with('product')
            ->where('is_active', true)
            ->whereNotNull('rack_image_webp')
            ->where(function ($q): void {
                $q->whereNull('product_id')
                    ->orWhereHas('product', fn ($pq) => $pq->where('is_published', true));
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(24)
            ->get();

        $coverflowCollections = Collection::query()
            ->withCount('products')
            ->where('is_active', true)
            ->where('is_featured_coverflow', true)
            ->orderBy('sort_order')
            ->get();

        $curatedCollections = Collection::query()
            ->withCount('products')
            ->where('is_active', true)
            ->where('is_curated_strip', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $newArrivals = Product::query()
            ->with(['images', 'variants', 'categories'])
            ->where('is_published', true)
            ->orderByRaw("CASE WHEN badge = 'NEW' THEN 0 ELSE 1 END, sort_order ASC")
            ->limit(8)
            ->get();

        $lookbookLooks = LookbookLook::query()
            ->with('product.variants', 'product.images')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(10)
            ->get();

        $homeReviews = $this->modules->isEnabled('reviews')
            ? Review::query()
                ->with('product.images')
                ->where('is_approved', true)
                ->orderByDesc('featured_on_home')
                ->latest()
                ->limit(9)
                ->get()
            : collect();

        return view('storefront.home', compact(
            'announcements',
            'heroBanners',
            'categories',
            'rackItems',
            'coverflowCollections',
            'curatedCollections',
            'newArrivals',
            'lookbookLooks',
            'homeReviews',
        ));
    }

    public function shop(Request $request): View
    {
        return $this->renderListing(null, $request);
    }

    public function collection(string $slug, Request $request): View
    {
        $collection = Collection::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $collection) {
            $category = Category::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();

            return $this->renderListing($category, $request);
        }

        return $this->renderListing($collection, $request);
    }

    public function product(string $slug): View
    {
        $product = Product::query()
            ->with(['categories', 'collections', 'variants' => fn ($q) => $q->where('is_active', true), 'images', 'approvedReviews'])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $sizeCharts = [
            'oversized' => SizeChart::query()->where('fit_type', 'Oversized Unisex')->orderBy('sort_order')->get(),
            'regular' => SizeChart::query()->where('fit_type', 'Regular Fit')->orderBy('sort_order')->get(),
        ];

        $deliveryEstimate = zp_drivers()->courier()->checkPincode('700075');

        $related = Product::query()
            ->with(['images', 'variants'])
            ->where('is_published', true)
            ->where('id', '!=', $product->id)
            ->when(
                $product->fit,
                fn ($q) => $q->orderByRaw('CASE WHEN fit = ? THEN 0 ELSE 1 END', [$product->fit])
            )
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('storefront.product', compact('product', 'sizeCharts', 'deliveryEstimate', 'related'));
    }

    public function page(string $slug): View
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return view('storefront.page', compact('page'));
    }

    public function sitemap(): Response
    {
        $products = Product::query()->where('is_published', true)->select(['slug', 'updated_at'])->get();
        $collections = Collection::query()->where('is_active', true)->select(['slug', 'updated_at'])->get();
        $pages = Page::query()->where('is_published', true)->select(['slug', 'updated_at'])->get();

        $xml = view('storefront.sitemap', compact('products', 'collections', 'pages'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    private function renderListing(Collection|Category|null $scope, Request $request): View
    {
        $query = Product::query()
            ->with(['images', 'variants', 'categories'])
            ->where('is_published', true);

        $title = 'All T-Shirts';
        $eyebrow = 'COMPLETE ARCHIVE';
        $subtitle = 'Bold Kolkata & street graphic tees crafted on 100% breathable cotton.';
        $promoPoster = null;

        if ($scope instanceof Collection) {
            $query->whereHas('collections', fn ($q) => $q->where('collections.id', $scope->id));
            $title = $scope->name;
            $eyebrow = $scope->eyebrow ?: 'COLLECTION';
            $subtitle = $scope->subtitle ?: $subtitle;
            $promoPoster = $scope->promo_poster_path ?: $scope->banner_image_path;
        } elseif ($scope instanceof Category) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $scope->id));
            $title = $scope->name;
            $eyebrow = 'CATEGORY';
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%")
                    ->orWhere('tags_csv', 'like', "%{$search}%")
                    ->orWhere('fit', 'like', "%{$search}%");
            });
            $title = "Search: \"{$search}\"";
            $eyebrow = 'SEARCH RESULTS';
        }

        if ($fit = trim((string) $request->query('fit', ''))) {
            if (strtolower($fit) !== 'all') {
                $query->where('fit', 'like', "%{$fit}%");
            }
        }

        if ($size = strtoupper(trim((string) $request->query('size', '')))) {
            $query->whereHas('variants', fn ($q) => $q->where('size', $size)->where('stock_qty', '>', 0));
        }

        $sort = (string) $request->query('sort', 'relevant');
        match ($sort) {
            'newest' => $query->orderByDesc('id'),
            'price_asc' => $query->orderBy('sale_price'),
            'price_desc' => $query->orderByDesc('sale_price'),
            default => $query->orderByRaw("CASE WHEN badge = 'NEW' THEN 0 ELSE 1 END, sort_order ASC"),
        };

        $products = $query->paginate(16)->withQueryString();
        $activeFit = $request->query('fit', 'All');
        $activeSize = strtoupper((string) $request->query('size', ''));
        $searchQuery = $request->query('q', '');

        return view('storefront.collection', compact(
            'products',
            'title',
            'eyebrow',
            'subtitle',
            'promoPoster',
            'activeFit',
            'activeSize',
            'sort',
            'searchQuery',
            'scope',
        ));
    }
}
