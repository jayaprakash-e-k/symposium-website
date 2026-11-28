# User guide

This guide explains how to run a symposium with this website: the public site, what participants
do, and every page of the admin panel. The screenshots use the built-in demo data ("TECHNOVA 2K26"
at "Demo College of Engineering"). Your site will show your own college, names and colours.

For installing and hosting the app, see [DEPLOY.md](../DEPLOY.md).

## What the app does

- **Public website**: a landing page built from your settings (events, agenda, speakers, prizes,
  sponsors, gallery, FAQ, venue, contacts), with a generated poster, event pages, a team page and
  a contact form.
- **Participants** create one account, verify their e-mail with a 6-digit code, get a participant
  ID (e.g. `TNV0091`), register for events alone or as a team, upload papers, pay fees online
  (optional), give feedback and download certificates.
- **Organisers** manage everything from the admin panel at `/admin`: events, registrations,
  check-in, results, certificates, payments, reports, website content, e-mails and settings.

Everyone signs in at the same page, `/login`. Participants go to their dashboard; staff go to the
admin panel.

## Roles

Each staff account has one or more roles. A role is a set of permissions, which you can adjust
under **Users & access → Roles** (see [Users & access](admin/users-and-access.md)).

| Role | Who it is for | What they can do |
|---|---|---|
| **Super Admin** | The person responsible for the installation | Everything, including roles, staff accounts and **System & updates**. Cannot be edited. |
| **Administrator** | The organising office | Runs the symposium: events, people, payments, certificates, reports, website, e-mails and all settings. Can view, but not change, staff and roles. |
| **Overall Coordinator** | The faculty convenor on event day | All events: registrations, papers, results, certificates, check-in, payments (view and record), announcements and reports. |
| **Event Coordinator** | Student and faculty coordinators | Only the events assigned to them: registrations, attendance, papers, results, certificates, check-in and reports. |
| **Department Admin** | Head of a department (multi-department symposiums) | Everything for the events of their own departments, including creating events and coordinators. |
| **Participant** | Students | Their own dashboard only. No admin access. |

Coordinators and department admins only ever see the events they manage, even in reports,
exports and search.

## Guides

**Getting started**
- [Getting started](getting-started.md): first sign-in, the setup wizard, two-factor
  authentication, finding your way around the admin panel

**Public site and participants**
- [The public website](public-site.md)
- [Participant guide](participant-guide.md): share this with students

**Admin panel** (in sidebar order)
- [Symposium](admin/symposium.md): check-in, departments, events, registrations, paper
  submissions, results, certificates, certificate templates, QR codes
- [People](admin/people.md): participants, import and export, coordinators
- [Finance](admin/finance.md): payments, recording fees at the desk, receipts
- [Reports](admin/reports.md): the eight reports, filters, exports
- [Website](admin/website.md): gallery, messages, speakers, feedback, sponsors, team page
- [Communication](admin/communication.md): e-mail templates and announcements
- [Users & access](admin/users-and-access.md): staff, roles, audit log, resetting two-factor
- [Settings](admin/settings.md): every settings page, plus System & updates

## After updating the app

When a new version is installed, an administrator (or your hosting person) runs:

```bash
php artisan migrate --force
php artisan permissions:sync
```

`permissions:sync` adds any new permissions and grants new default permissions to the built-in
roles (Administrator, Coordinator and so on). Permissions you removed from a role in the Roles
screen stay removed. Super Admins can also run both from **Settings → System & updates**.

## Regenerating the screenshots

The images in `docs/images` are captured from a local copy with the demo data by
[`docs/tools/capture-screenshots.cjs`](tools/capture-screenshots.cjs). The list of shots, with
the numbered highlight boxes, is in [`docs/tools/shots.cjs`](tools/shots.cjs).

1. Seed the demo data on a local database: `php artisan db:seed --class=DemoSeeder`, then the
   docs-only accounts: `php artisan db:seed --class=DocsAccountsSeeder` (refuses to run in
   production). It prints `DOCS_TOTP_SECRET=…`; keep it for step 4.
2. Install a browser for Playwright once (nothing is added to `package.json`):
   `npx playwright install chromium`.
3. Start the app twice from the `public/` folder, with `APP_URL` matching each port so uploaded
   images load (`R=../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`):
   - `APP_URL=http://127.0.0.1:8099 REQUIRE_TWO_FACTOR_ROLES= php -S 127.0.0.1:8099 $R`
     (two-factor enforcement off, for the normal screenshots)
   - `APP_URL=http://127.0.0.1:8098 REQUIRE_TWO_FACTOR_ROLES=admin php -S 127.0.0.1:8098 $R`
     (only needed for the "two-factor set-up required" screenshot)
4. Run `DOCS_TOTP_SECRET=… DOCS_ENFORCED_BASE_URL=http://127.0.0.1:8098 node docs/tools/capture-screenshots.cjs`
   (or pass a name filter, e.g. `admin/settings`).

Environment variables:

| Variable | Default | Purpose |
|---|---|---|
| `PLAYWRIGHT_MODULE` | `playwright-core` | Module name or path to load Playwright from |
| `PLAYWRIGHT_CHROMIUM` | Playwright's own browser | Path to a Chromium or chrome-headless-shell binary |
| `DOCS_BASE_URL` | `http://127.0.0.1:8099` | Where the app is running |
| `DOCS_ENFORCED_BASE_URL` | none | Second server with two-factor enforced (set-up required screen) |
| `DOCS_PASSWORD` | `Test@1234` | Demo password |
| `DOCS_ACCOUNTS_PASSWORD` | `Docs@12345` | Password of the docs-only accounts |
| `DOCS_TOTP_SECRET` | none | Authenticator secret of `docs-2fa@example.com`, printed by the seeder |
| `DOCS_ADMIN` and similar | demo accounts | Accounts used for each role (see the top of the script) |

Super-admin pages are captured as `docs-admin@example.com` (no two-factor; the capture server has
enforcement off), and the two-factor screens as `docs-2fa@example.com`. Never create these
accounts on a live site. The script only opens pages, forms and pop-ups; it never saves anything.
