# Getting started

[← User guide](README.md)

## Signing in

Everyone uses the same sign-in page at `/login`, whether they are a participant, a coordinator
or an administrator. After signing in, staff are taken to the admin panel (`/admin`) and
participants to their dashboard.

![The sign-in page](images/participant/login.webp)

- **Forgot password?** sends a reset link to the e-mail address.
- **Keep me signed in on this device** keeps the session after the browser is closed. Use it
  only on your own device.
- Staff accounts are created by an administrator (see [Coordinators](admin/people.md#coordinators)
  and [Staff](admin/users-and-access.md#staff)). Staff never use **Create a participant account**.

## The setup wizard (first sign-in)

A fresh installation has only one account: the administrator created by the person who installed
it. The public website shows a "coming soon" page until setup is complete.

The first time the administrator signs in, the admin panel opens **Set up your symposium**, a
wizard with seven steps:

1. **College**: college name, short name, tagline, website, address and the three theme colours
   (primary, secondary, accent).
2. **Symposium**: name (e.g. TECHNOVA), edition (e.g. 2K26), tagline, organising departments,
   description, start and end, venue, Google Maps embed link, participant ID prefix, and whether
   **several departments take part**.
3. **Departments**: only when several departments take part. Add each department's name, short
   name and head.
4. **Dates**: registration opens and closes, paper submission deadline, feedback opens, results
   announced.
5. **Registration**: online registration on or off, the registration mode, the symposium
   registration fee, whether the fee must be paid before registering for events, on-spot
   self-registration by QR code, and (optionally) Razorpay keys for online payments.
6. **Contacts**: contact e-mail and phone, and social links.
7. **Review**: check everything and finish.

Everything in the wizard can be changed later under [Settings](admin/settings.md). Staff who see
the admin panel before setup is finished get a "setup pending" page.

![The setup wizard](images/admin/setup-wizard.webp)

To run the wizard again later, open **Settings → Branding & theme** and choose
**Re-run setup wizard** (permission "Run setup wizard"). It opens with your current settings
filled in.

## Two-factor authentication

Two-factor authentication (2FA) protects staff accounts with a second step after the password.
Participants never use it.

Open your profile from the avatar in the top-right corner → **Profile** (`/admin/profile`).

![Two-factor options on the profile page](images/admin/profile.webp)

1. **Authenticator app**: choose **Set up**, scan the QR code with an app such as Google
   Authenticator, Microsoft Authenticator or 1Password, and enter the 6-digit code with your
   current password. You are then shown **recovery codes**. Save them somewhere safe; each one
   works once if you lose your phone.
2. **Email verification codes**: choose **Set up** to receive a 6-digit code by e-mail each time
   you sign in.

You can turn on either method, or both. With both, the sign-in screen asks for the app code first
and offers **E-mail me a code instead**. **Use a recovery code** is always available. Turning a method off asks for your password and a code.

Once a method is on, the profile shows it as enabled:

![Two-factor turned on](images/admin/profile-2fa-enabled.webp)

At sign-in, after your password, you are asked for the code:

![The two-factor sign-in step](images/auth/two-factor-challenge.webp)

**Required 2FA.** Roles chosen under **Settings → Security** (by default Super Admin and
Administrator) must set up two-factor on their next visit to the admin panel; until they do,
every admin page redirects to the set-up screen:

![Two-factor set-up required](images/auth/two-factor-required.webp)

If someone loses both their phone and their
recovery codes, a user with the "Reset two-factor" permission can reset it from
**Users & access → Staff** (see [Resetting two-factor](admin/users-and-access.md#resetting-two-factor)).

## Finding your way around the admin panel

![The admin dashboard](images/admin/dashboard.webp)

1. **Sidebar**: the pages your role can open, grouped as Symposium, People, Finance, Reports,
   Website, Communication, Users & access and Settings. Only the group you are working in stays
   open; click a group name to open another.
2. **Search** (or press the keyboard shortcut shown in the box): finds participants (name, ID,
   e-mail, phone, college), events (name, venue, department) and registrations (team name, leader
   ID or name, event). Results open the record directly.
3. **Quick actions**: the dashboard has shortcuts for **On-spot registration**, **Registrations**
   and **New event**.
4. **Your account**: profile, two-factor authentication, light/dark mode and sign out.

The dashboard shows totals (participants, colleges, registrations, fees collected when your role
can see revenue), participants per event, upcoming events and the latest registrations.
Coordinators see the same dashboard limited to their own events:

![A coordinator's dashboard](images/admin/coordinator-dashboard.webp)

A department admin (multi-department symposiums) sees the events of their departments:

![A department admin's dashboard](images/admin/dept-admin-dashboard.webp)

Global search, for example a participant ID:

![Searching for a participant ID](images/admin/global-search.webp)

### Tables

Most pages are tables with the same controls: a search box, a **filter** button (funnel icon), a
**column** button to show or hide columns, sortable column headings, and an **Actions** menu (⋮)
at the end of each row. Tick rows on the left to use bulk actions.

Next: [The public website](public-site.md) · [Symposium pages](admin/symposium.md)
