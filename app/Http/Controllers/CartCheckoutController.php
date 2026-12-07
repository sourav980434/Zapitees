<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Wishlist;
use App\Services\Modules\ModuleManager;
use App\Services\OrderService;
use App\Services\PricingAndTaxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CartCheckoutController extends Controller
{
    public function __construct(
        private readonly PricingAndTaxService $pricing,
        private readonly OrderService $orders,
        private readonly ModuleManager $modules,
    ) {}

    public function cartPage(Request $request): View
    {
        $hydrated = $this->hydrateCart($request);
        $paymentMethod = $request->query('method', $this->modules->isEnabled('razorpay') ? 'razorpay' : 'cod');
        $couponCode = $request->session()->get('zapitees_coupon');
        $totals = $this->pricing->calculateCart($hydrated, $paymentMethod, $couponCode);

        return view('storefront.cart', [
            'cartItems' => $hydrated,
            'totals' => $totals,
            'couponCode' => $couponCode,
            'openCheckout' => $request->boolean('checkout'),
            'wishlistProducts' => $this->wishlistProducts($request),
        ]);
    }

    public function addToCart(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['nullable', 'integer'],
            'product_id' => ['nullable', 'integer'],
            'size' => ['nullable', 'string'],
            'color' => ['nullable', 'string'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $variant = null;
        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::query()->with('product')->find($data['variant_id']);
        } elseif (! empty($data['product_id'])) {
            $query = ProductVariant::query()->with('product')->where('product_id', $data['product_id'])->where('is_active', true);
            if (! empty($data['size'])) {
                $query->where('size', strtoupper($data['size']));
            }
            if (! empty($data['color'])) {
                $query->where('color', $data['color']);
            }
            $variant = $query->first() ?? ProductVariant::query()->with('product')->where('product_id', $data['product_id'])->first();
        }

        if (! $variant || ! $variant->product || ! $variant->product->is_published) {
            return response()->json(['ok' => false, 'message' => 'Product variant is unavailable.'], 404);
        }

        $cart = $request->session()->get('zapitees_cart', []);
        $qty = max(1, (int) ($data['qty'] ?? 1));
        $currentQty = (int) ($cart[$variant->id]['qty'] ?? 0);
        if (($currentQty + $qty) > $variant->stock_qty) {
            return response()->json(['ok' => false, 'message' => "Only {$variant->stock_qty} left in stock for {$variant->size}."], 422);
        }

        $cart[$variant->id] = [
            'variant_id' => $variant->id,
            'product_id' => $variant->product_id,
            'qty' => $currentQty + $qty,
        ];

        $request->session()->put('zapitees_cart', $cart);
        $totalQty = array_sum(array_column($cart, 'qty'));

        return response()->json([
            'ok' => true,
            'message' => 'Added to cart',
            'total_qty' => $totalQty,
        ]);
    }

    public function updateCartQty(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'qty' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $cart = $request->session()->get('zapitees_cart', []);
        $vid = (int) $data['variant_id'];
        if ($data['qty'] <= 0) {
            unset($cart[$vid]);
        } elseif (isset($cart[$vid])) {
            $variant = ProductVariant::query()->find($vid);
            $maxStock = $variant ? $variant->stock_qty : 20;
            $cart[$vid]['qty'] = min((int) $data['qty'], max(1, $maxStock));
        }
        $request->session()->put('zapitees_cart', $cart);

        $hydrated = $this->hydrateCart($request);
        $totals = $this->pricing->calculateCart($hydrated, (string) $request->input('payment_method', 'razorpay'), $request->session()->get('zapitees_coupon'));

        return response()->json([
            'ok' => true,
            'total_qty' => array_sum(array_column($cart, 'qty')),
            'totals' => $totals,
        ]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        if (! $this->modules->isEnabled('coupons')) {
            return response()->json(['ok' => false, 'message' => 'Coupons module is disabled.'], 404);
        }

        $code = strtoupper(trim((string) $request->input('code', '')));
        if ($code === '') {
            $request->session()->forget('zapitees_coupon');

            return response()->json(['ok' => true, 'message' => 'Coupon removed.']);
        }

        $hydrated = $this->hydrateCart($request);
        $totals = $this->pricing->calculateCart($hydrated, (string) $request->input('payment_method', 'razorpay'), $code);
        if ($totals['applied_coupon'] === null) {
            return response()->json(['ok' => false, 'message' => $totals['coupon_error'] ?? 'Invalid coupon code.'], 422);
        }

        $request->session()->put('zapitees_coupon', $totals['applied_coupon']);

        return response()->json([
            'ok' => true,
            'message' => "Coupon {$totals['applied_coupon']} applied!",
            'totals' => $totals,
        ]);
    }

    public function toggleWishlist(Request $request): JsonResponse
    {
        if (! $this->modules->isEnabled('wishlist')) {
            return response()->json(['ok' => false, 'message' => 'Wishlist is turned off.'], 404);
        }

        $productId = (int) $request->validate(['product_id' => ['required', 'integer']])['product_id'];
        $ids = array_map('intval', $request->session()->get('zapitees_wishlist', []));

        if (in_array($productId, $ids, true)) {
            $ids = array_values(array_diff($ids, [$productId]));
            $added = false;
            Wishlist::query()->where('session_id', $request->session()->getId())->where('product_id', $productId)->delete();
        } else {
            $ids[] = $productId;
            $ids = array_values(array_unique($ids));
            $added = true;
            Wishlist::query()->firstOrCreate([
                'session_id' => $request->session()->getId(),
                'product_id' => $productId,
            ]);
        }

        $request->session()->put('zapitees_wishlist', $ids);

        return response()->json(['ok' => true, 'added' => $added, 'wishlist_ids' => $ids]);
    }

    public function checkPincode(Request $request): JsonResponse
    {
        $pincode = preg_replace('/\D+/', '', (string) $request->query('pincode', ''));
        $result = zp_drivers()->courier()->checkPincode($pincode);

        return response()->json($result, $result['serviceable'] ? 200 : 422);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'min:10', 'max:15']]);
        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) === 10) {
            $phone = '91'.$phone;
        }

        if (! $this->modules->isEnabled('sms_otp')) {
            $request->session()->put('zapitees_verified_phone', $phone);

            return response()->json([
                'ok' => true,
                'otp_required' => false,
                'phone' => $phone,
                'message' => 'SMS OTP module is OFF; continuing via express guest verification.',
            ]);
        }

        $otp = (string) random_int(1000, 9999);
        OtpCode::query()->create([
            'phone' => $phone,
            'code_hash' => Hash::make($otp),
            'purpose' => 'checkout',
            'expires_at' => now()->addMinutes(10),
        ]);

        zp_drivers()->sms()->sendOtp($phone, $otp);

        return response()->json([
            'ok' => true,
            'otp_required' => true,
            'phone' => $phone,
            'sandbox_hint' => $this->modules->mode('sms_otp') === 'sandbox' ? $otp : null,
            'message' => 'OTP sent to your mobile number.',
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) === 10) {
            $phone = '91'.$phone;
        }

        if (! $this->modules->isEnabled('sms_otp')) {
            $request->session()->put('zapitees_verified_phone', $phone);

            return response()->json(['ok' => true, 'verified' => true]);
        }

        $record = OtpCode::query()
            ->where('phone', $phone)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (! $record || ! Hash::check(trim($data['otp']), $record->code_hash)) {
            return response()->json(['ok' => false, 'message' => 'Invalid or expired OTP code.'], 422);
        }

        $record->update(['verified_at' => now()]);
        $request->session()->put('zapitees_verified_phone', $phone);

        return response()->json(['ok' => true, 'verified' => true]);
    }

    public function placeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:10', 'max:15'],
            'customer_email' => ['nullable', 'email', 'max:160'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'payment_method' => ['required', 'in:razorpay,cod,whatsapp'],
        ]);

        $hydrated = $this->hydrateCart($request);
        if (empty($hydrated)) {
            return response()->json(['ok' => false, 'message' => 'Your cart is empty.'], 422);
        }

        $method = $validated['payment_method'];
        if ($method === 'razorpay' && ! $this->modules->isEnabled('razorpay')) {
            return response()->json(['ok' => false, 'message' => 'Online payment (Razorpay) is currently disabled.'], 422);
        }
        if ($method === 'cod' && ! $this->modules->isEnabled('cod')) {
            return response()->json(['ok' => false, 'message' => 'Cash on Delivery is currently disabled.'], 422);
        }

        try {
            $order = $this->orders->createOrder(
                $hydrated,
                [
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'email' => $validated['customer_email'] ?? null,
                ],
                [
                    'full_name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'],
                    'line1' => $validated['line1'],
                    'line2' => $validated['line2'] ?? '',
                    'city' => $validated['city'],
                    'state' => $validated['state'],
                    'pincode' => $validated['pincode'],
                ],
                $method,
                $request->session()->get('zapitees_coupon')
            );
        } catch (Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        if ($method === 'razorpay') {
            $init = zp_drivers()->payment('razorpay')->initiatePayment([
                'amount_inr' => (float) $order->grand_total,
                'receipt' => $order->order_number,
            ]);

            if (! ($init['ok'] ?? false)) {
                return response()->json([
                    'ok' => false,
                    'order_number' => $order->order_number,
                    'message' => $init['reason'] ?? 'Razorpay gateway keys are not configured in Admin -> Modules.',
                ], 422);
            }

            return response()->json([
                'ok' => true,
                'gateway' => 'razorpay',
                'order_number' => $order->order_number,
                'razorpay_key_id' => $init['key_id'],
                'razorpay_order_id' => $init['order']['id'] ?? null,
                'amount_paise' => $init['order']['amount'] ?? (int) round($order->grand_total * 100),
                'verify_url' => route('checkout.razorpay.verify'),
            ]);
        }

        if ($method === 'whatsapp') {
            $request->session()->forget(['zapitees_cart', 'zapitees_coupon']);
            $waUrl = zp_drivers()->whatsapp()->buildOrderChatUrl(
                "Hi Zapitees! I placed order {$order->order_number} for Rs. {$order->grand_total} ({$order->items->count()} item(s))."
            );

            return response()->json([
                'ok' => true,
                'gateway' => 'whatsapp',
                'order_number' => $order->order_number,
                'whatsapp_url' => $waUrl,
                'redirect_url' => route('order.thank_you', $order->order_number),
            ]);
        }

        // COD succeeds cleanly right away
        $request->session()->forget(['zapitees_cart', 'zapitees_coupon']);

        return response()->json([
            'ok' => true,
            'gateway' => 'cod',
            'order_number' => $order->order_number,
            'redirect_url' => route('order.thank_you', $order->order_number),
        ]);
    }

    public function verifyRazorpay(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'order_number' => ['required', 'string'],
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        if (! zp_drivers()->payment('razorpay')->verifyCallback($payload)) {
            return response()->json(['ok' => false, 'message' => 'Payment signature verification failed.'], 422);
        }

        $order = Order::query()->where('order_number', $payload['order_number'])->firstOrFail();
        $this->orders->markPaid($order, 'razorpay', $payload['razorpay_payment_id'], $payload['razorpay_order_id'], $payload);
        $request->session()->forget(['zapitees_cart', 'zapitees_coupon']);

        return response()->json([
            'ok' => true,
            'redirect_url' => route('order.thank_you', $order->order_number),
        ]);
    }

    public function razorpayWebhook(Request $request): Response
    {
        if (! $this->modules->isEnabled('razorpay')) {
            return response('Disabled', 200);
        }

        $webhookSecret = (string) $this->modules->get('razorpay', 'webhook_secret', '');
        $sig = (string) $request->header('X-Razorpay-Signature', '');
        if ($webhookSecret !== '' && $sig !== '') {
            $expected = hash_hmac('sha256', $request->getContent(), $webhookSecret);
            if (! hash_equals($expected, $sig)) {
                return response('Invalid signature', 403);
            }
        }

        $data = $request->json()->all();
        $entity = $data['payload']['payment']['entity'] ?? null;
        if ($entity && ! empty($entity['notes']['order_number'])) {
            $order = Order::query()->where('order_number', $entity['notes']['order_number'])->first();
            if ($order && $order->payment_status !== 'paid' && ($data['event'] ?? '') === 'payment.captured') {
                $this->orders->markPaid($order, 'razorpay', (string) $entity['id'], $entity['order_id'] ?? null, $data);
            }
        }

        return response('OK', 200);
    }

    public function thankYou(string $orderNumber): View
    {
        $order = Order::query()->with(['items', 'invoice', 'statusHistory'])->where('order_number', $orderNumber)->firstOrFail();

        return view('storefront.thank-you', compact('order'));
    }

    public function downloadInvoice(string $orderNumber): Response
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $pdf = $this->orders->renderInvoicePdf($order);

        return $pdf->download("Zapitees-Invoice-{$order->order_number}.pdf");
    }

    public function subscribeNewsletter(Request $request): JsonResponse
    {
        if (! $this->modules->isEnabled('section_newsletter')) {
            return response()->json(['ok' => false, 'message' => 'Newsletter is disabled.'], 404);
        }

        $data = $request->validate(['email' => ['required', 'email', 'max:180']]);
        NewsletterSubscriber::query()->firstOrCreate(['email' => strtolower(trim($data['email']))]);

        return response()->json(['ok' => true, 'message' => 'Subscribed! Welcome to the Zapitees community.']);
    }

    public function submitReview(Request $request): RedirectResponse
    {
        if (! $this->modules->isEnabled('reviews')) {
            abort(404);
        }

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'author_name' => ['required', 'string', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'quote' => ['required', 'string', 'max:1000'],
        ]);

        $autoApprove = (bool) $this->modules->get('reviews', 'auto_approve', false);

        Review::query()->create([
            'product_id' => $data['product_id'],
            'author_name' => $data['author_name'],
            'rating' => $data['rating'],
            'quote' => $data['quote'],
            'is_verified_buyer' => false,
            'is_approved' => $autoApprove,
        ]);

        return back()->with('status', $autoApprove ? 'Thank you! Your review is live.' : 'Thank you! Your review has been submitted for moderation.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function hydrateCart(Request $request): array
    {
        $raw = $request->session()->get('zapitees_cart', []);
        if (empty($raw)) {
            return [];
        }

        $variants = ProductVariant::query()
            ->with('product.images')
            ->whereIn('id', array_keys($raw))
            ->get()
            ->keyBy('id');

        $hydrated = [];
        foreach ($raw as $vid => $entry) {
            $v = $variants->get($vid);
            if (! $v || ! $v->product) {
                continue;
            }
            $unit = (float) $v->sale_price > 0 ? (float) $v->sale_price : (float) $v->product->sale_price;
            $mrp = (float) $v->regular_price > 0 ? (float) $v->regular_price : (float) $v->product->regular_price;

            $hydrated[] = [
                'variant_id' => $v->id,
                'product_id' => $v->product_id,
                'slug' => $v->product->slug,
                'title' => $v->product->title,
                'sku' => $v->sku,
                'size' => $v->size,
                'color' => $v->color,
                'color_hex' => $v->color_hex,
                'qty' => max(1, (int) ($entry['qty'] ?? 1)),
                'unit_price' => $unit,
                'mrp' => max($unit, $mrp),
                'image' => $v->product->primaryImageUrl(320),
            ];
        }

        return $hydrated;
    }

    private function wishlistProducts(Request $request)
    {
        $ids = array_map('intval', $request->session()->get('zapitees_wishlist', []));
        if (empty($ids) || ! $this->modules->isEnabled('wishlist')) {
            return collect();
        }

        return Product::query()->with(['images', 'variants'])->whereIn('id', $ids)->get();
    }
}
