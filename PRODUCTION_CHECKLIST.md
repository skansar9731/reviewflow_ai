# Production Deployment Checklist — GSM DIGITAL SOLUTIONS AI

Use this checklist before and after deploying to BigRock / cPanel shared hosting.

---

## Domain, Hosting & SSL
- [ ] Domain / subdomain configured in BigRock / cPanel
- [ ] DNS `A` / `CNAME` records propagated
- [ ] HTTPS / AutoSSL certificate active and forced on domain
- [ ] PHP `8.3+` selected in cPanel MultiPHP Manager
- [ ] Required PHP extensions enabled (`gd`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `bcmath`, `tokenizer`)
- [ ] Document root pointed to `public/` (with `.env`, `storage/`, and `vendor/` outside `public_html`)

---

## Database & Environment
- [ ] MySQL database and user created with All Privileges
- [ ] Production `.env` created from `.env.production.example` (no secrets in Git)
- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false`
- [ ] `APP_URL` set to exact `https://` production domain
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `QUEUE_CONNECTION=sync` (or cron configured if changed)
- [ ] `APP_KEY` generated (`php artisan key:generate --force`)
- [ ] `php artisan migrate --force` completed and verified (`php artisan migrate:status`)

---

## Super Admin, AI & SMTP
- [ ] `REVIEWFLOW_SUPER_ADMIN_EMAILS` configured with owner email(s)
- [ ] `REVIEWFLOW_ALLOW_PUBLIC_REGISTRATION=false` verified
- [ ] Super Admin account created and password set
- [ ] AI provider configured (`REVIEWFLOW_AI_DRIVER=fallback`, `gemini`, or `openai`) with spend limits/alerts on provider dashboard
- [ ] SMTP credentials configured and `/forgot-password` email delivery tested

---

## Assets, Storage & Caching
- [ ] `npm run build` run locally and `public/build/` uploaded
- [ ] `public/hot` does **NOT** exist on server
- [ ] `php artisan storage:link` verified (`public/storage` -> `storage/app/public`)
- [ ] Official logo present at `public/images/gsm-logo.png`
- [ ] `storage/` and `bootstrap/cache/` permissions verified (`755`/`644`)
- [ ] `php artisan config:cache`, `route:cache`, and `view:cache` executed

---

## End-to-End Verification
- [ ] Super Admin `/admin` login & customer/business provisioning verified
- [ ] Customer login & tenant isolation verified (Customer A cannot access Customer B or `/admin`)
- [ ] Business profile & logo upload (< 2 MB) verified
- [ ] Dynamic QR generation (`https://` domain URL), PNG/SVG download & branded print standee verified
- [ ] Mobile QR scanning, experience selection, language/tone switching & inline editing verified
- [ ] **Copy Review & Open Google** clipboard copy & business-specific Google Review redirect verified
- [ ] Privacy-safe funnel analytics verified on Customer & Super Admin dashboards
- [ ] PWA installability verified over HTTPS on Android Chrome

---

## Backup & Recovery
- [ ] Initial MySQL database backup exported (`mysqldump` / phpMyAdmin)
- [ ] `storage/app/public/business-logos/` backup verified
- [ ] Encrypted offline copy of production `.env` stored safely
