<?php

use App\Http\Controllers\AccountTrackingController;
use App\Http\Controllers\CartCheckoutController;
use App\Http\Controllers\StorefrontController;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Core Storefront Pages
Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/shop', [StorefrontController::class, 'shop'])->name('shop');
Route::get('/search', [StorefrontController::class, 'shop'])->name('search');
Route::get('/collections/{slug}', [StorefrontController::class, 'collection'])->name('collection.show');
Route::get('/products/{slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/page/{slug}', [StorefrontController::class, 'page'])->name('page.show');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');

// Cart & Express Checkout
Route::get('/cart', [CartCheckoutController::class, 'cartPage'])->name('cart');
Route::post('/api/cart/add', [CartCheckoutController::class, 'addToCart'])->name('api.cart.add');
Route::post('/api/cart/update', [CartCheckoutController::class, 'updateCartQty'])->name('api.cart.update');
Route::post('/api/coupon/apply', [CartCheckoutController::class, 'applyCoupon'])->middleware('module:coupons')->name('api.coupon.apply');
Route::post('/api/wishlist/toggle', [CartCheckoutController::class, 'toggleWishlist'])->middleware('module:wishlist')->name('api.wishlist.toggle');
Route::get('/api/pincode-check', [CartCheckoutController::class, 'checkPincode'])->name('api.pincode');
Route::post('/api/newsletter', [CartCheckoutController::class, 'subscribeNewsletter'])->middleware('module:section_newsletter')->name('api.newsletter');
Route::post('/reviews', [CartCheckoutController::class, 'submitReview'])->middleware('module:reviews')->name('reviews.store');

Route::post('/checkout/send-otp', [CartCheckoutController::class, 'sendOtp'])->name('checkout.send_otp');
Route::post('/checkout/verify-otp', [CartCheckoutController::class, 'verifyOtp'])->name('checkout.verify_otp');
Route::post('/checkout/place-order', [CartCheckoutController::class, 'placeOrder'])->name('checkout.place_order');
Route::post('/checkout/razorpay/verify', [CartCheckoutController::class, 'verifyRazorpay'])->name('checkout.razorpay.verify');
Route::post('/webhooks/razorpay', [CartCheckoutController::class, 'razorpayWebhook'])->name('webhooks.razorpay');

Route::get('/order/{orderNumber}/thank-you', [CartCheckoutController::class, 'thankYou'])->name('order.thank_you');
Route::get('/order/{orderNumber}/invoice.pdf', [CartCheckoutController::class, 'downloadInvoice'])->name('order.invoice');

// Guest Order Tracking, Customer Account & Returns
Route::get('/track-order', [AccountTrackingController::class, 'trackOrder'])->middleware('module:guest_tracking')->name('track_order');
Route::get('/account', [AccountTrackingController::class, 'account'])->name('account');
Route::post('/account/lookup', [AccountTrackingController::class, 'lookupAccountPhone'])->name('account.lookup');
Route::post('/returns/submit', [AccountTrackingController::class, 'submitReturn'])->middleware('module:returns_exchange')->name('returns.submit');

// Legacy WordPress 301 Redirect Fallback (zero DB cost on valid storefront routes)
Route::fallback(function (Request $request) {
    if (zp_module('seo_redirects') && $request->isMethod('GET')) {
        $rawUri = strtok($request->getRequestUri(), '?') ?: '/';
        $normalized = '/'.trim($rawUri, '/');
        $decoded = '/'.trim(urldecode($rawUri), '/');

        $redirect = Redirect::query()
            ->where('is_active', true)
            ->whereIn('from_path', array_unique([$rawUri, $normalized, $decoded, $normalized.'/', $decoded.'/']))
            ->first();

        if ($redirect) {
            $redirect->increment('hits');

            return redirect($redirect->to_path, (int) ($redirect->status_code ?: 301));
        }
    }

    abort(404);
});
