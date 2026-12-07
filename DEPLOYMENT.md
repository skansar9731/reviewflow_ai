# GSM DIGITAL SOLUTIONS AI — BigRock / cPanel Deployment Guide

This guide explains step-by-step how to deploy **GSM DIGITAL SOLUTIONS AI** to BigRock or any standard cPanel PHP/MySQL shared hosting account.

> **Important:** Do NOT run `npm run dev` on production, and NEVER upload your local `.env` file or `public/hot`.

---

## 1. Domain & DNS Configuration

1. **Domain:** Ensure your domain (or subdomain, e.g., `reviews.yourdomain.com`) is added in BigRock / cPanel.
2. **DNS:** Point your domain's `A` record (or `CNAME` for a subdomain) to your BigRock hosting server IP address in your domain DNS manager.
3. Wait for DNS propagation before issuing SSL or testing live QR URLs.

---

## 2. Hosting Setup, PHP Version & Extensions

1. In cPanel, open **MultiPHP Manager** and select **PHP 8.3**, **8.4**, or **8.5** for your domain.
2. Open **Select PHP Version / PHP Extensions** and verify these extensions are enabled:
   - `bcmath`, `ctype`, `fileinfo`, `gd` *(required for PNG QR generation)*, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`
3. This application does **not** require Docker, Redis, Supervisor, or a Node.js runtime on the server.

---

## 3. MySQL Database Creation & Credentials

1. Open **MySQL Databases** in cPanel.
2. Create a new database (e.g., `cpaneluser_gsmdb`).
3. Create a new database user with a strong random password.
4. Assign the user to the database with **All Privileges**.
5. Keep these credentials ready for your server `.env` file.

---

## 4. Production Asset Build (On Your Local PC)

Run on your local Windows machine (`F:\REVIEWFLOW_AI\reviewflow`) before uploading:

```bash
npm install
npm run build
```

Verify locally:
- `public/build/manifest.json` and `public/build/assets/` exist.
- `public/hot` does **NOT** exist (`Test-Path public/hot` returns `False`).
- `public/images/gsm-logo.png` is present.

---

## 5. Uploading Files & Secure Directory Placement

### Where to Place Laravel
Upload the application folder **outside** `public_html`, for example:
`/home/your_cpanel_user/gsm_review_app/`

### Files to Upload
- `app/`, `bootstrap/`, `config/`, `database/`, `public/` (including `public/build/`, `public/icons/`, `public/images/`, `public/manifest.webmanifest`, `public/sw.js`), `resources/`, `routes/`, `storage/`, `artisan`, `composer.json`, `composer.lock`
- If Composer is not available via cPanel Terminal/SSH, run `composer install --no-dev --optimize-autoloader` locally and upload `vendor/` as well.

### Files NOT to Upload
- `.env` (create a fresh `.env` on the server)
- `public/hot`
- `node_modules/`
- `.git/`
- `storage/logs/*.log`

### Configuring Public Document Root
- **Option A (Recommended):** In cPanel **Domains**, set your domain/subdomain **Document Root** to `/home/your_cpanel_user/gsm_review_app/public`.
- **Option B (If locked to `public_html`):** Copy only the contents of `gsm_review_app/public/` into `public_html/`, and update `public_html/index.php` to require `../gsm_review_app/vendor/autoload.php` and `../gsm_review_app/bootstrap/app.php`.
- **Security Check:** `.env`, `app/`, `config/`, `database/`, `storage/`, and `vendor/` must never be inside `public_html/` or accessible via browser.

---

## 6. `.env` Configuration (Server Only)

Copy `.env.production.example` to `.env` inside `/home/your_cpanel_user/gsm_review_app/` and configure:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://OUR_FINAL_DOMAIN`
- `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`
- `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`
- `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`
- `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`
- `REVIEWFLOW_ALLOW_PUBLIC_REGISTRATION=false`
- `REVIEWFLOW_SUPER_ADMIN_EMAILS=your-admin@example.com`
- `MAIL_MAILER=smtp`, `MAIL_HOST=...`, `MAIL_PORT=465`, `MAIL_USERNAME=...`, `MAIL_PASSWORD=...`, `MAIL_FROM_ADDRESS=...`
- `REVIEWFLOW_AI_DRIVER=fallback` *(or `gemini` / `openai` with your server-side API key when ready)*

---

## 7. Composer, Migrations, Storage Link & Permissions

Run via cPanel **Terminal** (or SSH) in `/home/your_cpanel_user/gsm_review_app/`:

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> **Database Safety:** Always back up your database before running `php artisan migrate --force`. **NEVER** run `migrate:fresh`, `db:wipe`, or `truncate` in production.

Set permissions on `storage/` and `bootstrap/cache/`:
- Directories: `755`
- Files: `644`

---

## 8. SSL Certificate & PWA Readiness

1. In cPanel **SSL/TLS Status**, run **AutoSSL** so `https://` is active with a valid certificate.
2. HTTPS is required for:
   - Secure session cookies (`SESSION_SECURE_COOKIE=true`)
   - Native browser clipboard copy (`navigator.clipboard.writeText`)
   - Android Chrome **Install App** (PWA)
3. **PWA Update Strategy:** `public/sw.js` caches only `/build/` (content-hashed by Vite) and `/icons/`. It never caches HTML pages, `/dashboard`, `/admin`, or `/r/*/draft`. When deploying UI updates, run `npm run build` so new hashed asset URLs are generated automatically.

---

## 9. AI Usage & Cost Protection Architecture

- Initial QR scan (`GET /r/{slug}`) makes **zero** AI calls.
- Post-Redirect-Get (`continue` -> `draft`) prevents duplicate AI calls on page refresh.
- Rate limits: `POST /r/{slug}/continue` = `30/min` per IP; `POST /r/{slug}/regenerate` = `10/min` per IP.
- HTTP timeout: `12s` (`REVIEWFLOW_AI_TIMEOUT=12`); max output tokens: `650`; customer note limit: `500` chars.
- When no API key is configured (`REVIEWFLOW_AI_DRIVER=fallback`) or if a provider fails/times out/hits quota, `TemplateFallbackProvider` generates safe drafts without breaking the customer flow.
- **Recommended First-Customer Launch Limits:** Start with `10` regenerations/min per IP and monitor provider dashboard spend caps/alerts on your Gemini/OpenAI account before enabling paid keys.

---

## 10. Cron Job Setup (Optional)

With `QUEUE_CONNECTION=sync`, the application does **not** require background workers or cron jobs for normal operation (including password resets). If you later enable scheduled tasks, add this single cPanel cron job (every minute):

```bash
* * * * * cd /home/your_cpanel_user/gsm_review_app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

---

## 11. Mail & Password Reset Testing

1. Configure your cPanel/SMTP credentials in `.env` (`MAIL_MAILER=smtp`).
2. Test `/forgot-password` with a test account and confirm the reset email arrives and `/reset-password/{token}` updates the password.
3. For Super Admin provisioning without email, the Admin Details page still provides a one-time password setup link (`setup_link`) to share securely.

---

## 12. Database & File Backup / Restore

### Backup MySQL Database
```bash
mysqldump -u your_db_user -p your_db_name > backup_$(date +%F).sql
```
*(Or use **phpMyAdmin -> Export -> Quick -> SQL** in cPanel.)*

### Restore MySQL Database
```bash
mysql -u your_db_user -p your_db_name < backup_YYYY-MM-DD.sql
```

### Backup Uploaded Files & `.env`
- Archive `storage/app/public/business-logos/` regularly.
- Store an encrypted offline copy of your production `.env`.

---

## 13. Post-Deployment Verification & Troubleshooting

- **Verify:** Homepage, `/login`, `/admin` (Super Admin only; `403` for customers), customer provisioning, customer login, logo upload, QR download/print (`https://OUR_FINAL_DOMAIN/r/{slug}`), mobile QR scan, AI/fallback suggestions, **Copy Review & Open Google**, funnel analytics, and PWA install over HTTPS.
- **Troubleshooting:**
  - *Broken styles:* Confirm `public/hot` does not exist and `public/build/manifest.json` was uploaded.
  - *Logos return 404:* Run `php artisan storage:link` (or verify `public/storage` symlink points to `storage/app/public`).
  - *500 error after `.env` change:* Run `php artisan config:clear && php artisan config:cache` and inspect `storage/logs/laravel-*.log`.
