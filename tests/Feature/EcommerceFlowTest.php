<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Redirect;
use App\Models\SizeChart;
use App\Models\User;
use App\Services\CatalogImporter;
use App\Services\Modules\ModuleManager;
use App\Services\OrderService;
use App\Services\PricingAndTaxService;
use Database\Seeders\ModuleConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleConfigSeeder::class);
        app(CatalogImporter::class)->import();
    }

    public function test_all_89_products_360_variants_and_pages_load_cleanly(): void
    {
        $this->assertSame(89, Product::query()->count());
        $this->assertSame(360, ProductVariant::query()->count());
        $this->assertSame(8, SizeChart::query()->count());
        $this->assertGreaterThanOrEqual(89, Redirect::query()->count());

        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('ZAPITEES')
            ->assertSee('TELL YOUR STORY')
            ->assertSee('#840000')
            ->assertSee('announcement-marquee-track')
            ->assertSee('FREE SHIPPING ACROSS INDIA')
            ->assertSee('7-DAY EASY EXCHANGE & RETURN')
            ->assertSee('||')
            ->assertDontSee('announcement-prev')
            ->assertDontSee('RealURBAN');

        $this->get('/shop')
            ->assertOk()
            ->assertSee('All T-Shirts')
            ->assertSee('announcement-marquee-track')
            ->assertSee('||');
        $this->get('/collections/bengali-kolkata-editions')->assertOk();

        $firstProduct = Product::query()->firstOrFail();
        $this->get(route('product.show', $firstProduct->slug))
            ->assertOk()
            ->assertSee($firstProduct->title)
            ->assertSee('Inclusive of all taxes');

        $this->get('/page/shipping-policy')->assertOk()->assertSee('72 hours');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    }

    public function test_legacy_wordpress_url_performs_301_redirect_when_module_enabled(): void
    {
        $redirect = Redirect::query()->firstOrFail();
        $this->get($redirect->from_path)
            ->assertStatus(301)
            ->assertRedirect($redirect->to_path);

        // Toggle SEO redirects OFF cleanly skips redirect
        app(ModuleManager::class)->toggle('seo_redirects', false);
        $this->get($redirect->from_path)->assertNotFound();
    }

    public function test_cart_coupon_cod_gst_split_stock_and_pdf_invoice_work_end_to_end(): void
    {
        $variant = ProductVariant::query()->with('product')->firstOrFail();
        $initialStock = $variant->stock_qty;

        // Add to cart via JSON endpoint
        $this->postJson(route('api.cart.add'), ['variant_id' => $variant->id, 'qty' => 2])
            ->assertOk()
            ->assertJson(['ok' => true, 'total_qty' => 2]);

        Coupon::query()->create([
            'code' => 'KOLKATA10',
            'type' => 'percent',
            'value' => 10,
            'min_cart_total' => 200,
            'is_active' => true,
        ]);

        $this->postJson(route('api.coupon.apply'), ['code' => 'KOLKATA10'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        // Test intra-state CGST+SGST vs inter-state IGST calculation
        $pricing = app(PricingAndTaxService::class);
        $line = [['variant_id' => $variant->id, 'unit_price' => 500, 'mrp' => 999, 'qty' => 1]];
        $wb = $pricing->calculateCart($line, 'cod', 'KOLKATA10', 'West Bengal');
        $mh = $pricing->calculateCart($line, 'cod', 'KOLKATA10', 'Maharashtra');

        $this->assertTrue($wb['is_intra_state']);
        $this->assertGreaterThan(0, $wb['cgst_total']);
        $this->assertGreaterThan(0, $wb['sgst_total']);
        $this->assertSame(0.0, $wb['igst_total']);
        $this->assertSame(80.0, $wb['cod_fee']);

        $this->assertFalse($mh['is_intra_state']);
        $this->assertSame(0.0, $mh['cgst_total']);
        $this->assertGreaterThan(0, $mh['igst_total']);

        // Place COD order via checkout endpoint
        $orderRes = $this->postJson(route('checkout.place_order'), [
            'customer_name' => 'Arjun Sen',
            'customer_phone' => '9804349061',
            'customer_email' => 'arjun@example.com',
            'line1' => '12B Park Street',
            'city' => 'Kolkata',
            'state' => 'West Bengal',
            'pincode' => '700016',
            'payment_method' => 'cod',
        ]);
        $orderRes->assertOk()->assertJson(['ok' => true, 'gateway' => 'cod']);

        $orderNumber = $orderRes->json('order_number');
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();

        // Stock decremented atomically
        $this->assertSame($initialStock - 2, $variant->fresh()->stock_qty);

        // Thank you & PDF GST Invoice download
        $this->get(route('order.thank_you', $orderNumber))->assertOk()->assertSee($orderNumber);
        $this->get(route('order.invoice', $orderNumber))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Guest order tracking works
        $this->get(route('track_order', ['order_number' => $orderNumber, 'phone' => '9804349061']))
            ->assertOk()
            ->assertSee($orderNumber);

        // Submit return request
        $this->post(route('returns.submit'), [
            'order_number' => $orderNumber,
            'phone' => '919804349061',
            'type' => 'exchange',
            'requested_size' => 'L',
            'reason' => 'Need slightly looser fit',
        ])->assertSessionHas('status');

        // Cancellation restores stock cleanly
        app(OrderService::class)->transitionStatus($order, 'cancelled', 'Test cancel');
        $this->assertSame($initialStock, $variant->fresh()->stock_qty);
    }

    public function test_admin_can_load_all_filament_pages_including_theme_settings(): void
    {
        $admin = User::query()->where('email', 'admin@zapitees.com')->firstOrFail();
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/products')->assertOk();
        $this->actingAs($admin)->get('/admin/orders')->assertOk();
        $this->actingAs($admin)->get('/admin/theme-settings')->assertOk()->assertSee('Theme Tokens');
    }
}
