<?php

namespace App\Console\Commands;

use App\Models\HangingRackItem;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class TransitionHangingRackCommand extends Command
{
    protected $signature = 'zapitees:transition-hanging-rack';

    protected $description = 'Move the 16 active rack cutouts into unlinked HangingRackItems, disconnect all products, and remove old unused cutout files.';

    public function handle(): int
    {
        $rackDir = public_path('media/hanging-rack');
        if (! is_dir($rackDir)) {
            mkdir($rackDir, 0755, true);
        }

        $migrated = 0;

        if (HangingRackItem::query()->count() === 0) {
            $activeProducts = Product::query()
                ->where('is_hanging_rack', true)
                ->whereNotNull('rack_image_webp')
                ->orderBy('sort_order')
                ->get();

            foreach ($activeProducts as $index => $product) {
                $slug = Str::limit(Str::slug($product->slug ?: $product->title), 56, '');
                $webpDestRel = "media/hanging-rack/rack-cutout-{$slug}.webp";
                $avifDestRel = null;

                $webpSrcAbs = public_path(ltrim((string) $product->rack_image_webp, '/'));
                if (! is_file($webpSrcAbs)) {
                    continue;
                }

                copy($webpSrcAbs, public_path($webpDestRel));

                if (! empty($product->rack_image_avif)) {
                    $avifSrcAbs = public_path(ltrim((string) $product->rack_image_avif, '/'));
                    if (is_file($avifSrcAbs)) {
                        $candidateAvif = "media/hanging-rack/rack-cutout-{$slug}.avif";
                        copy($avifSrcAbs, public_path($candidateAvif));
                        $avifDestRel = $candidateAvif;
                    }
                }

                HangingRackItem::query()->create([
                    'product_id' => null,
                    'title' => $product->title,
                    'rack_image_webp' => $webpDestRel,
                    'rack_image_avif' => $avifDestRel,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]);
                $migrated++;
            }
        }

        // Disconnect all 89 products cleanly from old hanging rack cutouts.
        $disconnectedProducts = Product::query()->update([
            'is_hanging_rack' => false,
            'rack_image_webp' => null,
            'rack_image_avif' => null,
        ]);

        // Delete all old per-product rack-cutout files from public/media/products/.
        $deletedFiles = 0;
        $productsMediaRoot = public_path('media/products');
        if (is_dir($productsMediaRoot)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($productsMediaRoot, RecursiveDirectoryIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if ($file->isFile() && str_starts_with(strtolower($file->getFilename()), 'rack-cutout')) {
                    if (@unlink($file->getPathname())) {
                        $deletedFiles++;
                    }
                }
            }
        }

        $this->info("Migrated active items to HangingRackItem (unlinked): {$migrated}");
        $this->info("Disconnected products count: {$disconnectedProducts}");
        $this->info("Deleted old cutout files from media/products: {$deletedFiles}");

        return self::SUCCESS;
    }
}
