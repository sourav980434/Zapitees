<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Modules\Drivers\ManualCourierFallback;
use App\Services\Modules\Drivers\NullPaymentDriver;
use App\Services\Modules\Drivers\NullSmsFallback;
use App\Services\Modules\ModuleManager;
use Database\Seeders\ModuleConfigSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ModuleConfigSeeder::class);
    }

    public function test_module_toggles_persist_and_encrypt_secrets(): void
    {
        $manager = app(ModuleManager::class);

        $manager->set('razorpay', true, 'sandbox', [
            'key_id' => 'rzp_test_123456',
            'key_secret' => 'super_secret_key_abc',
        ]);

        $this->assertTrue($manager->isEnabled('razorpay'));
        $this->assertSame('rzp_test_123456', $manager->get('razorpay', 'key_id'));
        $this->assertSame('super_secret_key_abc', $manager->get('razorpay', 'key_secret'));

        // Public flags must never contain secret values.
        $publicJson = json_encode($manager->publicFlags());
        $this->assertStringNotContainsString('super_secret_key_abc', (string) $publicJson);

        // Toggle OFF cleanly disables driver.
        $manager->toggle('razorpay', false);
        $this->assertFalse($manager->isEnabled('razorpay'));
        $this->assertInstanceOf(NullPaymentDriver::class, zp_drivers()->payment('razorpay'));
    }

    public function test_disabled_external_modules_degrade_to_safe_fallbacks(): void
    {
        $manager = app(ModuleManager::class);
        $manager->toggle('shiprocket', false);
        $manager->toggle('sms_otp', false);

        $courier = zp_drivers()->courier();
        $this->assertInstanceOf(ManualCourierFallback::class, $courier);

        $edd = $courier->checkPincode('700075');
        $this->assertTrue($edd['serviceable']);
        $this->assertSame('manual_fallback', $edd['source']);

        $sms = zp_drivers()->sms();
        $this->assertInstanceOf(NullSmsFallback::class, $sms);
        $this->assertTrue($sms->sendOtp('9804349061', '1234'));
    }

    public function test_module_middleware_blocks_disabled_route_and_maintenance_guard_keeps_admin_open(): void
    {
        Route::middleware(['web', 'module:wishlist'])->get('/_test-wishlist', fn () => 'ok');

        $manager = app(ModuleManager::class);
        $manager->toggle('wishlist', false);
        $this->get('/_test-wishlist')->assertNotFound();

        $manager->toggle('wishlist', true);
        $this->get('/_test-wishlist')->assertOk()->assertSee('ok');

        // Maintenance guard blocks storefront when ON, leaves /admin/login accessible.
        $manager->toggle('maintenance_mode', true);
        $this->get('/')->assertStatus(503);
        $this->get('/admin/login')->assertOk();

        $manager->toggle('maintenance_mode', false);
    }

    public function test_admin_can_access_module_manager_page_while_non_admin_is_blocked(): void
    {
        $admin = User::query()->where('email', 'admin@zapitees.com')->firstOrFail();
        $this->actingAs($admin)->get('/admin/module-manager')->assertOk()->assertSee('Modules & Integrations Switchboard');

        $customer = User::factory()->create(['is_admin' => false]);
        $this->actingAs($customer)->get('/admin/module-manager')->assertForbidden();
    }
}
