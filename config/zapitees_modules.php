<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Zapitees Modular Registry & External Integrations
    |--------------------------------------------------------------------------
    | Every module listed here can be toggled ON/OFF and configured at runtime
    | from Admin -> Modules & Integrations (stored in `module_configs` table),
    | or overridden at boot level via .env (`ZP_MODULE_<KEY>=true|false`).
    */

    'env_override_prefix' => 'ZP_MODULE_',

    'groups' => [
        'external' => 'External Services & APIs',
        'business' => 'Checkout, Tax & Business Rules',
        'storefront' => 'Storefront UI Sections',
    ],

    'modules' => [
        // =====================================================================
        // GROUP 1: EXTERNAL SERVICES & 3RD-PARTY INTEGRATIONS
        // =====================================================================
        'razorpay' => [
            'name' => 'Razorpay Payments',
            'group' => 'external',
            'description' => 'UPI, Cards, Netbanking, Wallets & Webhook verification. When OFF, Online Payment is hidden at checkout.',
            'default_enabled' => true,
            'has_mode' => true,
            'default_mode' => 'sandbox',
            'fallback_note' => 'Falls back to COD (if enabled) or WhatsApp/Manual order.',
            'fields' => [
                'key_id' => ['label' => 'Key ID', 'type' => 'text', 'secret' => false, 'placeholder' => 'rzp_test_...'],
                'key_secret' => ['label' => 'Key Secret', 'type' => 'secret', 'secret' => true, 'placeholder' => 'Encrypted secret'],
                'webhook_secret' => ['label' => 'Webhook Secret', 'type' => 'secret', 'secret' => true, 'placeholder' => 'Webhook signing secret'],
            ],
        ],

        'shiprocket' => [
            'name' => 'Shiprocket Courier & Pincode Check',
            'group' => 'external',
            'description' => 'Live pincode serviceability, EDD on PDP, 1-click AWB generation & auto tracking. When OFF, uses static EDD rules and manual courier tracking.',
            'default_enabled' => false,
            'has_mode' => true,
            'default_mode' => 'sandbox',
            'fallback_note' => 'Shows configurable pan-India delivery estimate (default 5-7 days) and manual courier entry in Admin.',
            'fields' => [
                'email' => ['label' => 'API User Email', 'type' => 'text', 'secret' => false, 'placeholder' => 'api@zapitees.com'],
                'password' => ['label' => 'API Password / Token', 'type' => 'secret', 'secret' => true],
                'pickup_location' => ['label' => 'Pickup Location Name', 'type' => 'text', 'secret' => false, 'default' => 'Primary'],
                'pickup_postcode' => ['label' => 'Pickup Pincode', 'type' => 'text', 'secret' => false, 'default' => '700075'],
                'channel_id' => ['label' => 'Channel ID (Optional)', 'type' => 'text', 'secret' => false],
                'fallback_dispatch_hours' => ['label' => 'Fallback Dispatch Window (Hours)', 'type' => 'number', 'secret' => false, 'default' => 72],
                'fallback_edd_min_days' => ['label' => 'Fallback Min Delivery Days', 'type' => 'number', 'secret' => false, 'default' => 5],
                'fallback_edd_max_days' => ['label' => 'Fallback Max Delivery Days', 'type' => 'number', 'secret' => false, 'default' => 7],
            ],
        ],

        'sms_otp' => [
            'name' => 'SMS & Mobile OTP Gateway',
            'group' => 'external',
            'description' => 'Mobile OTP login/checkout & COD order verification via MSG91 or Fast2SMS. When OFF, guests checkout using phone/email without blocking OTP.',
            'default_enabled' => false,
            'has_mode' => true,
            'default_mode' => 'sandbox',
            'fallback_note' => 'Skips SMS OTP challenge and logs OTP payloads locally during testing.',
            'fields' => [
                'provider' => [
                    'label' => 'SMS Provider',
                    'type' => 'select',
                    'secret' => false,
                    'options' => ['msg91' => 'MSG91', 'fast2sms' => 'Fast2SMS'],
                    'default' => 'msg91',
                ],
                'api_key' => ['label' => 'Auth Key / API Key', 'type' => 'secret', 'secret' => true],
                'sender_id' => ['label' => 'DLT Sender ID', 'type' => 'text', 'secret' => false, 'placeholder' => 'ZAPTEE'],
                'otp_template_id' => ['label' => 'DLT OTP Template ID', 'type' => 'text', 'secret' => false],
            ],
        ],

        'email_smtp' => [
            'name' => 'Transactional Email (Brevo / SMTP)',
            'group' => 'external',
            'description' => 'Order confirmation, shipment updates, refund emails & newsletter notifications. When OFF, emails are logged only and never sent externally.',
            'default_enabled' => false,
            'has_mode' => false,
            'fallback_note' => 'Safely logs email payloads to storage/logs without failing checkout.',
            'fields' => [
                'mailer' => [
                    'label' => 'Transport Driver',
                    'type' => 'select',
                    'secret' => false,
                    'options' => ['smtp' => 'Custom SMTP', 'brevo_api' => 'Brevo SMTP Relay'],
                    'default' => 'smtp',
                ],
                'host' => ['label' => 'SMTP Host', 'type' => 'text', 'secret' => false, 'placeholder' => 'smtp-relay.brevo.com'],
                'port' => ['label' => 'SMTP Port', 'type' => 'number', 'secret' => false, 'default' => 587],
                'username' => ['label' => 'SMTP Username', 'type' => 'text', 'secret' => false],
                'password' => ['label' => 'SMTP Password / Key', 'type' => 'secret', 'secret' => true],
                'encryption' => [
                    'label' => 'Encryption',
                    'type' => 'select',
                    'secret' => false,
                    'options' => ['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None'],
                    'default' => 'tls',
                ],
                'from_address' => ['label' => 'From Email', 'type' => 'text', 'secret' => false, 'default' => 'helpdesk@zapitees.com'],
                'from_name' => ['label' => 'From Name', 'type' => 'text', 'secret' => false, 'default' => 'Zapitees'],
            ],
        ],

        'whatsapp_api' => [
            'name' => 'WhatsApp Notifications & Click-to-Chat',
            'group' => 'external',
            'description' => 'Enables WhatsApp order alerts or "Order via WhatsApp" button. When OFF, hides WhatsApp buttons and skips Cloud API calls.',
            'default_enabled' => true,
            'has_mode' => true,
            'default_mode' => 'live',
            'fallback_note' => 'Disabled globally when OFF.',
            'fields' => [
                'driver' => [
                    'label' => 'WhatsApp Mode',
                    'type' => 'select',
                    'secret' => false,
                    'options' => ['click_to_chat' => 'Click-to-Chat (Free wa.me Link)', 'cloud_api' => 'Meta WhatsApp Cloud API'],
                    'default' => 'click_to_chat',
                ],
                'phone_number' => ['label' => 'Store WhatsApp Number', 'type' => 'text', 'secret' => false, 'default' => '919804349061'],
                'phone_number_id' => ['label' => 'Cloud API Phone Number ID', 'type' => 'text', 'secret' => false],
                'access_token' => ['label' => 'Cloud API Permanent Token', 'type' => 'secret', 'secret' => true],
            ],
        ],

        'cloudflare_cdn' => [
            'name' => 'Cloudflare CDN Asset Delivery',
            'group' => 'external',
            'description' => 'Serves optimized product images via your CDN/Edge hostname and purges cache on product update. When OFF, loads assets directly from local public/media.',
            'default_enabled' => false,
            'has_mode' => false,
            'fallback_note' => 'Serves media directly from local origin URL.',
            'fields' => [
                'cdn_url' => ['label' => 'CDN Base URL (Optional)', 'type' => 'text', 'secret' => false, 'placeholder' => 'https://cdn.zapitees.com'],
                'zone_id' => ['label' => 'Cloudflare Zone ID', 'type' => 'text', 'secret' => false],
                'api_token' => ['label' => 'Cloudflare Purge API Token', 'type' => 'secret', 'secret' => true],
            ],
        ],

        'analytics_ga4' => [
            'name' => 'Google Analytics 4 & Search Console',
            'group' => 'external',
            'description' => 'Injects GA4 tag & e-commerce events + site verification meta tag. When OFF, emits zero external tracking scripts.',
            'default_enabled' => false,
            'has_mode' => false,
            'fields' => [
                'measurement_id' => ['label' => 'GA4 Measurement ID', 'type' => 'text', 'secret' => false, 'placeholder' => 'G-XXXXXXXXXX'],
                'search_console_meta' => ['label' => 'Google Site Verification Code', 'type' => 'text', 'secret' => false],
            ],
        ],

        'meta_pixel' => [
            'name' => 'Meta (Facebook / Instagram) Pixel',
            'group' => 'external',
            'description' => 'Tracks PageView, ViewContent, AddToCart & Purchase events. When OFF, removes Meta tracking code completely.',
            'default_enabled' => false,
            'has_mode' => false,
            'fields' => [
                'pixel_id' => ['label' => 'Meta Pixel ID', 'type' => 'text', 'secret' => false],
                'capi_token' => ['label' => 'Conversions API Token (Optional)', 'type' => 'secret', 'secret' => true],
            ],
        ],

        'error_sentry' => [
            'name' => 'Sentry Error Monitoring',
            'group' => 'external',
            'description' => 'Reports unhandled runtime exceptions to Sentry. When OFF, exceptions stay strictly in local Laravel logs.',
            'default_enabled' => false,
            'has_mode' => false,
            'fields' => [
                'dsn' => ['label' => 'Sentry DSN', 'type' => 'secret', 'secret' => true, 'placeholder' => 'https://...@sentry.io/...'],
            ],
        ],

        // =====================================================================
        // GROUP 2: BUSINESS & CHECKOUT MODULES
        // =====================================================================
        'cod' => [
            'name' => 'Cash on Delivery (COD)',
            'group' => 'business',
            'description' => 'Enables COD checkout with configurable handling fee, order cap and optional OTP confirmation.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [
                'fee_inr' => ['label' => 'Non-Refundable COD Fee (INR)', 'type' => 'number', 'secret' => false, 'default' => 80],
                'max_order_inr' => ['label' => 'Max Order Total for COD (INR)', 'type' => 'number', 'secret' => false, 'default' => 3000],
                'require_sms_confirm' => ['label' => 'Require SMS Confirmation (Requires SMS Module ON)', 'type' => 'toggle', 'secret' => false, 'default' => true],
                'free_shipping_threshold_inr' => ['label' => 'Free Shipping Above (0 = Always Free)', 'type' => 'number', 'secret' => false, 'default' => 0],
                'flat_shipping_fee_inr' => ['label' => 'Shipping Fee Below Threshold (INR)', 'type' => 'number', 'secret' => false, 'default' => 0],
            ],
        ],

        'coupons' => [
            'name' => 'Coupons & Auto Discounts',
            'group' => 'business',
            'description' => 'Shows promo code input in Cart/Checkout and evaluates automatic cart discounts.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],

        'gst_invoice' => [
            'name' => 'GST Tax Slab Calculation & PDF Invoice',
            'group' => 'business',
            'description' => 'Computes CGST+SGST / IGST dynamically from Admin tax slabs and generates numbered GST PDF invoices. When OFF, shows simple tax-inclusive receipt.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [
                'gstin' => ['label' => 'Business GSTIN', 'type' => 'text', 'secret' => false, 'placeholder' => '19XXXXX0000X1ZX'],
                'legal_name' => ['label' => 'Registered Business Name', 'type' => 'text', 'secret' => false, 'default' => 'Zapitees'],
                'origin_state_code' => ['label' => 'Origin State (For CGST/SGST vs IGST)', 'type' => 'text', 'secret' => false, 'default' => 'West Bengal'],
                'default_hsn' => ['label' => 'Default T-Shirt HSN Code', 'type' => 'text', 'secret' => false, 'default' => '6109'],
                'invoice_prefix' => ['label' => 'Invoice Number Prefix', 'type' => 'text', 'secret' => false, 'default' => 'ZT/26-27/'],
                'low_slab_max_price' => ['label' => '5% Slab Max Taxable Price (INR)', 'type' => 'number', 'secret' => false, 'default' => 1000],
                'low_slab_rate' => ['label' => 'Lower GST Rate (%)', 'type' => 'number', 'secret' => false, 'default' => 5],
                'high_slab_rate' => ['label' => 'Higher GST Rate (%)', 'type' => 'number', 'secret' => false, 'default' => 12],
            ],
        ],

        'returns_exchange' => [
            'name' => 'Returns & Size Exchange Portal',
            'group' => 'business',
            'description' => 'Allows customers to request 7-day returns or free 1st size exchange from My Account.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [
                'window_days' => ['label' => 'Return Window (Days after delivery)', 'type' => 'number', 'secret' => false, 'default' => 7],
                'reverse_pickup_fee_inr' => ['label' => 'Refund Reverse Pickup Fee / Item (INR)', 'type' => 'number', 'secret' => false, 'default' => 100],
                'free_first_size_exchange' => ['label' => 'Free First Size Exchange', 'type' => 'toggle', 'secret' => false, 'default' => true],
                'cancellation_post_dispatch_fee_inr' => ['label' => 'Post-Dispatch / RTO Deduction (INR)', 'type' => 'number', 'secret' => false, 'default' => 100],
                'allow_sale_item_returns' => ['label' => 'Allow Returns on Sale/Clearance Items', 'type' => 'toggle', 'secret' => false, 'default' => false],
            ],
        ],

        'reviews' => [
            'name' => 'Customer Product Reviews',
            'group' => 'business',
            'description' => 'Displays star ratings and verified customer reviews on product cards and PDP.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [
                'verified_buyers_only' => ['label' => 'Verified Buyers Only', 'type' => 'toggle', 'secret' => false, 'default' => true],
                'auto_approve' => ['label' => 'Auto-Approve Submitted Reviews', 'type' => 'toggle', 'secret' => false, 'default' => false],
            ],
        ],

        'wishlist' => [
            'name' => 'Wishlist / Save for Later',
            'group' => 'business',
            'description' => 'Shows heart buttons on product cards/PDP and wishlist badge in header.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],

        'guest_tracking' => [
            'name' => 'Guest Order Tracking Page',
            'group' => 'business',
            'description' => 'Public /track-order page using Order ID + Phone number.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],

        'seo_redirects' => [
            'name' => 'Legacy 301 Redirects & SEO Schema',
            'group' => 'business',
            'description' => 'Automatically redirects old WordPress URLs (301) and outputs JSON-LD Product Schema + Sitemap.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],

        'maintenance_mode' => [
            'name' => 'Storefront Maintenance Mode',
            'group' => 'business',
            'description' => 'When ON, customers see a branded Maintenance/Coming Soon page while /admin stays accessible.',
            'default_enabled' => false,
            'has_mode' => false,
            'fields' => [
                'headline' => ['label' => 'Maintenance Headline', 'type' => 'text', 'secret' => false, 'default' => 'Fresh Drops Loading Soon'],
                'message' => ['label' => 'Message', 'type' => 'textarea', 'secret' => false, 'default' => 'We are updating the Zapitees storefront. Back shortly!'],
            ],
        ],

        // =====================================================================
        // GROUP 3: STOREFRONT UI SECTIONS (SHOW / HIDE WITHOUT CODE)
        // =====================================================================
        'section_announcement_bar' => [
            'name' => 'Top Announcement Bar',
            'group' => 'storefront',
            'description' => 'Top navy strip with cycling promo messages.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_category_tiles' => [
            'name' => 'Search Bar & 6 Category Icon Tiles',
            'group' => 'storefront',
            'description' => 'Header search bar and 6 square category tiles on homepage.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_hero_slider' => [
            'name' => 'Hero Banner Carousel',
            'group' => 'storefront',
            'description' => 'Full-width hero slider with script accents and glass arrows.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_trust_band' => [
            'name' => '4-Card Trust Band',
            'group' => 'storefront',
            'description' => 'Navy strip with 4 white highlight cards (Premium Fabric, Modern Designs, Verified Seller, Fast Delivery).',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_hanging_rack' => [
            'name' => 'Dark Studio Hanging T-Shirt Rack',
            'group' => 'storefront',
            'description' => 'Spotlight marquee displaying Zapitees products with transparent Rack Image cutouts.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_coverflow' => [
            'name' => '3D Coverflow Featured Collections',
            'group' => 'storefront',
            'description' => 'Interactive 3D perspective carousel of featured collections.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_curated_strip' => [
            'name' => '6-Card Curated Strip',
            'group' => 'storefront',
            'description' => '6 square zoom cards below coverflow.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_new_arrivals' => [
            'name' => 'New Arrivals Grid',
            'group' => 'storefront',
            'description' => 'Product grid showcase with skewed NEW ARRIVALS heading.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_try_the_look' => [
            'name' => 'Try the Look Interactive Lookbook',
            'group' => 'storefront',
            'description' => 'Edge-blurred lookbook carousel with pulsing hotspot pins and 01-10 timeline.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_reviews' => [
            'name' => 'Graph-Grid Customer Reviews Section',
            'group' => 'storefront',
            'description' => 'Reviews carousel + 3-column bottom trust bar.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'section_newsletter' => [
            'name' => 'Footer-Overlapping Newsletter Box',
            'group' => 'storefront',
            'description' => 'Navy email subscription card overlapping footer.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'pdp_size_guide' => [
            'name' => 'PDP Size Guide Popup Link',
            'group' => 'storefront',
            'description' => 'Shows Size Guide link & measurement modal on Product Page (populated with Zapitees Oversized & Regular measurements).',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
        'pdp_delivery_card' => [
            'name' => 'PDP Estimated Delivery Card',
            'group' => 'storefront',
            'description' => 'Green estimated delivery card with pincode check on Product Page.',
            'default_enabled' => true,
            'has_mode' => false,
            'fields' => [],
        ],
    ],
];
