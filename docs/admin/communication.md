# Communication

[← User guide](../README.md)

All e-mails go out from the sender set in [Settings → E-mail](settings.md#e-mail), with your logo
and colours.

## Email templates

**Communication → Email templates** (permission "View email templates"; changing them needs "Edit email templates") lists every e-mail the
app sends: verification codes, registration confirmations, payment receipts, paper decisions,
winner e-mails, certificates, coordinator invitations, password resets, two-factor codes and so
on. Each one can be reworded.

![Email templates](../images/admin/email-templates.webp)

Each row shows the **area**, the **key** and the subject, with **Edit**, **Preview** and **Send
test to me** in its actions.

### Editing a template

![Editing a template](../images/admin/email-template-edit.webp)

1. **Content**: the subject and the body, in a rich-text editor. Use **variables** such as
   `{{ recipient.name }}`, `{{ symposium.full_name }}` or `{{ participant.code }}`; type them or
   pick them with the **{ }** button. Add a button with `{{ button:Label|action_url }}`.
2. **Settings**: **Send this email** turns an optional e-mail off (essential e-mails such as
   codes and password resets can't be turned off), and the list of **variables** this template
   can use, with what each one means.

Some variables insert ready-made blocks (for example the code box or the payment panel), which
keep the right layout in every mail program.

- **Preview** shows the e-mail with sample data:

![Preview with sample data](../images/admin/email-template-preview.webp)

- **Send test to me** sends the preview to your own address.
- **Reset to default** brings back the original wording.

**New custom template** creates your own template (no automatic sending), to reuse as a starting
point for announcements.

## Announcements

**Communication → Announcements** (permission "Send announcements") e-mails a message to a group
of participants, team leaders or staff. Each person gets their own personalised copy.

![Announcements](../images/admin/announcements.webp)

The list shows each announcement's status (draft or sent), recipients, delivered and failed
counts, who sent it and when.

### Writing an announcement

![A new announcement](../images/admin/announcement-create.webp)

1. **Start from a template** (optional): fills the subject and body from a custom e-mail
   template.
2. **Audience → Send to**:
   - All participants
   - Participants with a verified e-mail
   - Participants who have not paid the registration fee
   - Participants registered for selected **events**
   - Team leaders (optionally of selected events)
   - Participants checked in at the venue
   - Participants of selected **departments** (multi-department symposiums)
   - Staff with selected **roles**

   The box below shows how many people will receive it and a few of their names. Coordinators can
   only choose their own events.

Write the **subject** and **body** (variables such as `{{ recipient.name }}` and
`{{ participant.code }}` are filled in for each person), then **Create**. The announcement is
saved as a draft; choose **Send now** from its actions when you are ready.

### Delivery log

Open an announcement (**View**) to see who received it.

![Delivery log](../images/admin/announcement-log.webp)

The **Delivery** panel shows recipients, delivered and failed counts. The **Delivery log** lists
every recipient with their status (queued, sent or failed), a short error for failures, and
the time it was sent. Filter it by status.

1. **Retry failed** re-sends only the failed e-mails (for example after fixing the mail server)
   and updates the counts. Nobody receives the message twice.

Next: [Users & access](users-and-access.md)
