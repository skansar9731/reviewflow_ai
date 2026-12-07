# BigRock / cPanel Deployment Handoff — `https://ai.review.gsmdigitalsolutions.com/`

This step-by-step guide is tailored specifically for deploying **GSM DIGITAL SOLUTIONS AI** to your BigRock shared/cPanel hosting under:

**Production URL:** `https://ai.review.gsmdigitalsolutions.com/`

> **Important Safety Rules:**
> - Never upload your local `.env` file or `public/hot`.
> - Never run `php artisan migrate:fresh`, `db:wipe`, or `truncate` on production.
> - Always verify your database connection before running `php artisan migrate --force`.

---

## 1. Subdomain DNS & Document Root (cPanel)

1. **DNS Record:** In BigRock DNS (or cPanel Zone Editor) for `gsmdigitalsolutions.com`, ensure the subdomain `ai.review` (pointing `ai.review.gsmdigitalsolutions.com`) has an `A` record pointing to your BigRock hosting IP address.
2. **Create Subdomain in cPanel -> Domains:**
   - Domain: `ai.review.gsmdigitalsolutions.com`
   - **Document Root (Recommended & Secure):**
     Set the document root to:
     `/home/YOUR_CPANEL_USER/ai_review_app/public`
     *(This keeps `.env`, `app/`, `config/`, `database/`, `storage/`, and `vendor/` completely outside public web access.)*
3. **Secure Alternative (If BigRock Forces Document Root inside `public_html`):**
   - Keep the Laravel folder outside `public_html` at `/home/YOUR_CPANEL_USER/ai_review_app/`.
   - Point `ai.review.gsmdigitalsolutions.com` to `/home/YOUR_CPANEL_USER/public_html/ai_review/` (an empty web folder).
   - Copy **only** the contents of `/home/YOUR_CPANEL_USER/ai_review_app/public/` into `/home/YOUR_CPANEL_USER/public_html/ai_review/`.
   - Edit `public_html/ai_review/index.php` so the two `require` paths point to:
     `../../ai_review_app/vendor/autoload.php` and `../../ai_review_app/bootstrap/app.php`.
   - Never place `.env`, `storage/`, or `vendor/` inside `public_html/`.

---

## 2. SSL / AutoSSL

1. Open **cPanel -> SSL/TLS Status**.
2. Select `ai.review.gsmdigitalsolutions.com` and click **Run AutoSSL**.
3. Confirm `https://ai.review.gsmdigitalsolutions.com/` resolves with a valid SSL certificate (required for `SESSION_SECURE_COOKIE=true`, `navigator.clipboard.writeText()`, and Android PWA installability).

---

## 3. PHP Version & Extensions

1. Open **cPanel -> MultiPHP Manager** and set `ai.review.gsmdigitalsolutions.com` to **PHP 8.3**, **8.4**, or **8.5**.
2. Open **cPanel -> Select PHP Version** and ensure these extensions are enabled:
   - `bcmath`, `ctype`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`

---

## 4. Uploading & Extracting `gsm-digital-solutions-ai-deploy-php83.zip`

1. Open **cPanel -> File Manager**.
2. Navigate to `/home/YOUR_CPANEL_USER/` (outside `public_html`) and create folder `ai_review_app`.
3. Upload `F:\REVIEWFLOW_AI\gsm-digital-solutions-ai-deploy-php83.zip` into `/home/YOUR_CPANEL_USER/ai_review_app/`.
4. Right-click the ZIP and click **Extract**.
   - This package is built specifically for **PHP 8.3 (`ea-php83`)** with Symfony `v7.4.x` (`PHP_VERSION_ID >= 80300`) and POSIX `/` zip paths for clean Linux cPanel extraction.
   - Confirm `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, and `vendor/` appear as proper directories inside `ai_review_app/`.

---

## 5. Creating the Production `.env`

1. Inside `/home/YOUR_CPANEL_USER/ai_review_app/`, copy `.env.production.example` to `.env`.
2. Edit `.env` with your real BigRock values (obtain DB details from **cPanel -> MySQL Databases**):

```env
APP_NAME="GSM DIGITAL SOLUTIONS AI"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://ai.review.gsmdigitalsolutions.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_bigrock_db_name
DB_USERNAME=your_bigrock_db_user
DB_PASSWORD=your_bigrock_db_password

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
MAIL_HOST=mail.gsmdigitalsolutions.com
MAIL_PORT=465
MAIL_USERNAME=noreply@gsmdigitalsolutions.com
MAIL_PASSWORD=your_smtp_password
MAIL_FROM_ADDRESS="noreply@gsmdigitalsolutions.com"
MAIL_FROM_NAME="${APP_NAME}"

REVIEWFLOW_AI_DRIVER=fallback
GEMINI_API_KEY=
OPENAI_API_KEY=

REVIEWFLOW_ALLOW_PUBLIC_REGISTRATION=false
REVIEWFLOW_SUPER_ADMIN_EMAILS=shaikh6717@gmail.com
```

> **Note:** Keep `REVIEWFLOW_AI_DRIVER=fallback` until you are ready to add a `GEMINI_API_KEY` or `OPENAI_API_KEY`.

---

## 6. Composer Verification, Storage Link & Permissions

Run in **cPanel -> Terminal** (or SSH) inside `/home/YOUR_CPANEL_USER/ai_review_app/`:

1. Verify production `vendor/` is present:
   ```bash
   ls -la vendor/autoload.php
   ```
2. Generate production application key:
   ```bash
   php artisan key:generate --force
   ```
3. Create the public storage symlink (so uploaded business logos display):
   ```bash
   php artisan storage:link
   ```
4. Verify permissions: `storage/` and `bootstrap/cache/` directories must be `755` and files `644`.

---

## 7. Verify Database Connection & Run Safe Migration

1. **First verify the database connection** before migrating:
   ```bash
   php artisan migrate:status
   ```
   *(If this prints a connection error, double-check `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_HOST` in `.env` before continuing.)*
2. Once connected, run the **only permitted** migration command:
   ```bash
   php artisan migrate --force
   ```
3. Confirm all 7 migrations show `[1] Ran` / `[2] Ran` via `php artisan migrate:status`.

---

## 8. Laravel Production Caches

Run these cache commands after `.env` and migrations are complete:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

*(If you ever update `.env` later, re-run `php artisan config:clear && php artisan config:cache`.)*

---

## 9. Initial Verification on `https://ai.review.gsmdigitalsolutions.com/`

- [ ] Open `https://ai.review.gsmdigitalsolutions.com/` — confirms SSL padlock, GSM logo, and Tailwind styling.
- [ ] Open `https://ai.review.gsmdigitalsolutions.com/.env` — must return `404` or `403` (never readable).
- [ ] Create your Super Admin account (via `php artisan tinker` or temporarily enabling registration, then setting `REVIEWFLOW_ALLOW_PUBLIC_REGISTRATION=false`) and verify `/admin` loads.
- [ ] Provision a test business, upload a logo, set an `https://` Google Review URL, and preview `https://ai.review.gsmdigitalsolutions.com/r/{slug}`.
- [ ] Download/print QR code and scan from your mobile phone — confirm experience selection, 3 suggestions, inline editing, **Copy Review & Open Google**, analytics, and Android Chrome PWA installability.

---

## 10. Backup & Rollback Procedure

- **Export Database:**
  ```bash
  mysqldump -u your_bigrock_db_user -p your_bigrock_db_name > backup_$(date +%F).sql
  ```
- **Restore Database:**
  ```bash
  mysql -u your_bigrock_db_user -p your_bigrock_db_name < backup_YYYY-MM-DD.sql
  ```
- **Files Backup:** Archive `storage/app/public/business-logos/` and keep an encrypted offline copy of your production `.env`.
