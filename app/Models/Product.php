<?php

namespace App\Models;

use App\Services\MediaOptimizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Product extends Model
{
    public static bool $skipRackSync = false;

    protected $fillable = [
        'legacy_id',
        'title',
        'slug',
        'media_slug',
        'sku',
        'short_description',
        'description_html',
        'story',
        'fabric',
        'gsm',
        'fit',
        'neck',
        'print_side',
        'care_instructions',
        'hsn_code',
        'regular_price',
        'sale_price',
        'discount_percent',
        'badge',
        'is_hanging_rack',
        'rack_image_webp',
        'rack_image_avif',
        'video_mp4',
        'video_webm',
        'video_poster',
        'tags_csv',
        'meta_title',
        'meta_description',
        'rating_avg',
        'review_count',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'rating_avg' => 'decimal:2',
            'is_hanging_rack' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->title).'-'.Str::lower(Str::random(4));
            }
            if (empty($product->media_slug)) {
                $product->media_slug = Str::limit(Str::slug($product->slug), 56, '').'-'.Str::lower(Str::random(4));
            }
            if (empty($product->sku)) {
                $product->sku = 'ZT-'.strtoupper(Str::random(6));
            }
        });

        static::saving(function (Product $product): void {
            if (static::$skipRackSync) {
                return;
            }

            if (! $product->is_hanging_rack) {
                $product->rack_image_webp = null;
                $product->rack_image_avif = null;

                return;
            }

            if (! $product->isDirty('rack_image_webp')) {
                return;
            }

            if (empty($product->rack_image_webp)) {
                $product->rack_image_avif = null;

                return;
            }

            $rel = ltrim((string) $product->rack_image_webp, '/');
            // Convert fresh Admin uploads cleanly preserving transparency and updating matching AVIF.
            if (! str_contains($rel, 'rack-cutout-')) {
                $slug = $product->media_slug ?: Str::slug($product->slug ?: $product->title);
                $converted = app(MediaOptimizer::class)->processRackUpload($rel, $slug, 'media/hanging-rack');
                if ($converted) {
                    $product->rack_image_webp = $converted['webp'];
                    $product->rack_image_avif = $converted['avif'];
                } else {
                    $product->rack_image_avif = null;
                }
            }
        });

        static::saved(function (Product $product): void {
            if (static::$skipRackSync) {
                return;
            }

            HangingRackItem::$skipProductSync = true;
            try {
                if ($product->is_hanging_rack && ! empty($product->rack_image_webp)) {
                    $existing = HangingRackItem::query()->where('product_id', $product->id)->first();
                    HangingRackItem::query()->updateOrCreate(
                        ['product_id' => $product->id],
                        [
                            'title' => $product->title,
                            'rack_image_webp' => $product->rack_image_webp,
                            'rack_image_avif' => $product->rack_image_avif,
                            'is_active' => $existing ? $existing->is_active : true,
                            'sort_order' => $existing ? $existing->sort_order : ($product->sort_order ?? 100),
                        ]
                    );
                } else {
                    HangingRackItem::query()->where('product_id', $product->id)->each(function (HangingRackItem $item): void {
                        $item->delete();
                    });
                }
            } finally {
                HangingRackItem::$skipProductSync = false;
            }
        });

        static::deleted(function (Product $product): void {
            HangingRackItem::$skipProductSync = true;
            try {
                HangingRackItem::query()->where('product_id', $product->id)->each(function (HangingRackItem $item): void {
                    $item->delete();
                });
            } finally {
                HangingRackItem::$skipProductSync = false;
            }
        });
    }

    public function hangingRackItem(): HasOne
    {
        return $this->hasOne(HangingRackItem::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function primaryImage(): ?ProductImage
    {
        return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    }

    public function primaryImageUrl(int $width = 640): string
    {
        $img = $this->primaryImage();
        if (! $img) {
            return zp_media_url('media/brand/zapitees-icon-512.webp');
        }

        $field = "webp_{$width}";

        return zp_media_url((string) ($img->{$field} ?? $img->webp_640 ?? $img->webp_1080));
    }
}
