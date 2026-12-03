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

After every fresh `git clone`, run **one** command from the project folder:

```bash
composer run setup    # vendor/ + node_modules, local .env, APP_KEY, SQLite DB, tables, demo data, assets
composer run dev      # site + queue worker (sends emails) + logs + Vite
```

`vendor/` and `node_modules/` are not in git (they are rebuilt from `composer.lock` / `package-lock.json`),
so a fresh clone fails with *"Failed opening required vendor/autoload.php"* until `composer run setup`
(or at least `composer install`) has run. `setup` is safe to re-run: it keeps an existing `.env` and `APP_KEY`
and only seeds on the run that creates `.env`.

**Faster admin panel locally:** enable OPcache in your `php.ini` (`zend_extension=opcache`, `opcache.enable=1`,
`opcache.validate_timestamps=1`, `opcache.revalidate_freq=0`). Without it every Filament page recompiles
thousands of PHP files (≈3–4 s per page instead of ≈0.1 s).

### Local `.env`

`.env.example` holds the **production** defaults. `composer run setup` creates `.env` from it with these local values:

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

## Run with Docker (any computer)

For running and testing the site on a PC. It is **not** used on Hostinger shared hosting, which cannot run Docker (see [DEPLOY_HOSTINGER.md](DEPLOY_HOSTINGER.md)).

Needs only [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows/macOS) or Docker Engine with the Compose plugin (Linux). PHP, Composer, Node and MySQL are not needed on the machine. Start Docker Desktop and wait for "Engine running" before using the commands below.

### First run

```bash
git clone <repo-url> alpharesearch
cd alpharesearch
cp .env.docker.example .env.docker      # Windows PowerShell: copy .env.docker.example .env.docker
# edit .env.docker: ADMIN_EMAIL / ADMIN_PASSWORD (12+ chars), RA details, mail settings
docker compose up -d --build
docker compose ps                       # wait until web shows "(healthy)"
```

The first build takes 5–10 minutes; later starts take seconds. On first start the `web` container creates the tables and seeds the admin account, plans and CMS pages, and generates `APP_KEY`. Then open:

| What | URL |
|---|---|
| Website | http://localhost:8080 |
| Admin panel | http://localhost:8080/ra-console (`ADMIN_EMAIL` / `ADMIN_PASSWORD` from `.env.docker`, 2FA setup on first login) |
| Mailbox (Mailpit) | http://localhost:8025 (emails land here while `.env.docker` uses the Mailpit settings from the example) |

`.env.docker` holds real passwords, so it is git-ignored; only `.env.docker.example` (placeholders) is committed. Copy your filled-in `.env.docker` to another computer by hand.

`SEED_DEMO_DATA=true` has no effect in Docker: the image is built without dev packages (Faker), so only the admin account, plans and CMS pages are seeded.

Always open `localhost:8080`, not `127.0.0.1:8080`: cookies are per host name, and mixing the two causes 419 "Page Expired" errors.

### Containers and data

| Service | What it does |
|---|---|
| `web` | Apache + PHP 8.3 serving the site; runs migrations and first-time seeding on start |
| `queue` | Queue worker (sends queued emails) |
| `scheduler` | Laravel scheduler, replaces the Hostinger cron entry (expiries, reminders, backups) |
| `db` | MySQL 8.4 (database `alpharesearch`, separate from the local SQLite database) |
| `mailpit` | Catches outgoing email when `MAIL_HOST=mailpit` |

Uploads, logs and the generated `APP_KEY` live in the `storage` volume; the database lives in the `mysql` volume. Both survive `stop`, `down` and rebuilds; only `down -v` deletes them.

### Commands

Run these from the project folder.

| Task | Command |
|---|---|
| Start (after a reboot, or after `stop`) | `docker compose up -d` |
| Stop (keeps containers and data) | `docker compose stop` |
| Stop and remove containers (keeps data) | `docker compose down` |
| Status / health | `docker compose ps` |
| Rebuild after changing code, views or CSS | `docker compose up -d --build` |
| Apply changes to `.env.docker` | `docker compose up -d` (recreates the containers) |
| Follow logs | `docker compose logs -f web` (or `web queue scheduler`) |
| Laravel log file | `docker compose exec web tail -n 50 storage/logs/laravel.log` |
| Run an artisan command | `docker compose exec -u www-data web php artisan <command>` |
| Create / promote an admin | `docker compose exec -u www-data web php artisan ra:make-admin you@example.com --name="Your Name"` |
| Reset an admin's 2FA (lost phone) | `docker compose exec -u www-data web php artisan ra:reset-admin-2fa you@example.com` |
| Tinker | `docker compose exec -u www-data web php artisan tinker` |
| Shell inside the app | `docker compose exec -u www-data web bash` |
| MySQL console | `docker compose exec db mysql -ualpharesearch -palpharesearch alpharesearch` |
| Run a backup now | `docker compose exec -u www-data web php artisan backup:run` |
| Start over: empty database and uploads | `docker compose down -v` then `docker compose up -d --build` |

Notes:
- Use `-u www-data` with `exec` so files the command creates (logs, cache) stay writable by the app.
- Different port: set `APP_PORT=9000` (and `MAILPIT_PORT` for the mailbox) in your shell before `docker compose up -d`, and change `APP_URL` in `.env.docker` to `http://localhost:9000`.
- Demo accounts: `SEED_DEMO_DATA=true` has no effect in Docker. The image is built without dev packages (Faker), so only the admin account, plans and CMS pages are seeded.

### Troubleshooting

| Problem | Fix |
|---|---|
| `docker: command not found` / cannot connect to the Docker daemon | Start Docker Desktop and wait for "Engine running". |
| `env file .env.docker not found` | Copy `.env.docker.example` to `.env.docker` (see First run). |
| `port is already allocated` | Another program uses 8080 or 8025: stop it, or use a different port (see Notes). |
| `web` stays "starting" or keeps restarting | `docker compose logs web` shows the error, usually a wrong value in `.env.docker` (e.g. `ADMIN_PASSWORD` too short with `APP_ENV=production`). |
| 419 "Page Expired" | Open the site at the exact address in `APP_URL` (`localhost`, not `127.0.0.1`) and refresh the page. |
| Emails not arriving | With `MAIL_HOST=mailpit` they are at http://localhost:8025. With Gmail, `MAIL_PASSWORD` must be a 16-character App Password; check spam. |
| Code changes not showing | `docker compose up -d --build` (the code is baked into the image). |

## Tests

```bash
php artisan test
```

The suite has 126 tests. They cover the required flows:
- registration and login logging
- lockout after 5 failures in 15 minutes
- KYC gating before payment
- payment → verify → subscription → recommendation visible
- expired subscription hides research
- clients cannot reach another client's payment or files
- admin-only routes are blocked for clients

They also cover security headers, the idle timeout, device logout, every scheduled command and the admin screens.

<details>
<summary><strong>All 123 test cases</strong> (click to expand)</summary>

**Public site** (`tests/Feature/PublicSiteTest.php`)

1. Renders the landing page with all sections and registration numbers
2. Renders every regulatory page at its own URL with tokens replaced (8 pages: `/disclosures`, `/investor-charter`, `/terms`, `/privacy`, `/refund-policy`, `/mitc`, `/disclaimer`, `/complaints-status`)
3. Never exposes non-public config values through CMS tokens
4. Uses admin setting overrides over `.env` values
5. Sanitises CMS HTML
6. Logs the disclaimer acknowledgement and sets a 30-day cookie
7. Hides the disclaimer gate once acknowledged for the current version
8. Stores a callback lead and queues an email to the admin
9. Validates the lead form and requires consent
10. Silently drops honeypot (bot) submissions
11. Rate limits the lead form
12. Sends guests choosing a plan to registration and remembers the plan

**Registration and login** (`tests/Feature/Auth/*`)

1. Login screen can be rendered
2. Users can authenticate using the login screen
3. Users cannot authenticate with an invalid password
4. Users can log out
5. Registration screen can be rendered
6. New users can register, become clients and are sent to onboarding
7. Registration enforces password policy, mobile format and risk acknowledgement
8. Unverified users are sent to email verification before onboarding
9. An unverified sign-up does not block its email: registering again replaces it
10. Verified accounts, accounts verified before an email change, and admins keep their email
11. `ra:prune-unverified-users` deletes only old, never-verified client sign-ups
12. Email verification screen can be rendered
13. Email can be verified
14. Email is not verified with an invalid hash
15. Confirm-password screen can be rendered
16. Password can be confirmed
17. Password is not confirmed with an invalid password
18. Reset-password link screen can be rendered
19. Reset-password link can be requested
20. Reset-password screen can be rendered
21. Password can be reset with a valid token
22. Password can be updated
23. Correct current password must be provided to update the password

**Login logging and lockout** (`tests/Feature/LoginLoggingTest.php`)

1. Logs a successful login with parsed user agent and updates last login
2. Logs failed logins with a reason, including unknown emails
3. Locks out after 5 failed attempts within 15 minutes and logs the lockout
4. Refuses deactivated accounts and admins on the client login and logs why
5. Logs logout
6. Signs out a client whose account is deactivated mid-session

**Onboarding: profile, KYC, risk, consents** (`tests/Feature/OnboardingTest.php`)

1. Walks a client through all four steps and records everything
2. Does not let clients skip ahead
3. Rejects minors, bad PAN formats and duplicate PANs
4. Gates payment on onboarding and on KRA verification
5. Lets payment proceed without verification when the RA disables that requirement
6. Requires fresh consent when a document version changes
7. Requires a fresh PAN when KYC is rejected, and locks name/PAN once verified
8. Scores the risk questionnaire into categories with caps
9. Requires an OTP when mobile verification is enabled

**Payments, invoices and subscriptions** (`tests/Feature/PaymentFlowTest.php`)

1. Shows the invoice summary and CeFCoM instructions on checkout
2. Blocks checkout until onboarding and KYC verification are complete
3. Creates a pending payment with a private screenshot and notifies staff and client
4. Validates amount, reference uniqueness, date and upload type/size
5. Requires a suitability acknowledgement when the plan exceeds the client's risk profile
6. Verifies a payment → subscription active → invoice → recommendation visible
7. Extends an existing subscription instead of overlapping it, and numbers invoices sequentially
8. Rejects a payment with a reason and lets the client resubmit
9. Only lets admins verify or reject
10. Never lets a client see another client's payment, proof or invoice
11. Regenerates a missing invoice PDF on download
12. Sends logged-in clients from a plan card straight to checkout

**Client portal** (`tests/Feature/ClientPortalTest.php`)

1. Shows a locked state with no research to clients without a subscription
2. Hides research once the subscription has expired
3. Shows only published research for the client's active plans, with disclosure footer and timeline
4. Shows "Expiring in N days" close to the end date
5. Filters research by status, segment and date range
6. Serves research PDFs only to subscribers of that plan
7. Blocks downloads for drafts and withdrawn (soft-deleted) recommendations
8. Lets a client raise and track a complaint with a ticket number
9. Validates complaints and keeps them private to their owner
10. Renders the subscription and profile & KYC pages with masked PAN

**Client profile** (`tests/Feature/ProfileTest.php`)

1. Profile page is displayed
2. Email can be updated and must be re-verified
3. Email verification status is unchanged when the email address is unchanged
4. Clients cannot delete their account online (record retention)

**Admin console** (`tests/Feature/AdminPanelTest.php`)

1. Keeps clients and guests out of the admin console
2. Forces 2FA enrolment, then a per-session challenge
3. Accepts a recovery code once
4. Logs admin logins, refuses non-admins and locks out after repeated failures
5. Renders every admin screen
6. Creates a draft recommendation with a PDF, publishes it once and notifies subscribers
7. Records post-publish changes as updates and withdraws with a reason
8. Verifies and rejects payments from the table, with audit trail
9. Exports payments as CSV including only filtered rows
10. Lets admins set KRA status (remarks required for rejection) and deactivate clients
11. Updates complaints with resolution and regenerates public stats
12. Versions CMS edits and sanitises HTML
13. Saves setting overrides and falls back to `.env` when cleared
14. Shows dashboard widgets with live figures
15. Keeps login logs and audit log read-only
16. Blocks clients from admin-only file routes

**Security** (`tests/Feature/SecurityTest.php`)

1. Sends security headers with a nonce-based CSP on public pages
2. Relaxes script-src only for the admin console, never allowing third-party hosts
3. Adds HSTS on https and redirects http to https when forced
4. Signs clients out after 30 idle minutes and logs the reason
5. Signs admins out after 30 idle minutes
6. Answers idle Livewire requests with 419 so the page reloads to the login screen
7. Ignores "remember me" so the idle timeout cannot be bypassed
8. Logs out a client's other devices after confirming the password
9. Rejects a session whose stored password hash is stale (another device after logout-others or a password change)
10. Lets admins log out their other devices from the profile page
11. Keeps secure session cookie settings for production

**Scheduled jobs and commands** (`tests/Feature/SchedulerTest.php`)

1. Registers every scheduled job on the single cron entry
2. Expires subscriptions past their end date
3. Sends 7-day and 1-day renewal reminders once each
4. Skips reminders for clients who already renewed or are deactivated
5. Snapshots last month's complaint statistics on the 1st, keeping manual rows
6. Drains the database queue from the scheduler
7. Creates admins and resets admin 2FA from the command line

**Data model rules** (`tests/Feature/DomainModelTest.php`)

1. Encrypts PAN at rest, masks it for display and keeps a lookup hash
2. Does not allow role escalation through mass assignment
3. Only lets active admins into the Filament panel
4. Scopes recommendations to the client's active subscriptions
5. Freezes published recommendations and blocks hard deletes
6. Generates sequential complaint ticket numbers
7. Formats rupees with Indian digit grouping

**Framework smoke tests** (`tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php`)

1. Home page returns a successful response
2. `true` is true (unit test placeholder)

To run one group only, for example: `php artisan test tests/Feature/PaymentFlowTest.php`

</details>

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
| `ra:prune-unverified-users` (deletes client sign-ups that never verified their email, after 7 days) | daily 03:50 |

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
