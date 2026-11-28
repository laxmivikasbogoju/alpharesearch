# AlphaResearch: SEBI Research Analyst website

A Laravel 12 application for a SEBI-registered Research Analyst (RA). It has three parts:

- **Public site:** compliance-first landing page with a disclaimer gate, plans, grievance desk, disclosures (including monthly and annual complaint tables), and a callback form.
- **Client portal:** registration, onboarding (profile → KYC via KRA → risk profile → consents), CeFCoM fee payment with invoices, subscription-gated research, payment history, profile & KYC, and complaints.
- **Admin console** (Filament 3, at `/ra-console`): 2FA, recommendations (immutable once published), clients & KYC, payment verification, login logs, complaints & public stats, CMS with version history, callback requests, audit log, settings.

It is built for **Hostinger shared hosting**: no Redis, no supervisor, no Node on the server, and a single cron entry. Deployment steps are in [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md). Items the RA and compliance officer must review before go-live are in [COMPLIANCE_TODO.md](COMPLIANCE_TODO.md).

## Stack

| | |
|---|---|
| Backend | PHP 8.3, Laravel 12, MySQL/MariaDB (InnoDB, utf8mb4) |
| Front end | Blade, Tailwind CSS 3, Alpine.js (built locally with Vite; `public/build` is committed) |
| Auth | Laravel Breeze (clients, `web` guard); Filament login with TOTP 2FA (admins, `admin` guard) |
| Admin | Filament 3 |
| Packages | spatie/laravel-activitylog (audit trail), spatie/laravel-backup, barryvdh/laravel-dompdf (invoices), pragmarx/google2fa, matomo/device-detector |
| Queue / cache / sessions | database queue, file cache, database sessions |
| Tests | Pest 4 (SQLite in memory) |

## Local development

Requirements: PHP 8.3 with `intl`, `gd`, `zip`, `bcmath`, `sodium`, `pdo_sqlite`/`pdo_mysql`, `fileinfo`, `mbstring`; Composer 2; Node 20+.

```bash
composer install
npm install
cp .env.example .env            # then edit: see "Local .env" below
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build                    # or `npm run dev` while editing views/CSS
php artisan serve
```

### Local `.env`

`.env.example` holds the **production** defaults. For local work, change these values:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite             # and delete the DB_HOST..DB_PASSWORD lines
SESSION_SECURE_COOKIE=false
FORCE_HTTPS=false
MAIL_MAILER=log                  # emails go to storage/logs/laravel.log
ADMIN_EMAIL=admin@demo.test
ADMIN_PASSWORD=ChangeMe-Local-123
SEED_DEMO_DATA=true              # demo clients, payments, research, complaints
```

To send queued emails locally, run `php artisan queue:work` in a second terminal.

### Demo accounts (with `SEED_DEMO_DATA=true`, never in production)

| Who | Login | Password | State |
|---|---|---|---|
| Admin | `/ra-console` with ADMIN_EMAIL | ADMIN_PASSWORD | 2FA setup on first login (scan with any authenticator app) |
| Client | `aarav@demo.test` | `password` | Equity Swing active; a second payment awaiting verification |
| Client | `priya@demo.test` | `password` | Equity Swing and F&O active (aggressive risk profile) |
| Client | `rohan@demo.test` | `password` | subscription expired; one rejected payment |
| Client | `sneha@demo.test` | `password` | KYC pending review |
| Client | `vikram@demo.test` | `password` | just registered (starts onboarding) |

## Tests

```bash
php artisan test
```

The suite has 123 tests. They cover the required flows:
- registration and login logging
- lockout after 5 failures in 15 minutes
- KYC gating before payment
- payment → verify → subscription → recommendation visible
- expired subscription hides research
- clients cannot reach another client's payment or files
- admin-only routes are blocked for clients

They also cover security headers, the idle timeout, device logout, every scheduled command and the admin screens.

## How it fits together

| Area | Where |
|---|---|
| RA identity, regulator details, feature switches | `config/ra.php` (reads `.env`). Most identity fields can be overridden in **Admin → Settings**; `ra_setting('key')` returns the override or the `.env` value. |
| Risk questionnaire and scoring | `config/risk_profile.php`, `app/Services/RiskProfileScorer.php` |
| Onboarding steps and payment gating | `app/Services/OnboardingService.php`, middleware `onboarded` / `onboarded:pay` |
| KYC (KRA) | `app/Services/Kra/*`: `manual` driver (staff verify on the KRA portal); `api` is a stub for a future integration |
| Payments | `app/Services/Payments/*`: `PaymentGateway` interface, `CefcomManualGateway`, `PaymentVerificationService` (verify/reject → invoice → subscription → emails) |
| Invoices | `app/Services/InvoiceService.php` (gap-free per-FY numbering), `resources/views/pdf/invoice.blade.php` |
| Research | `app/Models/Recommendation.php`: published calls are frozen (model guard), hard deletes are impossible, post-publish changes are `RecommendationUpdate` rows |
| Complaints and public stats | `app/Services/ComplaintService.php`, `ComplaintStatsService.php` |
| Regulatory pages | CMS pages seeded from `database/seeders/cms/*.html`; edited in **Admin → Disclosures & policies** (sanitised, versioned) |
| Admin console | `app/Filament/*`, panel config in `app/Providers/Filament/AdminPanelProvider.php` |
| Audit log | spatie/activitylog on all business models, plus explicit entries (PAN views, exports, verifications) |
| Scheduler | `routes/console.php` |

### Security measures

- **Input and access control:** CSRF on all forms; FormRequests or validation everywhere; policies for payments, files and complaints.
- **KYC data at rest:** PAN, DOB and address are encrypted. PAN is shown masked and looked up by HMAC. Viewing the full PAN is audited.
- **Uploads:** stored in `storage/app/private` and served only through authorising controllers, never from `public/`.
- **Rate limits:** login lockout (5 per 15 minutes per email+IP), plus limits on registration, password reset, OTP, payments, complaints, the lead form and downloads.
- **Security headers:** nonce-based CSP, X-Frame-Options DENY, HSTS, Referrer-Policy, nosniff and Permissions-Policy (`app/Http/Middleware/SecurityHeaders.php`).
  - Alpine needs `'unsafe-eval'`.
  - The admin console also allows inline scripts, which Filament requires.
  - No third-party script hosts are allowed, and no CDNs are used.
- **HTTPS and cookies:** forced HTTPS; secure, httponly, encrypted session cookies.
- **Sessions:** 30-minute idle logout for clients and admins (logged), no "remember me", and "log out other devices" for both.
- **Admin 2FA:** TOTP is mandatory, with hashed one-time recovery codes; the code is asked for again in each new session.
- **Record retention:** clients cannot delete their accounts online, recommendations can't be hard-deleted, and login logs and the audit log are never pruned (SEBI's 5-year retention).

### Scheduled jobs (`routes/console.php`)

| Job | When (IST) |
|---|---|
| `queue:work --stop-when-empty` (sends queued email) | every minute |
| `ra:expire-subscriptions` | daily 00:05 |
| `ra:send-renewal-reminders` (7 days and 1 day before expiry) | daily 09:00 |
| `ra:complaint-stats` (previous month's public complaint figures) | 1st of month, 00:30 |
| `backup:clean`, `backup:run`, `backup:monitor` | daily 01:30 / 02:00 / 03:00 |
| `queue:prune-failed --hours=720`, `auth:clear-resets` | daily 03:30 / 03:40 |

### Useful commands

```bash
php artisan ra:make-admin ops@example.com --name="Ops"   # add another admin (prompts for password)
php artisan ra:reset-admin-2fa ops@example.com          # admin lost phone and recovery codes
php artisan ra:complaint-stats --month=2026-10           # rebuild one month (manual edits kept)
php artisan ra:complaint-stats --all
php artisan backup:run                                   # manual backup
php artisan queue:failed                                 # emails that could not be sent
```

## Front-end changes

The server has no Node, so after changing Blade views, Tailwind classes or `resources/js`, run this locally and commit:

```bash
npm run build
git add public/build
```
