# Users & access

[← User guide](../README.md)

## Staff

**Users & access → Staff** lists everyone who can sign in to the admin panel (permission "View staff
staff"). Participants are managed under [People → Participants](people.md#participants), and
coordinators are usually added with [Invite coordinator](people.md#coordinators).

![Staff](../images/admin/staff.webp)

The table shows each person's roles, whether the account is active, their two-factor methods
(**2FA**) and their last sign-in.

**Super Admin only** (permission "Manage staff users"): **Add staff member**, edit, deactivate or
delete accounts.

![Adding a staff member](../images/admin/staff-create.webp)

- **Account**: name, e-mail (used to sign in at `/login`), phone, **Account active** (inactive
  accounts can't sign in), and **Send password reset link**.
- **Roles**: what the person can do. A person can have more than one role.
- **Departments**: in a multi-department symposium, staff assigned to a department manage every
  event of that department. Usually paired with the **Department Admin** role.

### Resetting two-factor

If a staff member loses their phone **and** their recovery codes, someone with the permission
"Reset two-factor" opens them in **Staff** and chooses **Reset two-factor**. Their authenticator
app, recovery codes and e-mail codes are removed, they are signed out everywhere and e-mailed a
security notice, and they must set two-factor up again on their next sign-in. Only do this after
confirming who is asking. You can't reset your own.

![Resetting someone's two-factor](../images/admin/staff-reset-2fa.webp)

## Roles

**Users & access → Roles** (permission "View roles") shows each role, its description, how many
people have it and how many permissions it holds.

![Roles](../images/admin/roles.webp)

Opening a role shows its permissions, grouped as in the admin panel (Dashboard, Events,
Registrations, Payments, Reports, Settings and so on), each with a short explanation:

![The Event Coordinator role](../images/admin/role-view.webp)

**Super Admin only** (permission "Manage roles"):

- **New role** creates a custom role (for example a "Help desk" role that can only check people
  in and record fees).
- Editing a role ticks or unticks permissions. The built-in **system** roles keep their name, but
  their permissions can be changed. **Super Admin** always has every permission and can't be
  edited.
- Custom roles can be deleted when nobody has them.

![Editing a role's permissions](../images/admin/role-edit.webp)

![Creating a custom role](../images/admin/role-create.webp)

Remember that coordinators and department admins only ever see their own events, whatever the
permission.

## Audit log

**Users & access → Audit log** (permission "View audit log") records who changed what. It is
read-only.

![The audit log](../images/admin/audit-log.webp)

It records:

- changes to events, registrations, results, participants, payments, papers, departments,
  coordinators, e-mail templates, announcements, staff accounts and roles (old and new values),
- every settings change,
- sign-ins, failed sign-ins (the e-mail typed, never the password), sign-outs, lockouts and
  password resets,
- two-factor changes, recovery code use and two-factor resets,
- the IP address and browser for each entry.

Passwords, secrets, tokens and payment keys are never stored; they show as `[redacted]`.

1. **Filters**: area (records, settings, sign-in, security, access), action, record type, who
   and dates.
2. **Details** opens the entry with a before / after table and a link to the record when you can
   open it.

![Audit entry details](../images/admin/audit-details.webp)

Entries older than the retention period in [Settings → Security](settings.md#security) (365 days
by default) are deleted automatically every night.

Next: [Settings](settings.md)
