# Zapitees Configurable Module Architecture

All external services, checkout rules, and storefront UI sections are decoupled behind `App\Services\Modules\ModuleManager` (`config/zapitees_modules.php` + MySQL `module_configs` table).

## Two Control Layers

1. **Admin Switchboard (Recommended):**
   - Visit `/admin/module-manager` (`Modules & Integrations Switchboard`).
   - Switch any module `ON` / `OFF`, choose `Sandbox` vs `Live`, enter credentials (all secrets are encrypted at rest with Laravel `Crypt`), and run `Test Readiness`.
2. **Environment Lock (`.env` Override):**
   - Add `ZP_MODULE_<UPPER_KEY>=true` or `false` in `.env` (for example `ZP_MODULE_RAZORPAY=false` or `ZP_MODULE_MAINTENANCE_MODE=true`).
   - Useful for emergency kill switches on shared hosting without database access.

## Graceful Fallbacks When Turned OFF

- `razorpay` OFF -> Checkout hides Online Payment and keeps active alternatives (`cod`, Click-to-Chat WhatsApp).
- `shiprocket` OFF -> PDP uses configurable pan-India static EDD (`fallback_edd_min_days`..`fallback_edd_max_days`) and manual Courier/Tracking fields in Admin.
- `sms_otp` OFF -> Mobile OTP challenge is skipped non-blockingly and payloads are logged locally.
- `email_smtp` OFF -> Emails log safely instead of throwing SMTP failures.
- `cloudflare_cdn` OFF -> Product media loads directly from local `public/media/`.
- `pdp_size_guide` OFF -> Size Guide link stays hidden until garment chest/length measurements are populated.
