# ReviewFlow AI

**ReviewFlow AI** is a multi-business SaaS platform that helps local businesses collect authentic customer reviews on Google.

Customers scan a business's QR code, open a branded business-specific page, select their actual experience, receive AI-assisted review drafting support, copy their draft, and open the business's Google review page to submit the review themselves.

> **Product Principle:** ReviewFlow AI never automatically submits fake reviews or posts reviews on behalf of customers.

---

## Technology Stack

- **Backend:** Laravel 13 (PHP 8.5)
- **Database:** MySQL 8
- **Frontend:** Blade, Tailwind CSS v4, JavaScript (bundled with Vite)
- **Testing:** Pest PHP
- **Hosting Target:** Compatible with standard PHP/MySQL shared hosting and cPanel environments (including BigRock)

---

## Local Development Setup

1. Install PHP and Node dependencies (if not already installed):
   ```bash
   composer install
   npm install
   ```

2. Ensure `.env` exists (copied from `.env.example`) and has an application key:
   ```bash
   php artisan key:generate
   ```

3. Start the local development server and Vite asset watcher:
   ```bash
   php artisan serve
   npm run dev
   ```
   Or build frontend assets for production/preview:
   ```bash
   npm run build
   ```

4. Run the test suite:
   ```bash
   php artisan test
   ```

---

## Database Configuration

Configure your MySQL 8 connection in `.env` using your local or hosting credentials (never commit `.env` or real credentials to version control):

```env
APP_NAME="ReviewFlow AI"

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reviewflow_db
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

---

## Migrations

Run pending migrations safely:

```bash
php artisan migrate
```

Check migration status:

```bash
php artisan migrate:status
```

> **Safety Note:** Never run destructive commands (`migrate:fresh`, `db:wipe`) against environments with existing data.

---

## Project Architecture

### Core Entities & Tables

- **`users`** (`App\Models\User`): Authenticated SaaS users.
- **`businesses`** (`App\Models\Business`): Independent business tenants with `owner_id`, `name`, `slug` (unique), `category`, `description`, `logo_path`, `website`, `google_review_url`, and `status`.
- **`business_user`** (`App\Models\BusinessUser`): Membership pivot linking users to businesses with a `role` (`owner`, `admin`, `member`) and a unique `(business_id, user_id)` constraint.
- **`business_settings`** (`App\Models\BusinessSetting`): Per-business configuration (`primary_color`, `accent_color`, `default_tone`, `welcome_heading`, `welcome_subheading`, `is_public_page_enabled`, `preferences` JSON).

### Multi-Tenant Isolation Conventions

1. **Foreign Key Ownership:** Every business-scoped table must include a `business_id` foreign key referencing `businesses.id` (`cascadeOnDelete()`).
2. **Shared Scoping Trait:** Every business-scoped Eloquent model must use `App\Models\Concerns\BelongsToBusiness`, providing `business()` and `scopeForBusiness(Business|int $business)`.
3. **Authorization Checks:** All authenticated dashboard/API queries must scope through the authorized `Business` and verify membership (`$business->hasMember($user)` or `$user->belongsToBusiness($business)`) before reading or mutating records.
4. **Public vs. Private Boundaries:** Public QR landing pages may only expose public business profile/branding fields and must never expose private user, membership, or internal analytics data.

---

## Current Development Phase

- **Phase 1: Project Foundation (Complete)**
  - Project identity configured as `ReviewFlow AI`
  - Core multi-tenant database schema (`businesses`, `business_user`, `business_settings`)
  - Eloquent models, relationships, and `BelongsToBusiness` tenant-scoping convention
  - Schema verification and automated feature tests

---

## Future Planned Modules

- **Phase 2:** Authentication, user registration/login, and business onboarding/profile management
- **Phase 3:** Business branding, logo upload, and per-business settings management
- **Phase 4:** Dynamic QR code generation and management per business
- **Phase 5:** Public customer experience page and AI-assisted review drafting workflow
- **Phase 6:** Business dashboard and review-funnel analytics
- **Phase 7:** Production hardening and cPanel/shared-hosting deployment guide
