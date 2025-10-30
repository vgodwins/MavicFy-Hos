# cPanel Deployment Guide

This guide covers deploying the MavicFy Hospital & Healthcare Management System to a cPanel environment.

## Prerequisites
- PHP 8.2+ with required extensions (pdo_mysql, mbstring, openssl, json, curl)
- MySQL 8.x database
- Composer available via cPanel Terminal
- HTTPS certificate (AutoSSL or custom)
- Optional: Redis (for cache/queue if hosting supports it)

## Folder Structure
- `public/` – Document root (web-accessible)
- `app/`, `vendor/`, `bootstrap/`, etc. – Application code (not web-accessible)
- `storage/` – Logs and uploads (not web-accessible)

## Setup Steps (Laravel recommended)
1. Create a domain/subdomain in cPanel and set the **Document Root** to your app’s `public/` directory.
2. Upload the project source (via Git, cPanel File Manager, or FTP).
3. Open cPanel Terminal and run:
   - `composer install --no-dev --prefer-dist`
   - `php artisan key:generate`
4. Copy `config/env.example` to `.env` in project root and set:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://your-domain`
   - Database credentials (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
   - Mail credentials if using email notifications
5. Run initial migrations:
   - `php artisan migrate --force`
6. Link storage (if using file uploads):
   - `php artisan storage:link`
7. Ensure `.htaccess` exists in `public/` for routing and HTTPS enforcement (see `public/.htaccess`).

## CRON Jobs
- Schedule runner (every minute):
  - `* * * * * /usr/local/bin/php -q /home/{cpanel_user}/public_html/artisan schedule:run >> /dev/null 2>&1`
- Queues (if long-running not supported): use a CRON to process jobs in bursts:
  - `* * * * * /usr/local/bin/php -q /home/{cpanel_user}/public_html/artisan queue:work --stop-when-empty --timeout=60 >> /dev/null 2>&1`

## Multi-Tenancy (Subdomains)
- Add a wildcard subdomain: `*.your-domain` pointing to `public/`.
- Update DNS for `*.your-domain` to point to your server.
- Configure tenancy package to resolve tenants by subdomain.
- Alternatively, use row-level multi-tenancy with `hospital_id` in a single DB.

## Security Hardening
- Force HTTPS and HSTS via `.htaccess`.
- Disable directory listing and restrict access to hidden files.
- Ensure `APP_DEBUG=false` in production.
- Use strong passwords and enable 2FA for admin accounts.
- Configure appropriate file/folder permissions (e.g., `storage/` and `bootstrap/cache/` writable by web server).
- Consider setting `expose_php=Off` via `php.ini` or cPanel’s MultiPHP INI Editor.

## Backups & Disaster Recovery
- Enable automated MySQL and file backups.
- Use `spatie/laravel-backup` for scheduled app-level backups to a remote disk.
- Test restore procedures periodically.

## Performance Tips
- Enable OPcache and tune for production.
- Use Redis for cache/queue if available.
- Monitor slow queries and add indexes where needed.

## Without Composer (Not recommended)
- If Composer isn’t available, build locally then upload `vendor/`.
- Keep `vendor/` synchronized with your code version.

## Troubleshooting
- White screen: Check `storage/logs/laravel.log`.
- 500 error: Ensure permissions and correct PHP version.
- Route issues: Verify `.htaccess` rewrite rules and document root.

