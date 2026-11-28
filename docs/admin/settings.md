# Settings

[← User guide](../README.md)

Everything that makes the site yours (names, colours, dates, fees, texts) lives under
**Settings**. Each page needs its own permission ("Branding", "Symposium" and so on, in the
Settings group of [Roles](users-and-access.md#roles)). Administrators have all of them. Changes
apply immediately; press **Save changes** at the bottom of each page.

## Branding & theme

![Branding & theme](../images/admin/settings-branding.webp)

- **College**: name, short name, tagline, website and address. Used on the website, e-mails,
  passes, certificates and PDFs.
- **Logos**: college logo, accreditation logo, symposium logo and favicon.
- **Theme colours**: primary, secondary and accent. They colour the website, the admin panel,
  e-mails, the poster and PDFs.
- **Footer**: the credit line at the bottom of the website.

**Re-run setup wizard** (top right) opens the [setup wizard](../getting-started.md#the-setup-wizard-first-sign-in)
with your current settings.

## Symposium

![Symposium settings](../images/admin/settings-symposium-poster.webp)

- **Identity**: name, edition, tagline, organising departments, **participant ID prefix**
  (2–6 letters, e.g. TNV → TNV0001) and **digits** (how many digits follow the prefix; applies
  to new participants), poster, **multi-department symposium**, description and vision.
- **Certificates**: the labels printed under the signature lines of the built-in certificate
  (up to four, left to right), e.g. Event Coordinator, Head of the Department, Principal. They
  are used only when no signatures are chosen in [Signatures](#signatures).
- **When & where**: start and end, venue and the Google Maps embed link.

1. **View poster** opens the generated poster page.
2. **Regenerate poster** redraws it now (shown when the server can render it; see
   [The poster](../public-site.md#the-poster)). Leave **Poster** empty to use the generated one,
   or upload your own design.

## Important dates

![Important dates](../images/admin/settings-schedule.webp)

**Deadlines** that the app enforces: registration opens and closes, paper submission deadline,
feedback opens, results announced. **Timeline shown on the website** adds milestones (label,
date, description) to the landing page.

## Contacts

![Contacts](../images/admin/settings-contacts.webp)

The general e-mail and phone, **faculty coordinators** and **student coordinators** (name, role,
phone) shown on the website and the poster, and **social links** (Instagram, LinkedIn,
WhatsApp, YouTube and so on).

## Registration

![Registration settings](../images/admin/settings-registration.webp)

- **Registration**: online registration on or off, the mode (online, or on-spot only), the
  symposium registration fee (0 for free), whether that fee must be paid before registering for
  events, the maximum number of events per participant, and **on-spot self-registration** by QR
  code.
- **Registration form**: the **degree** and **year of study** options participants choose from,
  and the **terms** statement they must accept.
- **Guidelines**: text and an optional PDF shown to participants on their dashboard.

## Payments

![Payment settings (keys hidden)](../images/admin/settings-payments.webp)

Online payments are optional. Without them, fees are collected at the desk
([Finance](finance.md)).

1. Create a Razorpay account and copy the **Key ID** and **Key secret** (test keys first).
2. Turn **Online payments enabled** on and paste the keys. Secrets are stored encrypted and
   never shown again. (If the key fields are left empty, the app uses the `RAZORPAY_*` values
   from the server's `.env` file instead.)
3. In the Razorpay dashboard, add a webhook to the **Webhook URL** shown on this page, for the
   events `payment.captured` and `order.paid`, and paste its **Webhook secret** here.
4. **Test connection** checks the keys.

## E-mail

![E-mail settings](../images/admin/settings-mail.webp)

The sender **from name** and **from address**, an optional **reply-to** address, and the
**signature** at the end of every e-mail. The mail server itself is configured by whoever hosts
the app (in the `.env` file).

## Regional

![Regional settings](../images/admin/settings-regional.webp)

- **Currency** and **number format** for every amount on the site, e-mails, receipts and exports
  (the preview shows how amounts will look). Change the currency before any fee is collected;
  existing payments keep the currency they were made in. Online payments must use a currency your
  Razorpay account accepts.
- **Phone numbers → Accepted format**: Indian mobile (10 digits starting with 6–9),
  international (E.164, e.g. +447911123456) or any. Used by registration, on-spot sign-up, the
  profile page and imports.

## Home page content

![Home page content](../images/admin/settings-content.webp)

The tabs cover the landing page:

- **Hero & about**: hero heading, subheading and photo, the countdown, and the About text.
- **Sections**: switch each section on or off and drag to reorder.
- **Announcement**: the bar at the top of every page, with an optional link and an end date.
- **Highlights**: short figures such as "₹1,50,000 prize pool" (also used on the poster).
- **Prizes & FAQ**: prize list and frequently asked questions.
- **Venue & travel**: travel information shown with the map.
- **SEO**: the title, description, keywords and sharing image used by search engines and social
  media.

## Security

![Security settings](../images/admin/settings-security.webp)

- **Roles that must use two-factor authentication**: people with these roles must set up
  [two-factor](../getting-started.md#two-factor-authentication) before using the admin panel.
  (If your hosting person sets `REQUIRE_TWO_FACTOR_ROLES` on the server, that wins and this page
  says so.)
- **Audit log → Keep audit log for**: how many days of [audit log](users-and-access.md#audit-log)
  to keep (30 to 3650).

## Signatures

**Settings → Signatures** (permission "Signatures") holds the people who sign documents and their
signature images.

![Signatures](../images/admin/signatures.webp)

1. **Add signatory**: name, designation (for example Principal, Convenor & HOD – CSE), department
   (multi-department symposiums) and the **signature image** (PNG, JPG or WebP up to 2 MB). A
   transparent PNG cropped close to the signature, about 600 × 200 px, looks best. Signature
   images are stored privately: they are never on a public web address and only appear inside
   generated PDFs and on this screen.
2. **Where signatures are used** chooses who signs what:
   - **Classic certificate**: up to four signatories, printed left to right in the order chosen
     (signature, then name and designation under the line). Without any, the built-in
     certificate prints the labels from [Symposium](#symposium).
   - **Paper selection letter**: up to two signatories.
   - **Payment receipts**: one signatory.
3. Drag rows to reorder. Switch **Active** off to hide someone from the lists; **Remove** hides
   them too. Either way, certificates, letters and receipts issued earlier keep printing the
   signature they were issued with.

Designed certificate templates place their own signatures in the
[designer](symposium.md#the-designer).

## System & updates

**Super Admin only** (permission "System & updates"), at the bottom of the Settings group.

![System & updates](../images/admin/system.webp)

1. **Check now** asks GitHub for the latest release.
2. **Maintenance** tasks, each with a **Run** button.

- **Updates**: shows the installed version and checks the project's GitHub releases. When a new
  version is out, it shows the release notes, a **View release** link and **How to update**: the
  exact commands to run on the server, after backing up the database and storage.
- **Environment**: warns about unsafe settings such as debug mode left on in production.
- **Maintenance**: one-click tasks, each logged with your account: Clear all caches, Optimise,
  Clear compiled views, Run database migrations (back up first), Sync roles & permissions,
  Create storage link, Restart queue workers.

Next: [User guide](../README.md)
