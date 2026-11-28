# Symposium

[← User guide](../README.md)

The **Symposium** group holds everything about the events themselves: check-in, departments,
events, registrations, papers, results, certificates and QR codes.

Coordinators and department admins see only the events they manage on every page here.

## Events

**Symposium → Events** (permission "View events"; creating and editing need their own
permissions).

![The events list](../images/admin/events.webp)

1. **New event** creates an event.
2. **Search** by name, venue or department.
3. **Filters**: category, registrations open, team event, accepts papers.
4. **Actions (⋮)** on each row:

![Row actions for an event](../images/admin/events-row-actions.webp)

- **Edit**
- **Declare results** (see [Results](#results))
- **Generate certificates** and **Download ZIP** (see [Certificates](#certificates))
- **Certificate templates**: pick a template for this event instead of the default

### Creating or editing an event

![Editing an event](../images/admin/event-edit.webp)

The form has three sections:

- **Event details**: name, category (technical / non-technical), department, organising
  department label, start and end, venue, description and rules (one rule per line).
- **Participation**: **Team event** with minimum and maximum team size, **capacity** (maximum
  teams or participants; empty means unlimited) and **Accepts paper submissions**.
- **Fees & visibility**: the fee (0 means free), whether it is charged per team or per member,
  display order, **Published** (shown on the website), **Registrations open**, and the
  **coordinators** assigned to the event.

![Fees, visibility and coordinators](../images/admin/event-edit-fees.webp)

Coordinators without "All events" access only see the events they are assigned to here.

An event with registrations can't be deleted; unpublish it or close its registrations instead.

## Departments

Only in a **multi-department** symposium (turned on in [Settings → Symposium](settings.md#symposium)).
Each department gets its own public page, and **Department Admins** assigned to it manage all of
its events.

![Departments](../images/admin/departments.webp)

Use **New department** to add one (name, short name, colour, logo, description, head of
department, contact e-mail and phone, active) and choose its **Department Admins**. Drag the rows
to change the order shown on the website.

## Registrations

**Symposium → Registrations** lists every team or individual entry.

![Registrations](../images/admin/registrations.webp)

1. **On-spot registration**: register a participant or a team at the desk.
2. **Export spreadsheet**: XLSX or CSV of the current filtered list (one row per team member).
3. **Filters**: event and status.

Select rows to **Mark all members present** or **Mark all members absent** in bulk. Each row
has **View** and **Cancel registration**.

### On-spot registration

![Registering a team at the desk](../images/admin/onspot-modal.webp)

Choose the event, type the leader's participant ID, and for a team event the team name and the
teammates' IDs. Participants who don't have an account yet can be added first from
[Participants → On-spot registration](people.md#adding-a-participant-at-the-desk).

### Registration details

Choosing **View** (or a search result) opens the registration.

![A registration](../images/admin/registration-detail.webp)

It shows the event, team, leader, status, fee and outstanding amount, the paper submission (with
**Open paper**, **Download file** and, for selected papers, **Selection letter**), payments, and the result if the team won. The header has
**Record fee** for fees collected at the desk and **Cancel registration**.

The **Members** table at the bottom lists each member with their participant ID and college, and lets staff with
"Update registrations" set each member's **attendance**.

![Team members and attendance](../images/admin/registration-members.webp)

## Check-in

**Symposium → Check-in** (permission "Check in participants") is the registration desk on event
day. It works on a laptop or a phone.

![Check-in](../images/admin/check-in.webp)

1. **Scan a pass**: choose **Start camera** and point it at the QR code on a participant's pass. Allow camera access
   when the browser asks. (Safari on iPhone can't scan in the browser; use the phone's camera app
   to open the pass QR, or type the ID.)
2. **Enter participant ID**: type an ID such as `TNV0091` and choose **Find**.

The participant's card then shows:

- Whether their e-mail is verified and their fee is paid.
- **Check in now** at the venue (checking someone in twice shows who checked them in and when).
- **Fee due** with **Collect fee**, which records an on-spot payment.
- Their events, with **Present** / **Absent** for each.
- **Register** them for another event on the spot.

**Recent check-ins** lists the latest arrivals and the running count.

## QR codes

**Symposium → QR codes** (permission "QR codes") gives you printable codes.

![QR codes](../images/admin/qr-codes.webp)

- **Venue registration**: one QR code for walk-in students to register on their own phone
  (see [On-spot registration](../public-site.md#on-spot-registration-at-the-venue)). Download it
  as **PNG**, **SVG** or an **A4 poster (PDF)** to print.
- **Per-event codes**: one per event, which also registers the student for that event.

The codes only work while **On-spot self-registration** is on in
[Settings → Registration](settings.md#registration).

## Paper submissions

**Symposium → Paper submissions** lists papers uploaded by team leaders.

![Paper submissions](../images/admin/paper-submissions.webp)

1. **Actions** on each paper: **View** (title, abstract, team), **Download** the file, and
   **Select** or **Reject** (with **E-mail the team** on or off). Tick several papers to
   **Select papers** or **Reject papers** at once. Selected teams receive a selection letter (PDF)
   with their e-mail. **Selection letter** (on selected papers) downloads it again; it is also on
   the [registration details page](#registration-details). The letter is signed by the signatories
   chosen in [Settings → Signatures](settings.md#signatures).
2. **Export abstracts**: a spreadsheet of titles and abstracts for the jury.

Coordinators need "Review papers" to change the status and "Download papers" to open files.

## Results

**Symposium → Results** (permission "Declare results") shows every event with its result status.

![Results](../images/admin/results.webp)

1. **Declare** or **Edit results** opens the podium form.
2. **Results & leaderboard report** opens the [report](reports.md#results--leaderboard).

![Declaring results](../images/admin/results-declare.webp)

Pick the **first**, **second** and **third** place from the event's registrations, and leave
**E-mail the winners** on to send each team the winner e-mail. The row then shows the podium and
whether winners were notified (**Notified**, **Partly** or **Not yet**).

The **Actions** menu also has **Re-send winner e-mails**, **Generate certificates** and
**Download ZIP**.

## Certificates

**Symposium → Certificates** (permission "View certificates"; issuing needs "Issue
certificates").

![Certificates](../images/admin/certificates.webp)

1. **Generate certificates** for an event in one go.
2. **Issue certificate**: a one-off merit or special certificate for chosen participants.
3. **Download ZIP**: every valid certificate of an event as PDFs (up to 500).
4. **Actions** per certificate: **Download**, **Verification page**, **E-mail again**,
   **Re-issue** and **Revoke**.

### Generating certificates

![Generate certificates](../images/admin/certificates-generate.webp)

Choose the event and which certificates to create:

- **Participation**: every member marked **present** (set attendance at check-in or on the
  registration).
- **Winners**: every member of each placed team.
- **Coordinators of the event**.

Tick **E-mail newly issued certificates** to send them straight away. Certificates that already
exist are skipped, so you can run it again after marking more people present.

- **Re-issue** refreshes the name, college and event details and applies the current template.
  The verification code stays the same.
- **Revoke** (with a reason) makes the verification page show the certificate as revoked; the
  participant can no longer download it.
- If results change, winner certificates of teams that lost their place are revoked
  automatically, and restored if they are placed again.

Participants download their certificates from their dashboard, and anyone can check them at
[`/certificates/verify`](../public-site.md#certificate-verification).

## Certificate templates

**Symposium → Certificate templates** (permission "Manage certificate templates").

![Certificate templates](../images/admin/certificate-templates.webp)

Each template is used for one type of certificate: participation, winner, merit, coordinator or
custom. Which template a certificate uses:

1. the template picked for the event (**Events → Actions → Certificate templates**), otherwise
2. the department's default (multi-department symposiums), otherwise
3. the default template for that type, otherwise
4. the built-in "Classic" design.

### Starting from the gallery

**Template gallery** offers ready-made designs. Pick a design and the certificate type, and
optionally **Use our brand colours** and **Make it the default for this type**. The copy becomes
your own template to change.

![The template gallery](../images/admin/certificate-gallery.webp)

Or choose **New template** to start from a blank one:

![A new template](../images/admin/certificate-template-new.webp)

### The designer

![The certificate designer](../images/admin/certificate-designer.webp)

1. **Live preview** with sample data. It updates as you change fields.
2. **Preview saved PDF** renders the real PDF of the saved template.

On the right (**Template**): name, type, orientation (A4 landscape or portrait), department,
**Default for this type**, **Active**, and the **background image**.

The background is your certificate design without the names, as a PNG, JPG or WebP image (up to
8 MB; A4 at 300 dpi is 3508 × 2480 px landscape). Design it in Canva or similar and export it as
an image; PDF backgrounds are not supported.

**Text fields** are placed on top of the background:

![Text fields](../images/admin/certificate-designer-fields.webp)

- **Text** can mix your own words with variables, for example
  `for participating in {{ event.name }}`. The list of variables, with sample values and copy
  buttons, is shown next to the fields. Common ones: `{{ participant.name }}`,
  `{{ participant.college }}`, `{{ event.name }}`, `{{ position }}`, `{{ symposium.full_name }}`,
  `{{ issued.date }}`, `{{ certificate.code }}`.
- **X / Y / width** in millimetres from the top-left corner, **size** in points, **font**,
  **colour**, **alignment**, bold, italic and CAPS.
- **Signatures**: **Add signature** places a signatory's signature image (from
  [Settings → Signatures](settings.md#signatures)) on the page, with X / Y / width, image height,
  the name and designation underneath (each can be switched off), text size, font, colour,
  alignment and **Line** (turn it off when your background already has signature lines). Up to
  four per template. Templates made from the gallery get signatures automatically when
  certificate signatories are chosen.
- **Verification QR code**: show or hide it, with its position and size.

![Signature slots in the designer](../images/admin/certificate-designer-signatures.webp)

Each certificate remembers which signatures it was issued with, so changing the template later
does not change certificates already issued (use **Re-issue** to update one).

A template that already has certificates can't be deleted; turn **Active** off instead. Use
**Duplicate** to make a variant.

Next: [People](people.md)
