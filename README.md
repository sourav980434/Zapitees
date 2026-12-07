# Zapitees — E-Commerce Storefront & Filament Admin

Modular **Laravel 12 + Blade + Alpine.js + Tailwind CSS v4 + Filament v3 + MySQL** storefront and admin platform for **Zapitees**.

## Highlights
- **89 Published Products** & **360 Size × Color Variants** with responsive WebP/AVIF media tiers (`320 / 640 / 1080 / 1600 px`), blur placeholders, and `public_root` media storage (`public/media/`) requiring zero symlinks.
- **Filament v3 Admin (`/admin`)**: Full catalog management, conditional Hanging Rack toggle + dedicated **Hanging Rack** menu (`/admin/hanging-rack`), Banners & Announcement Marquee, 3D Coverflow & Curated Collections, Orders & PDF GST Invoice, Coupon & Return Management, Theme Settings, and Modules Switchboard (`/admin/module-manager`).
- **Prebuilt Frontend Assets**: Static Vite bundle inside `public/build/` — zero Node.js required on hosting containers.
- **Reverse-Proxy Ready**: `trustProxies('*')` enabled in `bootstrap/app.php` for Docker + Nginx SSL termination.

## Docker Hosting Setup (SQL + Web Containers)
1. Clone repository & install PHP dependencies inside the **web** container:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
2. Configure `.env` (copy from `.env.example`), set `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, and point `DB_HOST` to your Docker SQL service name (e.g. `mysql` or `db`), then generate key:
   ```bash
   php artisan key:generate
   ```
3. Run migrations & initial seed/import:
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=ModuleConfigSeeder --force
   php artisan zapitees:import-catalog
   ```
4. Cache config/routes/views & verify `storage/` + `bootstrap/cache/` + `public/media/` are writable by PHP (`www-data`).
5. Point Nginx `root` to `<app-path>/public` and pass PHP requests to the `web` container (`fastcgi_pass` or reverse proxy).

See `docs/DEPLOYMENT_SHARED_HOSTING.md` and `docs/MODULE_CONFIGURATION_GUIDE.md` for additional guides.
