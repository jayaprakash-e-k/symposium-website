# Symposium

An open-source website and management system for college technical symposiums: public landing page,
participant registration with teams, paper submissions, payments, QR check-in, email templates and a
full admin/coordinator panel. One installation serves one college; everything college-specific is
configured from the admin panel.

Built with Laravel 13, Filament 5 and Tailwind CSS 4. Licensed under [MIT](LICENSE).

## Features

- **Landing page** — editorial design, configurable sections (events, agenda, speakers, prizes, sponsors,
  gallery, FAQ, venue), SEO meta and structured data, sitemap.
- **Participants** — registration with 6-digit email verification, team events, paper upload, feedback,
  downloadable pass with a check-in QR code.
- **On-spot** — venue and per-event QR codes for walk-in self-registration; staff check-in scanner.
- **Payments** — optional Razorpay (registration fee and per-event fees), on-spot collection, receipts.
- **Admin panel** — roles & permissions (config-driven, editable in the UI), coordinators scoped to their
  events, optional multi-department mode with department admins, results, exports, announcements,
  editable email templates, team page, first-run setup wizard, system & update checks.

## Quick start (local)

```bash
git clone https://github.com/jayaprakash-e-k/symposium-website.git symposium && cd symposium
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# set DB_*, MAIL_* (Mailpit works out of the box), ADMIN_EMAIL and ADMIN_PASSWORD in .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Sign in at `/login` with the admin from `.env`; the setup wizard asks for your college and symposium details.

Want sample data instead? `php artisan migrate:fresh && php artisan db:seed --class=DemoSeeder`
(every demo account uses the password `Test@1234`, e.g. `admin@example.com`).

### Faster local pages

Without caches every request rediscovers the admin panel's pages and the settings classes (~1 s per
page on a small machine). Cache just those two while developing (~0.1 s per page):

```bash
php artisan filament:optimize && php artisan settings:discover
```

Re-run them after adding an admin page/resource or a settings class (or clear them with
`php artisan filament:optimize-clear`). On a live site use `php artisan optimize`, which caches
everything (see [DEPLOY.md](DEPLOY.md#performance)).

## Documentation

- [User guide](docs/README.md) — how to use every page, with screenshots (for organisers and participants)
- [DEPLOY.md](DEPLOY.md) — production setup, web server, queues, payments, updates
- [CREDITS.md](CREDITS.md) — third-party packages, fonts and images
- `config/permissions.php` — every permission and default role

## Testing

```bash
php artisan test
vendor/bin/pint --test
```

## Security

Please report vulnerabilities privately to the maintainers rather than opening a public issue.

## License

MIT © DuoDev and contributors.
