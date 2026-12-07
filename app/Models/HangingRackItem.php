<?php

namespace App\Models;

use App\Services\MediaOptimizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class HangingRackItem extends Model
{
    public static bool $skipProductSync = false;

    protected $fillable = [
        'product_id',
        'title',
        'rack_image_webp',
        'rack_image_avif',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted(): void
    {
        static::saving(function (HangingRackItem $item): void {
            if ($item->product_id && trim((string) $item->title) === '') {
                $item->title = (string) (Product::query()->whereKey($item->product_id)->value('title') ?? 'Studio Tee');
            }

            if (! $item->isDirty('rack_image_webp')) {
                return;
            }

            if (empty($item->rack_image_webp)) {
                $item->rack_image_avif = null;

                return;
            }

            $rel = ltrim((string) $item->rack_image_webp, '/');
            if (! str_contains($rel, 'rack-cutout-')) {
                $slug = Str::slug($item->title ?: 'hanger-tee');
                $converted = app(MediaOptimizer::class)->processRackUpload($rel, $slug, 'media/hanging-rack');
                if ($converted) {
                    $item->rack_image_webp = $converted['webp'];
                    $item->rack_image_avif = $converted['avif'];
                } else {
                    $item->rack_image_avif = null;
                }
            }
        });

        static::saved(function (HangingRackItem $item): void {
            if ($item->wasChanged('rack_image_webp')) {
                static::cleanupUnusedFile($item->getOriginal('rack_image_webp'));
                static::cleanupUnusedFile($item->getOriginal('rack_image_avif'));
            }

            if (static::$skipProductSync) {
                return;
            }

            Product::$skipRackSync = true;
            try {
                if ($item->wasChanged('product_id')) {
                    $oldProductId = $item->getOriginal('product_id');
                    if ($oldProductId && $oldProductId !== $item->product_id) {
                        Product::query()->whereKey($oldProductId)->update([
                            'is_hanging_rack' => false,
                            'rack_image_webp' => null,
                            'rack_image_avif' => null,
                        ]);
                    }
                }

                if ($item->product_id) {
                    $linkedProduct = Product::query()->find($item->product_id);
                    if ($linkedProduct) {
                        $linkedProduct->is_hanging_rack = true;
                        $linkedProduct->rack_image_webp = $item->rack_image_webp;
                        $linkedProduct->rack_image_avif = $item->rack_image_avif;
                        $linkedProduct->saveQuietly();
                    }
                }
            } finally {
                Product::$skipRackSync = false;
            }
        });

        static::deleted(function (HangingRackItem $item): void {
            if (! static::$skipProductSync && $item->product_id) {
                Product::$skipRackSync = true;
                try {
                    Product::query()->whereKey($item->product_id)->update([
                        'is_hanging_rack' => false,
                        'rack_image_webp' => null,
                        'rack_image_avif' => null,
                    ]);
                } finally {
                    Product::$skipRackSync = false;
                }
            }

            static::cleanupUnusedFile($item->rack_image_webp);
            static::cleanupUnusedFile($item->rack_image_avif);
        });
    }

    private static function cleanupUnusedFile(?string $relativePath): void
    {
        $clean = ltrim((string) $relativePath, '/');
        if ($clean === '' || ! str_starts_with($clean, 'media/hanging-rack/')) {
            return;
        }

        $stillInRack = static::query()
            ->where('rack_image_webp', $clean)
            ->orWhere('rack_image_avif', $clean)
            ->exists();

        if ($stillInRack) {
            return;
        }

        $stillOnProduct = Product::query()
            ->where('rack_image_webp', $clean)
            ->orWhere('rack_image_avif', $clean)
            ->exists();

        if (! $stillOnProduct && is_file(public_path($clean))) {
            @unlink(public_path($clean));
        }
    }
}
