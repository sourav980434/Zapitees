<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\HangingRackItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\CatalogImporter;
use App\Services\MediaOptimizer;
use Database\Seeders\ModuleConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMediaManagementTest extends TestCase
{
    use RefreshDatabase;

    private array $cleanupPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleConfigSeeder::class);
        app(CatalogImporter::class)->import();
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanupPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_product_upload_auto_generates_responsive_webp_and_primary_switching(): void
    {
        $tmpRel = 'media/uploads/temp/test-upload-'.uniqid().'.png';
        $tmpAbs = public_path($tmpRel);
        if (! is_dir(dirname($tmpAbs))) {
            mkdir(dirname($tmpAbs), 0755, true);
        }
        $img = imagecreatetruecolor(800, 1000);
        imagepng($img, $tmpAbs);
        imagedestroy($img);
        $this->cleanupPaths[] = $tmpAbs;

        $product = Product::query()->firstOrFail();
        $encoded = app(MediaOptimizer::class)->processProductUpload($tmpRel, $product->media_slug);

        $this->assertNotNull($encoded);
        $this->assertSame(800, $encoded['width']);
        $this->assertNotEmpty($encoded['blur_data_uri']);
        foreach ([320, 640, 1080, 1600] as $tier) {
            $p = public_path($encoded["webp_{$tier}"]);
            $this->assertFileExists($p);
            $this->cleanupPaths[] = $p;
            if (! empty($encoded["avif_{$tier}"])) {
                $this->cleanupPaths[] = public_path($encoded["avif_{$tier}"]);
            }
        }

        // Setting a new image as primary clears previous primary flag on sibling images.
        $newImg = ProductImage::query()->create(array_merge($encoded, [
            'product_id' => $product->id,
            'role' => 'main',
            'is_primary' => true,
            'sort_order' => 0,
        ]));

        $this->assertSame(1, $product->images()->where('is_primary', true)->count());
        $this->assertSame($newImg->id, $product->images()->where('is_primary', true)->value('id'));
    }

    public function test_toggling_product_hanging_rack_syncs_and_deletes_cleanly_without_auto_crop(): void
    {
        // Legacy seed leaves 16 unlinked active rack items and 0 products attached.
        $this->assertSame(16, HangingRackItem::query()->whereNull('product_id')->where('is_active', true)->count());
        $this->assertSame(0, Product::query()->where('is_hanging_rack', true)->count());

        $tmpRel = 'media/uploads/temp/test-rack-'.uniqid().'.png';
        $tmpAbs = public_path($tmpRel);
        if (! is_dir(dirname($tmpAbs))) {
            mkdir(dirname($tmpAbs), 0755, true);
        }

        // Create a transparent 600x800 PNG (exact recommended 3:4 size)
        $img = imagecreatetruecolor(600, 800);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        $clear = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefilledrectangle($img, 0, 0, 600, 800, $clear);
        $red = imagecolorallocatealpha($img, 189, 0, 0, 0);
        imagefilledrectangle($img, 100, 100, 500, 700, $red);
        imagepng($img, $tmpAbs);
        imagedestroy($img);
        $this->cleanupPaths[] = $tmpAbs;

        $product = Product::query()->firstOrFail();

        // Toggle ON and upload transparent hanger photo on Product
        $product->update([
            'is_hanging_rack' => true,
            'rack_image_webp' => $tmpRel,
        ]);

        $fresh = $product->fresh();
        $this->assertTrue($fresh->is_hanging_rack);
        $this->assertStringContainsString('media/hanging-rack/rack-cutout-', $fresh->rack_image_webp);
        $this->assertFileExists(public_path($fresh->rack_image_webp));

        // Verify dimensions were NOT cropped and transparency was preserved
        [$savedW, $savedH] = getimagesize(public_path($fresh->rack_image_webp));
        $this->assertSame(600, $savedW);
        $this->assertSame(800, $savedH);

        // Edit page shows the upload field & recommended size when toggle is ON
        $admin = User::query()->where('email', 'admin@zapitees.com')->firstOrFail();
        $this->actingAs($admin)->get("/admin/products/{$fresh->id}/edit")
            ->assertOk()
            ->assertSee('Show on Hanging Rack')
            ->assertSee('Transparent Hanger Photo')
            ->assertSee('600 × 800 px');

        // Storefront displays the linked product price on the hanger rack
        $this->get('/')
            ->assertOk()
            ->assertSee('Fresh Off The')
            ->assertSee('STUDIO PICK')
            ->assertSee('₹'.number_format((float) $fresh->sale_price, 0));

        // Automatically appeared in the Hanging Rack menu list linked to this product
        $rackItem = HangingRackItem::query()->where('product_id', $fresh->id)->first();
        $this->assertNotNull($rackItem);
        $this->assertTrue($rackItem->is_active);
        $this->assertSame($fresh->rack_image_webp, $rackItem->rack_image_webp);

        $this->cleanupPaths[] = public_path($fresh->rack_image_webp);
        if ($fresh->rack_image_avif) {
            $this->cleanupPaths[] = public_path($fresh->rack_image_avif);
        }

        // Deleting from Hanging Rack menu keeps Product in Catalog and turns Product toggle OFF
        $rackItem->delete();
        $this->assertDatabaseHas('products', ['id' => $fresh->id, 'is_hanging_rack' => false]);
        $this->assertNull($product->fresh()->rack_image_webp);
        $this->assertFileDoesNotExist(public_path($fresh->rack_image_webp));
    }

    public function test_admin_hanging_rack_collection_banner_and_edit_product_pages_load(): void
    {
        $admin = User::query()->where('email', 'admin@zapitees.com')->firstOrFail();
        $product = Product::query()->firstOrFail();
        $collection = Collection::query()->firstOrFail();

        $this->actingAs($admin)->get('/admin/hanging-rack')->assertOk()->assertSee('Unlinked (Old Cutout)');
        $this->actingAs($admin)->get('/admin/collections')->assertOk()->assertSee($collection->name);
        $this->actingAs($admin)->get('/admin/banners')->assertOk();
        // Upload box stays hidden while Show on Hanging Rack toggle is OFF
        $this->actingAs($admin)->get("/admin/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('Show on Hanging Rack')
            ->assertDontSee('Transparent Hanger Photo');
    }
}
