<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AccountTrackingController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function trackOrder(Request $request): View
    {
        $orderNumber = trim((string) $request->query('order_number', ''));
        $phone = preg_replace('/\D+/', '', (string) $request->query('phone', ''));
        $order = null;
        $notFound = false;

        if ($orderNumber !== '' && $phone !== '') {
            $normalizedPhone = strlen($phone) === 10 ? '91'.$phone : $phone;
            $order = Order::query()
                ->with(['items', 'statusHistory', 'invoice', 'returns'])
                ->where('order_number', $orderNumber)
                ->where(function ($q) use ($phone, $normalizedPhone): void {
                    $q->where('customer_phone', $normalizedPhone)->orWhere('customer_phone', $phone);
                })
                ->first();
            $notFound = $order === null;
        }

        return view('storefront.track-order', compact('order', 'orderNumber', 'phone', 'notFound'));
    }

    public function account(Request $request): View
    {
        $phone = $request->session()->get('zapitees_verified_phone');
        $orders = collect();
        if ($phone) {
            $orders = Order::query()
                ->with(['items', 'returns', 'invoice'])
                ->where('customer_phone', $phone)
                ->latest()
                ->get();
        }

        $wishlistIds = array_map('intval', $request->session()->get('zapitees_wishlist', []));
        $wishlist = empty($wishlistIds)
            ? collect()
            : Product::query()->with(['images', 'variants'])->whereIn('id', $wishlistIds)->get();

        return view('storefront.account', compact('phone', 'orders', 'wishlist'));
    }

    public function lookupAccountPhone(Request $request): RedirectResponse
    {
        $phone = preg_replace('/\D+/', '', (string) $request->validate(['phone' => ['required', 'min:10']])['phone']);
        if (strlen($phone) === 10) {
            $phone = '91'.$phone;
        }
        $request->session()->put('zapitees_verified_phone', $phone);

        return redirect()->route('account');
    }

    public function submitReturn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_number' => ['required', 'string'],
            'phone' => ['required', 'string'],
            'type' => ['required', 'in:exchange,refund'],
            'reason' => ['required', 'string', 'max:255'],
            'requested_size' => ['nullable', 'string', 'max:10'],
            'payout_details' => ['nullable', 'string', 'max:255'],
        ]);

        $phone = preg_replace('/\D+/', '', $data['phone']);
        if (strlen($phone) === 10) {
            $phone = '91'.$phone;
        }

        $order = Order::query()
            ->where('order_number', $data['order_number'])
            ->where('customer_phone', $phone)
            ->firstOrFail();

        try {
            $rma = $this->orders->requestReturn(
                $order,
                $data['type'],
                $data['reason'],
                $data['requested_size'] ?? null,
                $data['payout_details'] ?? null
            );

            return back()->with('status', "Return request {$rma->rma_number} submitted successfully.");
        } catch (Throwable $e) {
            return back()->withErrors(['return' => $e->getMessage()]);
        }
    }
}
