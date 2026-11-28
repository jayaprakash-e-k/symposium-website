# People

[← User guide](../README.md)

## Participants

**People → Participants** lists everyone registered for the symposium (permission "View
participants").

![Participants](../images/admin/participants.webp)

1. **On-spot registration**: create a participant account at the desk.
2. **Import**: add many participants from a spreadsheet.
3. **Export**: the current filtered list as a spreadsheet (XLSX or CSV) or a printable PDF.

Search by ID, name, e-mail, phone or college, and filter by fee paid, verified e-mail, how they
signed up (online, on-spot, import) and event.
Each row has **View** and **Edit**, and **Record fee** while the registration fee is unpaid.

### Viewing a participant

![A participant](../images/admin/participant-view.webp)

The page shows their details, the events they registered for (team, status and attendance), and
their payments. **Edit** changes their details. Fees collected at the desk are recorded with
**Record fee** (see [Finance](finance.md#recording-a-fee-paid-at-the-desk)).

### Adding a participant at the desk

**On-spot registration** creates an account with the participant's name, e-mail, phone and
academic details, and gives them a participant ID straight away. Tick **E-mail a set-password
link** so they can sign in later from their own phone. Then register them for events
from [Registrations](symposium.md#on-spot-registration) or [Check-in](symposium.md#check-in).

### Importing participants

![The import menu](../images/admin/participants-import.webp)

1. **Download import template**: an XLSX file with the expected columns (name, email, phone,
   college, department, degree, year_of_study, college_roll_no) and one example row.
2. Fill it in (or save your own sheet in the same layout as XLSX or CSV, up to 5 MB and 2,000
   rows).
3. **Import participants** and upload it. Choose **Send set-password e-mails** to e-mail each new
   participant a link to choose their password.

The result lists how many were created, how many were skipped (e-mail already registered) and
any rows with errors, with their row numbers. Degree and year must match the options in
[Settings → Registration](settings.md#registration) (capitals don't matter), and phone numbers
must match the format in [Settings → Regional](settings.md#regional).

### Exporting

**Export → Export spreadsheet** asks for **XLSX** (default) or **CSV** and downloads the list as
it is currently searched and filtered. **Export PDF** gives a printable list. Coordinators only
export participants of their own events.

Spreadsheets are safe to open in Excel: cells that look like formulas are stored as plain text.

## Coordinators

**People → Coordinators** lists faculty and student coordinators (permission "View
coordinators").

![Coordinators](../images/admin/coordinators.webp)

1. **Invite coordinator** creates their account and e-mails them a link to set their own
   password. Nobody else ever sees their password.

![Inviting a coordinator](../images/admin/coordinator-invite.webp)

- **Account**: name, e-mail and phone. The e-mail can't be changed later here.
- **Coordinator**: staff ID or roll number, department, position (faculty or student) and
  **Role**:
  - **Event Coordinator** sees only the **events** selected below.
  - **Overall Coordinator** sees every event.
- **Account active**: inactive coordinators can't sign in.

Use **Resend invite** if the e-mail was missed or the link expired. The coordinators of each
event can also be set from the event itself ([Events](symposium.md#creating-or-editing-an-event)).

Coordinators can be listed on the public team page with
[Team members → Import coordinators](website.md#team-members).

Next: [Finance](finance.md)

## Feedback

**People → Feedback** (permission "View feedback") shows participants' ratings and comments,
grouped by event with the number of responses and the average.

![Feedback](../images/admin/feedback.webp)

Feedback is read-only. For charts and the rating distribution, use the
[Feedback report](reports.md#feedback).
