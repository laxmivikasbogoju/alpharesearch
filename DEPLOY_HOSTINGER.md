# Deploying to Hostinger (Business shared hosting)

This guide takes the site from a fresh Hostinger account to a live, HTTPS-only site.

Throughout, replace:

| Placeholder | Meaning | Example |
|---|---|---|
| `u123456789` | your Hostinger username (hPanel → Advanced → SSH Access) | `u123456789` |
| `example.com` | your domain | `alpharesearch.in` |
| `APP_DIR` | where the app lives (outside `public_html`) | `/home/u123456789/domains/example.com/alpharesearch` |

Layout on the server once set up:

```
/home/u123456789/domains/example.com/
├── alpharesearch/            ← the Laravel app (APP_DIR): code, .env, storage, vendor
│   └── public/               ← the only web-visible folder
└── public_html  →  alpharesearch/public    (symlink)
```

Only `public/` is reachable from the web. `.env`, `storage/` (including KYC uploads, payment proofs and invoices) and the code itself are not.

---

## 1. Select PHP 8.3 and extensions

1. hPanel → **Websites → Manage → Advanced → PHP Configuration**.
2. **PHP version:** select **PHP 8.3** and save.
3. **PHP extensions** tab: make sure these are ticked: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `sodium`, `tokenizer`, `xml`, `zip`.
4. **PHP options** tab (recommended): `memory_limit` 256M, `upload_max_filesize` 12M, `post_max_size` 16M, `max_execution_time` 60.

## 2. Create the database

1. hPanel → **Databases → MySQL Databases**.
2. Create a database and a user, e.g. `u123456789_ra` / `u123456789_ra`, with a long random password. Hostinger adds the `u123456789_` prefix itself.
3. Note the **database name**, **username** and **password**. The host is `localhost`.

## 3. Enable SSH and check the tools

hPanel → **Advanced → SSH Access** → enable it and note the IP and port (usually `65002`).

```bash
ssh -p 65002 u123456789@YOUR.SERVER.IP

php -v            # must say 8.3.x
composer -V       # must say Composer 2.x
which php         # note this path for the cron job (step 11)
```

- If `php -v` shows an older version, use the full path `/opt/alt/php83/usr/bin/php` in every command below and in the cron job.
- If `composer -V` shows 1.x, use `composer2`.

## 4. Upload the code

**Option A: git (recommended, makes updates easy).** Push this repository to a **private** GitHub or GitLab repo. Add the server's SSH key as a read-only deploy key: run `ssh-keygen -t ed25519` on the server, then `cat ~/.ssh/id_ed25519.pub`. Then:

```bash
cd /home/u123456789/domains/example.com
git clone git@github.com:YOUR-ACCOUNT/alpharesearch.git alpharesearch
```

**Option B: zip upload.**
1. On your PC, in the project folder, run `git archive -o alpharesearch.zip HEAD`.
2. In hPanel → **Files → File Manager**, upload it to `domains/example.com/`.
3. Extract it into a folder named `alpharesearch`.

`public/build` (the compiled CSS/JS) is committed, so the server never needs Node.

## 5. Install PHP dependencies

```bash
cd APP_DIR
composer install --no-dev --optimize-autoloader
```

## 6. Create `.env`

```bash
cp .env.example .env
chmod 600 .env
nano .env
```

Fill in at least:

| Key | Value |
|---|---|
| `APP_URL` | `https://example.com` (https, no trailing slash) |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` (already set; never set debug to true on the live site) |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | from step 2 |
| `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | from step 10 |
| `ADMIN_NOTIFY_EMAIL` | the inbox that receives payment, KYC, complaint and lead alerts |
| `BACKUP_NOTIFY_EMAIL` | where backup success/failure emails go |
| `BACKUP_ARCHIVE_PASSWORD` | a long random password; **store it in your password manager** |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | the first admin (password: 12+ characters) |
| `ADMIN_PATH` | the admin console URL path (default `ra-console`; you may choose something less guessable) |
| `RA_*` | your registration details (see COMPLIANCE_TODO.md); most can also be changed later in Admin → Settings |

Leave `SESSION_SECURE_COOKIE=true` and `FORCE_HTTPS=true`. They need SSL, which step 9 sets up before anyone uses the site.

## 7. Generate the key, migrate and seed

```bash
php artisan key:generate --force
php artisan migrate --seed --force
php artisan storage:link
```

> **Back up `APP_KEY` now.** Copy the `APP_KEY=` line from `.env` into your password manager. PAN, date of birth, address and 2FA secrets are encrypted with it. If the key is lost, that data cannot be recovered, even from a database backup.

Seeding creates the admin account, the three starter plans and the regulatory pages, which are templates. Demo data is never seeded in production. Re-running `db:seed` later is safe: it never overwrites an existing admin's password.

Clear `ADMIN_PASSWORD` from `.env` after this step. It is only used for seeding.

## 8. Point the domain at `public/`

The recommended method is a symlink:

```bash
cd /home/u123456789/domains/example.com
mv public_html public_html.bak          # keep Hostinger's default page, just in case
ln -s alpharesearch/public public_html
ls -la                                  # public_html -> alpharesearch/public
```

Open `https://example.com/up`; it should say the application is up. Once the site works, you can delete `public_html.bak`.

<details>
<summary>Alternative if symlinks are not possible: copy <code>public/</code> into <code>public_html</code></summary>

1. Copy everything inside `APP_DIR/public/`, including `.htaccess`, into `public_html/`.
2. Edit `public_html/index.php` and change the three paths:
   ```php
   if (file_exists($maintenance = __DIR__.'/../alpharesearch/storage/framework/maintenance.php')) {
   require __DIR__.'/../alpharesearch/vendor/autoload.php';
   $app = require_once __DIR__.'/../alpharesearch/bootstrap/app.php';
   ```
3. After **every** update, copy `public/build/` and `public/css`/`public/js` again.

</details>

## 9. SSL (HTTPS)

1. hPanel → **Security → SSL** → install the free SSL certificate for `example.com` and `www.example.com`. Wait until it shows **Active**.
2. Optional: hPanel → **Domains** → set up a redirect from `www` to the bare domain, or the other way round, so there is a single address.
3. The app redirects all `http://` requests to `https://`, both in `public/.htaccess` and in Laravel, and sends HSTS headers.

Check: `http://example.com` should redirect to `https://example.com` with a padlock.

## 10. Email (SMTP)

1. hPanel → **Emails** → create a mailbox such as `noreply@example.com`. Create `research@`, `grievance@` and `compliance@` too if you use them in `.env`.
2. In `.env`:
   ```dotenv
   MAIL_MAILER=smtp
   MAIL_SCHEME=smtps
   MAIL_HOST=smtp.hostinger.com
   MAIL_PORT=465
   MAIL_USERNAME=noreply@example.com
   MAIL_PASSWORD=the-mailbox-password
   MAIL_FROM_ADDRESS="noreply@example.com"
   ```
3. hPanel → **Emails → Email Domain Health / DNS**: make sure **SPF, DKIM and DMARC** are set, or client emails will land in spam.
4. Send a test email. It goes out immediately, without the queue:
   ```bash
   php artisan tinker --execute="Mail::raw('SMTP works', fn (\$m) => \$m->to('you@example.com')->subject('SMTP test'));"
   ```

All app emails are queued, so they are only sent once the cron job (step 11) is running.

## 11. Cron (one entry runs everything)

hPanel → **Advanced → Cron Jobs** → **Custom**:

| Field | Value |
|---|---|
| Schedule | every minute (`* * * * *`) |
| Command | `/usr/bin/php APP_DIR/artisan schedule:run >> /dev/null 2>&1` |

Use the PHP path from step 3 (`which php`, or `/opt/alt/php83/usr/bin/php`).

This single entry runs:
- the email queue, every minute
- subscription expiry
- renewal reminders
- the monthly complaint statistics
- the daily backup
- clean-up jobs

The full table is in README.md. Check it with:

```bash
php artisan schedule:list
```

If your plan doesn't allow every-minute crons, use every 5 minutes. Emails will then go out up to 5 minutes later.

## 12. Optimise (cache config, routes and views)

```bash
cd APP_DIR
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
php artisan filament:optimize      # caches Filament components and icons
```

**After any `.env` change, run `php artisan config:cache` again.** Until you do, the old values stay in effect.

## 13. First login and go-live checklist

1. Open `https://example.com/ADMIN_PATH` (e.g. `/ra-console`), sign in, and **set up 2FA** immediately. Scan the QR code with Google Authenticator, Microsoft Authenticator or 1Password, and **save the recovery codes offline**.
2. **Admin → Settings:** check every registration, officer and contact detail.
3. **Admin → Disclosures & policies:** review and finalise every page. They are marked *REVIEW WITH COMPLIANCE*; see COMPLIANCE_TODO.md.
4. **Admin → Plans:** set real fees, durations and descriptions.
5. Register a test client with your own email. Walk through onboarding, payment submission, verification and the dashboard, and check that every email arrives.
6. Run `php artisan backup:run`, then check that a zip appears under `storage/app/private/` and that a backup email arrives.
7. Test the security headers at https://securityheaders.com and the SSL at https://www.ssllabs.com/ssltest/.

More admins: `php artisan ra:make-admin person@example.com --name="Full Name"`.

---

## Updating the site later

On your PC: make changes, run `npm run build` if views or CSS changed, run `php artisan test`, commit and push. Then on the server:

```bash
cd APP_DIR
php artisan down --retry=60
git pull                                   # or upload and extract a new zip over the folder
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan filament:optimize
php artisan up
```

## Backups

- **What and when:** a daily backup at 02:00 IST to `APP_DIR/storage/app/private/<APP_NAME>/`.
- **Contents:** a zip with a gzipped database dump, `.env`, and all private uploads (KYC, payment proofs, invoices, research PDFs). It is encrypted when `BACKUP_ARCHIVE_PASSWORD` is set.
- **Retention:** every backup for 7 days, then daily for 16 days, weekly for 8 weeks, monthly for 4 months, and yearly for 2 years. Change this in `config/backup.php` → `cleanup`.
- **Keep copies off this server.** Download the latest zip at least weekly (File Manager or `scp -P 65002 u123456789@IP:APP_DIR/storage/app/private/*/*.zip .`) to encrypted storage you control. Hostinger's own daily backups (hPanel → Files → Backups) are an extra layer, not a replacement.
- SEBI requires records to be kept for at least 5 years. Keep a yearly archive copy accordingly.

**Restore:**
1. Unzip with the archive password.
2. Import `db-dumps/mysql-*.sql.gz` through hPanel → phpMyAdmin, or with `gunzip -c dump.sql.gz | mysql -u USER -p DBNAME`.
3. Copy `storage/app/private` back.
4. Restore `.env` with the **original `APP_KEY`**.

## Troubleshooting

| Symptom | Fix |
|---|---|
| "500 Server Error" | Read `APP_DIR/storage/logs/laravel.log`. Common causes: a wrong DB password, a missing PHP extension, or forgetting `config:cache` after editing `.env`. |
| "Vite manifest not found" | `public/build` is missing; upload it, or run `npm run build` locally and redeploy. |
| "419 Page expired" on every form | `APP_URL` must be `https://…` and SSL must be active, because session cookies are `secure`. |
| Redirect loop | A CDN or proxy terminates SSL: set `TRUSTED_PROXIES` to its IPs (or `*` only if the proxy is Hostinger's own CDN), then run `config:cache`. |
| Emails not arriving | Check the cron job is running (`php artisan schedule:list`), run `php artisan queue:work --stop-when-empty` by hand, and look at `php artisan queue:failed`. Then check SPF/DKIM. |
| Admin lost phone and recovery codes | `php artisan ra:reset-admin-2fa admin@example.com`; they enrol again at the next login. |
| Backup fails: "mysqldump not found" | Run `which mysqldump`, then in `config/database.php` add `'dump' => ['dump_binary_path' => '/usr/bin/']` (that folder) to the `mysql` connection and run `config:cache`. |
| Changes to `.env` ignored | `php artisan config:cache` |
