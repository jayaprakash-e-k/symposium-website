# The public website

[← User guide](README.md)

Everything on the public site comes from **Settings** and from the events, speakers, sponsors,
gallery and team you add in the admin panel. Nothing needs code changes. Until the
[setup wizard](getting-started.md#the-setup-wizard-first-sign-in) is complete, visitors see a
"coming soon" page.

## Landing page

![Top of the landing page](images/public/home-hero.webp)

1. **Register** in the header and **Register now** in the hero open the sign-up form. They only
   appear while online registration is open (see [Settings → Registration](admin/settings.md#registration)
   and [Important dates](admin/settings.md#important-dates)).
2. **Register now**: the main call to action.
3. **Countdown** to the start of the symposium (can be hidden in
   [Home page content](admin/settings.md#home-page-content)).

The announcement bar at the very top (here "Paper submissions close in 9 days…") is set in
**Home page content → Announcement** and disappears after its end date.

The page is made of sections, which you can switch on or off and reorder in
**Settings → Home page content → Sections**: hero, events ticker, about, live stats,
departments, events, agenda, speakers, prizes, sponsors, gallery, FAQ, venue and contact. Sections
with no content are hidden automatically. Search engines get the title, description and sharing
image set under **Home page content → SEO**.

<details>
<summary>The whole landing page (long image)</summary>

![The complete landing page](images/public/home-full.webp)

</details>

### The poster

Below the hero, the landing page shows the symposium **poster** next to the hero photo.

![The poster on the landing page](images/public/home-poster.webp)

1. Clicking the poster (or **View poster**) opens it **full screen**, with **Download** and
   **Close** (or press Esc).

![The poster opened full screen](images/public/poster-viewer.webp)

The poster is generated automatically from your settings and published events: name, edition,
dates, venue, highlights such as the prize pool, the events list, fees, deadlines, coordinator
contacts and a QR code that opens the registration page. It is redrawn whenever settings or
events change (when the server has a browser installed; see [DEPLOY.md](../DEPLOY.md#poster-optional)).

- To see the poster as a web page, open `/poster`:

  ![The poster page](images/public/poster-page.webp)

- To use your own design instead, upload it under **Settings → Symposium → Poster**. An uploaded
  poster always replaces the generated one. Portrait 4:5 images fit best.
- **Settings → Symposium** also has **View poster** and **Regenerate poster** buttons
  ([details](admin/settings.md#symposium)).

### On a phone

The whole site adapts to small screens; the menu collapses behind **Menu**.

<img src="images/public/home-mobile.webp" alt="The landing page on a phone" width="320">

## Events

`/events` lists every published event with its category, date, team size and fee.

![The events page](images/public/events.webp)

Each event has its own page with the description, rules, venue and time, department and
coordinators. Signed-in participants register from the box on the right (see the
[participant guide](participant-guide.md#registering-for-events)).

![An event page](images/public/event-detail.webp)

In a multi-department symposium, each department also has a page (`/departments/cse`) with its
head, contact details and events:

![A department page](images/public/department.webp)

## Gallery, team and contact

- **Gallery** (`/gallery`): photos from [Website → Gallery](admin/website.md#gallery), grouped by
  category.
- **Team** (`/team`): the organising team from [Website → Team members](admin/website.md#team-members).
- **Contact** (`/contact`): your contact details and coordinators, plus a form. Messages arrive
  in [Website → Contact messages](admin/website.md#contact-messages) and (optionally) by e-mail. The form is
  protected against spam bots and limited to a few messages per visitor per hour.

![The gallery](images/public/gallery.webp)

![The team page](images/public/team.webp)

![The contact page](images/public/contact.webp)

## On-spot registration at the venue

Walk-in students can register on their own phone by scanning a QR code printed at the venue (see
[QR codes](admin/symposium.md#qr-codes)). The QR opens `/on-spot`, a short form with the same
details as the normal sign-up. They get a 6-digit code by e-mail, then their participant ID. If
they scanned an event's own QR code, they are also registered for that event. Fees are paid at
the registration desk.

This works even when online registration is closed, as long as **On-spot self-registration** is
on in [Settings → Registration](admin/settings.md#registration).

<img src="images/public/onspot.webp" alt="On-spot registration on a phone" width="320">

## Certificate verification

Every certificate has a verification code and a QR code. Anyone (for example an employer) can
open `/certificates/verify`, type the code, or scan the QR, to confirm it is genuine. The page
shows only the name, certificate type, event and issue date, and says clearly if a certificate
has been revoked.

![A verified certificate](images/public/certificate-verify.webp)

Next: [Participant guide](participant-guide.md)
