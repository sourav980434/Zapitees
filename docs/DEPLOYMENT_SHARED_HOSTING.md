# Shared Hosting Deployment Guide (No Node.js Required)

`zapitees-anti` is built specifically to run on standard PHP + MySQL shared hosting (e.g. StackCP / cPanel) with **zero Node.js** on the production server.

## 1. Local Build Step (Before Upload)
On your local computer whenever CSS or JS inside `resources/` changes:
```powershell
npm run build
```
This outputs static hashed assets inside `public/build/`. Upload `public/build/` directly to the server. Node.js is never needed on the hosting server.

## 2. Server Requirements
- PHP `>= 8.2` (`pdo_mysql`, `gd` or `imagick`, `mbstring`, `openssl`, `intl`, `zip`, `exif`)
- MySQL 8.0 / MariaDB 10.6+ (accessible via phpMyAdmin)
- Web Document Root pointed to `zapitees-anti/public/`

## 3. Queues Without Redis / Supervisor
Set inside production `.env`:
```env
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
```
Add a 1-minute Cron Job in your hosting control panel:
```bash
* * * * * cd /path/to/zapitees-anti && php artisan schedule:run >> /dev/null 2>&1
```

## 4. Media Delivery Without Symlinks
Optimized images and videos live directly inside `public/media/`, so no `php artisan storage:link` symlink permission is required. Toggle `cloudflare_cdn` ON/OFF anytime inside `/admin/module-manager`.

## 5. Do Not Upload Legacy Migration Backups
Exclude `migration/originals/`, `migration/export/_thumbs/`, and `migration/logs/` when uploading to production—only `public/media/` is needed at runtime.
