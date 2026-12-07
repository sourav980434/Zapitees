<x-layouts.storefront title="Shopping Bag & Express Checkout" :compactFooter="true">
    @php
        $razorpayOn = zp_module('razorpay');
        $codOn = zp_module('cod');
        $whatsappOn = zp_module('whatsapp_api');
        $smsOtpOn = zp_module('sms_otp');
        $defaultMethod = $razorpayOn ? 'razorpay' : ($codOn ? 'cod' : 'whatsapp');
    @endphp

    <div class="max-w-6xl mx-auto px-4 md:px-6 py-10 space-y-8"
         x-data="{
            items: {{ json_encode($cartItems) }},
            totals: {{ json_encode($totals) }},
            couponInput: {{ json_encode($couponCode ?? '') }},
            couponMsg: '',
            paymentMethod: {{ json_encode($defaultMethod) }},
            checkoutOpen: {{ $openCheckout ? 'true' : 'false' }},
            checkoutLoading: false,
            step: {{ $smsOtpOn ? "'phone'" : "'address'" }},
            phone: '',
            otp: '',
            otpHint: '',
            address: {
                customer_name: '',
                customer_email: '',
                line1: '',
                line2: '',
                city: '',
                state: 'West Bengal',
                pincode: ''
            },
            orderError: '',
            submitting: false,
            get payableNow() {
                const base = Number(this.totals.subtotal || 0) - Number(this.totals.discount_total || 0) + Number(this.totals.shipping_fee || 0);
                return Math.max(0, base + (this.paymentMethod === 'cod' ? {{ (int) zp_module_config('cod', 'fee_inr', 80) }} : 0));
            },

            async updateQty(variantId, nextQty) {
                const res = await fetch('/api/cart/update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                    body: JSON.stringify({ variant_id: variantId, qty: Math.max(0, nextQty), payment_method: this.paymentMethod })
                });
                const d = await res.json();
                if (d.ok) {
                    if (nextQty <= 0) {
                        this.items = this.items.filter(i => i.variant_id !== variantId);
                    } else {
                        const row = this.items.find(i => i.variant_id === variantId);
                        if (row) row.qty = nextQty;
                    }
                    this.totals = d.totals;
                    window.ZapiteesStore.cartCount = Number(d.total_qty || 0);
                    window.ZapiteesStore.syncBadges();
                }
            },

            async applyCoupon() {
                const res = await fetch('/api/coupon/apply', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                    body: JSON.stringify({ code: this.couponInput, payment_method: this.paymentMethod })
                });
                const d = await res.json();
                this.couponMsg = d.message || '';
                if (d.totals) this.totals = d.totals;
            },

            openExpressModal() {
                this.checkoutOpen = true;
                this.checkoutLoading = true;
                setTimeout(() => { this.checkoutLoading = false; }, 650);
            },

            async sendOtpStep() {
                this.orderError = '';
                const res = await fetch('{{ route('checkout.send_otp') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                    body: JSON.stringify({ phone: this.phone })
                });
                const d = await res.json();
                if (!res.ok || !d.ok) { this.orderError = d.message || 'Check phone number'; return; }
                if (!d.otp_required) {
                    this.step = 'address';
                } else {
                    this.otpHint = d.sandbox_hint || '';
                    this.step = 'otp';
                }
            },

            async verifyOtpStep() {
                this.orderError = '';
                const res = await fetch('{{ route('checkout.verify_otp') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                    body: JSON.stringify({ phone: this.phone, otp: this.otp })
                });
                const d = await res.json();
                if (!res.ok || !d.ok) { this.orderError = d.message || 'Invalid OTP'; return; }
                this.step = 'address';
            },

            async submitFinalOrder() {
                this.orderError = '';
                this.submitting = true;
                const res = await fetch('{{ route('checkout.place_order') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                    body: JSON.stringify({
                        ...this.address,
                        customer_phone: this.phone,
                        payment_method: this.paymentMethod
                    })
                });
                const d = await res.json();
                this.submitting = false;
                if (!res.ok || !d.ok) {
                    this.orderError = d.message || 'Could not place order. Check fields.';
                    return;
                }
                if (d.gateway === 'razorpay' && typeof window.Razorpay !== 'undefined') {
                    const rzp = new window.Razorpay({
                        key: d.razorpay_key_id,
                        amount: d.amount_paise,
                        currency: 'INR',
                        name: 'ZAPITEES',
                        order_id: d.razorpay_order_id,
                        handler: async (resp) => {
                            const vr = await fetch(d.verify_url, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': window.ZapiteesStore.csrf() },
                                body: JSON.stringify({ order_number: d.order_number, ...resp })
                            });
                            const vd = await vr.json();
                            if (vd.redirect_url) window.location = vd.redirect_url;
                        }
                    });
                    rzp.open();
                    return;
                }
                if (d.gateway === 'whatsapp' && d.whatsapp_url) {
                    window.open(d.whatsapp_url, '_blank');
                }
                if (d.redirect_url) {
                    window.location = d.redirect_url;
                }
            }
         }">

        <div class="flex items-center justify-between border-b border-neutral-200 pb-4">
            <h1 class="font-headline font-black text-3xl uppercase">Your Shopping Bag</h1>
            <a href="{{ route('shop') }}" class="text-xs font-bold uppercase underline hover:text-[var(--zp-maroon)]">Continue Shopping</a>
        </div>

        <template x-if="items.length === 0">
            <div class="py-20 text-center bg-[var(--zp-surface)] rounded-2xl space-y-4">
                <span class="material-symbols-outlined text-5xl text-neutral-400">shopping_bag</span>
                <h2 class="font-headline font-bold text-xl">Your bag is empty</h2>
                <a href="{{ route('shop') }}" class="inline-block px-7 py-3 rounded-full bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider">
                    Shop All Tees
                </a>
            </div>
        </template>

        <template x-if="items.length > 0">
            <div class="space-y-8">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-neutral-200 text-[11px] font-bold uppercase tracking-widest text-neutral-500">
                                <th class="pb-3">Product</th>
                                <th class="pb-3">Quantity</th>
                                <th class="pb-3 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            <template x-for="item in items" :key="item.variant_id">
                                <tr>
                                    <td class="py-5 pr-4">
                                        <div class="flex items-center gap-4">
                                            <img :src="item.image" :alt="item.title" class="w-20 h-24 rounded-lg object-cover bg-[var(--zp-surface)] border border-neutral-200 shrink-0">
                                            <div class="space-y-1">
                                                <a :href="`/products/${item.slug}`" class="font-bold text-sm hover:text-[var(--zp-maroon)]" x-text="item.title"></a>
                                                <div class="text-xs text-neutral-500">Rs. <span x-text="item.unit_price"></span> &bull; Color: <span x-text="item.color"></span> &bull; Size: <strong x-text="item.size"></strong></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="inline-flex items-center border border-neutral-300 rounded-lg h-9 px-1">
                                                <button type="button" @click="updateQty(item.variant_id, item.qty - 1)" class="w-7 h-7 font-bold">-</button>
                                                <span class="w-7 text-center text-xs font-bold" x-text="item.qty"></span>
                                                <button type="button" @click="updateQty(item.variant_id, item.qty + 1)" class="w-7 h-7 font-bold">+</button>
                                            </div>
                                            <button type="button" @click="updateQty(item.variant_id, 0)" class="text-neutral-400 hover:text-[var(--zp-crimson)]" aria-label="Remove">
                                                <span class="material-symbols-outlined text-lg">delete</span>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-5 text-right font-bold text-sm">
                                        Rs. <span x-text="(item.unit_price * item.qty).toFixed(0)"></span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Coupon + Totals --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start pt-4 border-t border-neutral-200">
                    <div>
                        @module('coupons')
                            <div class="flex gap-2 max-w-sm">
                                <input type="text" x-model="couponInput" placeholder="Enter coupon code"
                                       class="flex-1 rounded-lg border border-neutral-300 px-3 py-2 text-xs uppercase">
                                <button type="button" @click="applyCoupon()"
                                        class="px-4 py-2 rounded-lg bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase">
                                    Apply
                                </button>
                            </div>
                            <p x-show="couponMsg" x-text="couponMsg" class="text-xs font-semibold text-[var(--zp-maroon)] mt-1.5"></p>
                        @endmodule
                    </div>

                    <div class="md:ml-auto w-full max-w-sm space-y-3 text-right">
                        <div class="flex justify-between text-sm">
                            <span class="text-neutral-600">Subtotal</span>
                            <span class="font-bold">Rs. <span x-text="totals.subtotal"></span> INR</span>
                        </div>
                        <div x-show="totals.discount_total > 0" class="flex justify-between text-sm text-[#15803D] font-semibold">
                            <span>Coupon Discount</span>
                            <span>- Rs. <span x-text="totals.discount_total"></span></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-neutral-600">Shipping</span>
                            <span class="font-semibold text-[#15803D]" x-text="totals.shipping_fee > 0 ? 'Rs. ' + totals.shipping_fee : 'FREE'"></span>
                        </div>
                        <div class="flex justify-between items-baseline text-lg font-black border-t border-neutral-200 pt-3">
                            <span>Estimated total</span>
                            <span>Rs. <span x-text="totals.grand_total"></span> INR</span>
                        </div>
                        <p class="text-xs text-neutral-500">Taxes &amp; GST included. Free shipping across India.</p>
                        <button type="button" @click="openExpressModal()"
                                class="w-full py-3.5 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white font-bold text-sm uppercase tracking-wider shadow-lg transition cursor-pointer">
                            Check out
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Express Checkout Modal --}}
        <div x-show="checkoutOpen" x-cloak class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white w-full max-w-md rounded-2xl overflow-hidden shadow-2xl border border-neutral-200">
                <div class="px-5 py-3.5 flex items-center justify-between border-b border-neutral-200">
                    <button type="button" @click="checkoutOpen = false" class="text-neutral-600 hover:text-black flex items-center gap-1 text-xs font-bold">
                        <span class="material-symbols-outlined text-lg">arrow_back</span> Back
                    </button>
                    <span class="font-headline font-black text-base tracking-tight">ZAPITEES CHECKOUT</span>
                    <span class="text-[10px] px-2 py-0.5 rounded bg-[var(--zp-surface)] font-bold">Express</span>
                </div>

                <div class="bg-black text-white text-[11px] font-semibold text-center py-1.5">
                    Please complete this step before continuing
                </div>

                <template x-if="checkoutLoading">
                    <div class="p-10 text-center space-y-3">
                        <div class="w-9 h-9 border-4 border-neutral-200 border-t-[var(--zp-maroon)] rounded-full animate-spin mx-auto"></div>
                        <p class="text-sm font-semibold text-neutral-700">Getting your cart details…</p>
                    </div>
                </template>

                <template x-if="!checkoutLoading">
                    <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
                        {{-- Collapsible Summary --}}
                        <div class="p-3 rounded-xl bg-[var(--zp-surface)] flex items-center justify-between text-xs font-bold">
                            <span x-text="`${items.length} item(s) in bag`"></span>
                            <span>Payable: ₹<span x-text="payableNow.toFixed(0)"></span></span>
                        </div>

                        <p x-show="orderError" x-text="orderError" class="p-2.5 rounded-lg bg-red-50 text-[var(--zp-crimson)] text-xs font-semibold"></p>

                        {{-- Step 1: Mobile Phone (+91) --}}
                        <div x-show="step === 'phone'" class="space-y-3">
                            <label class="block text-xs font-bold uppercase text-neutral-700">Enter Mobile Number</label>
                            <div class="flex rounded-xl border border-neutral-300 overflow-hidden">
                                <span class="px-3 py-2.5 bg-neutral-100 text-xs font-bold text-neutral-700">+91</span>
                                <input type="tel" x-model="phone" maxlength="10" placeholder="98XXXXXXXX" class="flex-1 px-3 py-2 text-sm focus:outline-none">
                            </div>
                            <button type="button" @click="sendOtpStep()" class="w-full py-3 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider">
                                Continue
                            </button>
                        </div>

                        {{-- Step 2: OTP Challenge (only when sms_otp module ON) --}}
                        <div x-show="step === 'otp'" class="space-y-3">
                            <label class="block text-xs font-bold uppercase text-neutral-700">Verify 4-Digit OTP</label>
                            <input type="text" x-model="otp" maxlength="6" placeholder="Enter OTP" class="w-full rounded-xl border border-neutral-300 px-3 py-2.5 text-sm">
                            <p x-show="otpHint" class="text-[11px] text-[var(--zp-maroon)] font-semibold">Sandbox OTP: <span x-text="otpHint"></span></p>
                            <button type="button" @click="verifyOtpStep()" class="w-full py-3 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider">
                                Verify &amp; Continue
                            </button>
                        </div>

                        {{-- Step 3: Shipping Address & Payment Method --}}
                        <form x-show="step === 'address'" @submit.prevent="submitFinalOrder()" class="space-y-3">
                            @if (! $smsOtpOn)
                                <input type="tel" x-model="phone" required placeholder="10-Digit Mobile Number (+91)" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                            @endif
                            <input type="text" x-model="address.customer_name" required placeholder="Full Name" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                            <input type="email" x-model="address.customer_email" placeholder="Email (for GST invoice)" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                            <input type="text" x-model="address.line1" required placeholder="House / Flat / Street Address" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" x-model="address.city" required placeholder="City" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                                <input type="text" x-model="address.state" required placeholder="State" class="rounded-lg border border-neutral-300 px-3 py-2 text-xs">
                            </div>
                            <input type="text" x-model="address.pincode" required maxlength="6" placeholder="6-Digit Pincode" class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs">

                            <div class="space-y-2 pt-1">
                                <div class="text-xs font-bold uppercase text-neutral-700">Payment Method</div>

                                @if ($razorpayOn)
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer"
                                           :class="paymentMethod === 'razorpay' ? 'border-[var(--zp-maroon)] bg-red-50/40' : 'border-neutral-200'">
                                        <div class="flex items-center gap-2 text-xs font-bold">
                                            <input type="radio" value="razorpay" x-model="paymentMethod">
                                            <span>Pay Online (UPI / Cards / Netbanking)</span>
                                        </div>
                                        <span class="text-[11px] font-bold text-[#15803D]">No Extra Fee</span>
                                    </label>
                                @endif

                                @if ($codOn)
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer"
                                           :class="paymentMethod === 'cod' ? 'border-[var(--zp-maroon)] bg-red-50/40' : 'border-neutral-200'">
                                        <div class="flex items-center gap-2 text-xs font-bold">
                                            <input type="radio" value="cod" x-model="paymentMethod">
                                            <span>Cash on Delivery (Max ₹{{ (int) zp_module_config('cod', 'max_order_inr', 3000) }})</span>
                                        </div>
                                        <span class="text-[11px] font-bold text-neutral-600">+₹{{ (int) zp_module_config('cod', 'fee_inr', 80) }} Fee</span>
                                    </label>
                                @endif

                                @if ($whatsappOn)
                                    <label class="flex items-center justify-between p-2.5 rounded-xl border cursor-pointer"
                                           :class="paymentMethod === 'whatsapp' ? 'border-[var(--zp-maroon)] bg-red-50/40' : 'border-neutral-200'">
                                        <div class="flex items-center gap-2 text-xs font-bold">
                                            <input type="radio" value="whatsapp" x-model="paymentMethod">
                                            <span>Confirm via WhatsApp Order</span>
                                        </div>
                                        <span class="text-[11px] font-bold text-[#15803D]">Instant</span>
                                    </label>
                                @endif
                            </div>

                            <button type="submit" :disabled="submitting"
                                    class="w-full py-3 rounded-xl bg-black hover:bg-[var(--zp-maroon)] text-white text-xs font-bold uppercase tracking-wider shadow transition">
                                <span x-text="submitting ? 'Placing Order...' : 'Complete Order'"></span>
                            </button>
                        </form>

                        <div class="pt-3 border-t border-neutral-200 grid grid-cols-4 gap-1 text-center text-[10px] text-neutral-500 font-semibold">
                            <div>PCI DSS</div>
                            <div>Secure Pay</div>
                            <div>72h Dispatch</div>
                            <div>Verified</div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    @module('razorpay')
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endmodule
</x-layouts.storefront>
