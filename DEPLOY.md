# Deploying the Symposium app

One installation serves one college. Everything college-specific (name, logos, colours,
dates, fees, contacts, content) is configured after install in **Admin → Settings**.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `fileinfo`, `openssl`
- MySQL 8 / MariaDB 10.6+
- Composer 2, Node 20+ (only to build assets; can be done before upload)

## First install

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build          # or upload a locally built public/build
cp .env.example .env              # then edit: APP_URL, DB_*, MAIL_*, APP_ENV=production, APP_DEBUG=false
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan storage:link
php artisan app:create-admin admin@your-college.edu   # prompts for a strong password
php artisan optimize
```

Log in at `/admin`, open **Settings**, and fill in Branding, Symposium, Schedule, Contacts and Registration.

### Two-factor authentication

Staff can protect their account with an authenticator app (with one-time recovery codes) and/or a
code sent by e-mail, from their profile (`/admin/profile`). Staff in the roles chosen under
**Settings → Security** (default: Super Admin and Administrator) must set one up on their next visit
to the admin panel.

If `REQUIRE_TWO_FACTOR_ROLES` is present in `.env` it overrides that setting (comma-separated role
names; an empty value means nobody is forced). Leave it out to manage the list from the admin panel.

If someone loses their phone and recovery codes, a user with the "Reset two-factor" permission opens
**Users & access → Staff**, picks the person and chooses **Reset two-factor**. The person is e-mailed
a security notice and must set two-factor up again. From the server, as a last resort:

```bash
php artisan tinker --execute 'App\Models\User::where("email", "user@college.edu")->update(["app_authentication_secret" => null, "app_authentication_recovery_codes" => null, "has_email_authentication" => false]);'
```

### Audit log

**Users & access → Audit log** records changes to events, registrations, participants, payments,
papers, results, staff, roles and settings, plus sign-ins, failed sign-ins and two-factor changes
(with IP address). Passwords, secrets and tokens are never stored. Entries older than the retention
set in **Settings → Security** are deleted by the scheduler (`activitylog:clean`, daily), so the cron
entry below must be in place.

### Database user

Create a dedicated MySQL user with privileges on the app database only (never `root`):

```sql
CREATE USER 'symposium'@'localhost' IDENTIFIED BY '<strong password>';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES ON symposium_website.* TO 'symposium'@'localhost';
```

## Web server

The document root **must** be the `public/` directory. The project root (`.env`, `storage/`,
`database/`) must never be web-accessible.

**nginx**

```nginx
root /var/www/symposium/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
location ~ /\.(?!well-known) { deny all; }
location /build/   { expires 1y; add_header Cache-Control "public, immutable"; try_files $uri =404; }
location /storage/ { expires 30d; add_header Cache-Control "public"; try_files $uri =404; }
```

**Apache / cPanel**: point the domain's document root at `public/` (the bundled
`public/.htaccess` handles routing). If the host cannot change the document root, use a
subdomain whose root is `public/`. Do not copy `public/` contents into `public_html` with the
app beside it.

Serve the site over HTTPS only and set `APP_URL=https://…` (secure cookies and HSTS follow from it).
Set `SESSION_SECURE_COOKIE=true` in production.

### File permissions

PHP (php-fpm or Apache) must be able to write to `storage/` and `bootstrap/cache/`: compiled
views, cache, sessions, logs, uploads and generated PDFs/posters live there. If it can't, pages
fail with a 500 error such as `tempnam(): file created in the system's temporary directory`.

On a VPS where you deploy as your own user and PHP runs as `www-data`:

```bash
sudo chown -R $USER:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 2775 {} \;   # setgid: new files keep the group
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

or, with ACLs (`sudo apt install acl`), which also covers files created later by either user:

```bash
sudo setfacl -R -m u:www-data:rwX -m u:$USER:rwX storage bootstrap/cache
sudo setfacl -dR -m u:www-data:rwX -m u:$USER:rwX storage bootstrap/cache
```

On shared hosting (cPanel), PHP usually runs as your own account, so nothing is needed. Never
make these folders world-writable (`777`).

### Performance

- Run `php artisan optimize` after every deploy (caches config, routes, views and events).
- Keep `CACHE_STORE` and `SESSION_DRIVER` on `file` (or `redis`) rather than `database`: every
  request otherwise writes to MySQL, which is noticeably slower on small servers.
- Settings are cached (`SETTINGS_CACHE_ENABLED=true`, the default) and refreshed automatically when
  saved in the admin panel; **System & updates → Clear settings cache** forces a reload.
- Make sure OPcache is enabled for PHP-FPM / Apache and large enough: the app has about 18,000 PHP
  files, more than the common default of 10,000, so raise it (more if other sites share PHP-FPM):

  ```ini
  ; /etc/php/8.3/fpm/conf.d/10-opcache.ini
  opcache.memory_consumption=256
  opcache.interned_strings_buffer=32
  opcache.max_accelerated_files=50000
  ```
  then `sudo service php8.3-fpm restart`.
- Run `npm run build` and don't leave the Vite dev server (`npm run dev`) running on a live site;
  delete `public/hot` if it exists.

### Monitoring

`/health` reports `{"status": "ok" | "degraded" | "down"}` (HTTP 503 when down) for uptime monitors
such as UptimeRobot or Better Stack. Set a long random `HEALTH_CHECK_TOKEN` in `.env` to see every
check: `https://your-site/health?token=…` (keep that URL private). The scheduler check needs the cron
entry below; without it the status stays "degraded".

## Mail and queues

| Hosting | `.env` | What else |
|---|---|---|
| Shared / cPanel (no workers) | `QUEUE_CONNECTION=sync` | Nothing: mail is sent during the request. |
| VPS | `QUEUE_CONNECTION=database` (or `redis`) | Run a worker under supervisor: `php artisan queue:work --tries=3 --max-time=3600` |

Cron (both): `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`

Local development uses Mailpit: `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`, UI at http://localhost:8025.

## Poster (optional)

The landing page shows a poster generated from Settings (name, dates, venue, highlights, events,
fees, contacts and a registration QR code) when the server has Chromium or Chrome, e.g.
`sudo apt install chromium` (or set `POSTER_BROWSER=/path/to/chrome`). It is regenerated
automatically when settings or events change, and on demand with:

```bash
php artisan poster:generate --force
```

The live version is always at `/poster`. Without a browser (most shared hosting), upload a poster in
**Settings → Symposium**; an uploaded poster always takes precedence over the generated one.

## Online payments (optional)

The app works without Razorpay (fees are then collected on-spot and recorded by staff).
To enable online payments:

1. Admin → Settings → Payments: enter the Key ID, Key Secret and Webhook Secret (stored encrypted),
   switch **Online payments** on, and use **Test connection**.
2. In the Razorpay dashboard, add a webhook to `https://<your-domain>/webhooks/razorpay` for the
   events `payment.captured` and `order.paid`, using the same webhook secret.
3. Set the registration fee (Settings → Registration) and per-event fees (Events).

Keys may alternatively be supplied via `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`.

## Backups

Every day (02:30 by default) the database and the uploaded files (paper submissions, signatures,
logos, photos, certificate backgrounds) are zipped and copied to the destinations chosen in
**Admin → Settings → Backups**. Resized image copies and the generated poster are left out (they
are recreated automatically); code, `vendor/` and `.env` are never included. Old backups are thinned
out (daily, then weekly, then monthly; the newest is always kept) and problems are e-mailed.

Requirements:

- the scheduler cron entry (`* * * * * php artisan schedule:run`, see above);
- `mysqldump` on the server (`sudo apt install mysql-client`; most cPanel hosts have it);
- enough free disk space for a few archives in `storage/app/backups`.

Destinations:

- **This server** (default): `storage/app/backups`. Protects against mistakes, not against losing
  the server, so add an off-site destination as well.
- **S3 or S3-compatible**: Amazon S3, Cloudflare R2, Backblaze B2, MinIO. Create a private bucket
  and an access key limited to it, then enter key, secret, region (`auto` for R2) and bucket; for
  R2/B2/MinIO also the endpoint URL. Use **Test destinations** on the Backups page.
- **Google Drive** (optional): needs one extra package, installed once on the server:
  `composer require masbug/flysystem-google-drive-ext`. Then create a Google Cloud service account,
  download its JSON key, share a Drive folder with the service account's e-mail address, and enter
  the key and the folder ID in the settings.

Set an **archive password** to encrypt the ZIP files (AES-256); keep it safe, as backups can't be
opened without it. Run a backup by hand with `php artisan backup:run`, check their health with
`php artisan backup:monitor`.

### Restoring a backup

1. Download the ZIP from **Settings → Backups** (or copy it from the destination) and unzip it
   (`unzip 2026-12-04-02-30-00.zip`, entering the archive password if one is set).
2. Put the site in maintenance mode: `php artisan down`.
3. Restore the database (this replaces its contents):
   `mysql -u <user> -p <database> < db-dumps/mysql-<database>.sql`
4. Restore the files: copy `public/` to `storage/app/public/` and `private/` to `storage/app/private/`.
5. `php artisan migrate --force && php artisan optimize:clear && php artisan up`.

## Migrating from the old PHP site

```bash
# point LEGACY_DB_* in .env at the old database, copy the old ppt/ folder somewhere readable
php artisan legacy:import --dry-run
php artisan legacy:import --files=/path/to/old/ppt
```

Participant IDs (e.g. ESEC0001) and existing passwords are preserved. The import is idempotent.

## Updating

```bash
php artisan down
git pull && composer install --no-dev --optimize-autoloader && npm ci && npm run build
php artisan migrate --force && php artisan permissions:sync && php artisan optimize
php artisan up
```

## Checks

```bash
php artisan test        # full test suite
composer audit && npm audit
```
