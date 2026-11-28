# Finance

[← User guide](../README.md)

There are two kinds of fee:

- the **symposium registration fee**, paid once per participant (set in
  [Settings → Registration](settings.md#registration)), and
- **event fees**, set on each event, charged per team or per member.

Participants can pay online through Razorpay when it is turned on in
[Settings → Payments](settings.md#payments), or at the registration desk, where staff record the
payment. Either way, the participant is e-mailed a receipt.

## Payments

**Finance → Payments** (permission "View payments") lists every payment.

![Payments](../images/admin/payments.webp)

1. **Filters**: status (Paid is selected by default), method (online, on-spot, waived), purpose
   (registration fee or event fee) and a date range.
2. **Export spreadsheet**: the filtered list as XLSX or CSV, with real amounts and dates.

The **Summary** row at the bottom totals the amounts on the page and in the whole filtered list.
Online payments show Razorpay's payment ID; desk payments show who recorded them and the receipt
number.

Payments can't be edited or deleted, so the list is always a true record. Online payments are
confirmed only after Razorpay's signature is checked, and again by Razorpay's webhook if the
participant closes the window early.

## Recording a fee paid at the desk

You need the permission "Record payments".

- **Registration fee**: on **People → Participants**, open the row's actions (or the participant)
  and choose **Record fee**. Or use **Collect fee** on the [Check-in](symposium.md#check-in) page.
- **Event fee**: on the registration (**Symposium → Registrations → View**) choose **Record fee**.

In the form, choose the **method** (on-spot or waived), check the **amount** (it is filled in with
what is due), and enter the **receipt / reference number** from your receipt book. Waived fees
are recorded with an amount of zero so they still show who waived them.

## Receipts

Every payment marked as paid sends the participant an e-mail receipt with a receipt number (for example
`RCPT-000123`), the amount, the method and what it was for. The wording is editable under
[Communication → Email templates](communication.md#email-templates) ("Payment receipt").

The e-mail has a **receipt PDF** attached, signed by the receipt signatory chosen in
[Settings → Signatures](settings.md#signatures). Staff with "View payments" can download it again
from **Finance → Payments → Receipt** on any paid payment, and participants from their
**Payments** page.

Online checkouts that were opened but never paid are hidden from the participant's payment
history after 30 minutes and marked **Not completed** after a day (the scheduler runs this every
hour). They stay in **Finance → Payments**; filter by status to see them. If Razorpay later
confirms such a payment, it is marked paid as usual.

## Money in reports

The [Financial report](reports.md#financial) shows collections per day, revenue per event, by
method and purpose, outstanding registration fees and pending event payments. Only roles with
"View revenue" see fee totals on the dashboard.

Next: [Reports](reports.md)
