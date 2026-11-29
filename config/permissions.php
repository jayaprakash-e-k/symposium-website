<?php

/*
|--------------------------------------------------------------------------
| Roles & permissions catalogue
|--------------------------------------------------------------------------
|
| Single source of truth for every permission the application checks, how
| they are grouped in the admin UI, and the default system roles.
|
| `php artisan permissions:sync` creates missing permissions and roles. It
| only grants a system role its default permissions when the role is first
| created (or when run with --reset), so changes made by admins in the
| Roles screen are preserved.
|
| Event scoping: users WITHOUT `events.manage_all` only see and act on the
| events they are assigned to (Coordinators → Events), even when they hold
| a permission such as `papers.review`.
|
*/

return [

    /*
     * The role that implicitly holds every permission (Gate::before). It can
     * not be edited or deleted, and at least one active user must keep it.
     */
    'super_admin_role' => 'super-admin',

    /*
     * The role given to people who self-register on the public site.
     */
    'participant_role' => 'participant',

    /*
     * Groups, in the order they appear in the role editor.
     */
    'groups' => [
        'dashboard' => ['label' => 'Dashboard', 'icon' => 'heroicon-o-home', 'description' => 'Access to the admin panel and its overview.'],
        'departments' => ['label' => 'Departments', 'icon' => 'heroicon-o-building-library', 'description' => 'Departments taking part in a multi-department symposium.'],
        'events' => ['label' => 'Events', 'icon' => 'heroicon-o-calendar-days', 'description' => 'Events, schedules, coordinators and results.'],
        'registrations' => ['label' => 'Registrations', 'icon' => 'heroicon-o-ticket', 'description' => 'Event registrations, teams and attendance.'],
        'participants' => ['label' => 'Participants', 'icon' => 'heroicon-o-academic-cap', 'description' => 'Participant accounts and profiles.'],
        'papers' => ['label' => 'Paper submissions', 'icon' => 'heroicon-o-document-text', 'description' => 'Uploaded papers and their review.'],
        'payments' => ['label' => 'Payments', 'icon' => 'heroicon-o-banknotes', 'description' => 'Fees, on-spot collection and receipts.'],
        'feedback' => ['label' => 'Feedback', 'icon' => 'heroicon-o-star', 'description' => 'Event ratings from participants.'],
        'website' => ['label' => 'Website', 'icon' => 'heroicon-o-globe-alt', 'description' => 'Gallery, speakers, sponsors and contact messages.'],
        'reports' => ['label' => 'Reports', 'icon' => 'heroicon-o-chart-bar-square', 'description' => 'Analytics and exportable reports.'],
        'communication' => ['label' => 'Communication', 'icon' => 'heroicon-o-envelope', 'description' => 'Email templates and announcements.'],
        'certificates' => ['label' => 'Certificates', 'icon' => 'heroicon-o-trophy', 'description' => 'Certificate templates, issuing and verification.'],
        'checkin' => ['label' => 'QR & check-in', 'icon' => 'heroicon-o-qr-code', 'description' => 'QR codes, on-spot self-registration and venue check-in.'],
        'coordinators' => ['label' => 'Coordinators', 'icon' => 'heroicon-o-user-group', 'description' => 'Coordinator accounts and event assignments.'],
        'access' => ['label' => 'Users & access', 'icon' => 'heroicon-o-shield-check', 'description' => 'Staff accounts, roles and permissions.'],
        'settings' => ['label' => 'Settings', 'icon' => 'heroicon-o-cog-6-tooth', 'description' => 'Site-wide configuration.'],
    ],

    /*
     * Every permission: name => [group, label, description].
     */
    'permissions' => [
        // Dashboard
        'panel.access' => ['group' => 'dashboard', 'label' => 'Access admin panel', 'description' => 'Sign in to the admin panel. Required for every other staff permission.'],
        'dashboard.view' => ['group' => 'dashboard', 'label' => 'View dashboard', 'description' => 'See the dashboard statistics and charts for their events.'],
        'dashboard.view_revenue' => ['group' => 'dashboard', 'label' => 'View revenue', 'description' => 'See fee collection totals on the dashboard.'],

        // Departments
        'departments.view' => ['group' => 'departments', 'label' => 'View departments', 'description' => 'See departments and their events.'],
        'departments.manage' => ['group' => 'departments', 'label' => 'Manage departments', 'description' => 'Create, edit and delete departments and assign department admins.'],

        // Events
        'events.view' => ['group' => 'events', 'label' => 'View events', 'description' => 'List and open events.'],
        'events.create' => ['group' => 'events', 'label' => 'Create events', 'description' => 'Add new events.'],
        'events.update' => ['group' => 'events', 'label' => 'Edit events', 'description' => 'Change event details, schedule, venue and team rules.'],
        'events.update_fees' => ['group' => 'events', 'label' => 'Edit event fees', 'description' => 'Change event fees and fee mode.'],
        'events.publish' => ['group' => 'events', 'label' => 'Publish & open events', 'description' => 'Publish/unpublish events and open or close registrations.'],
        'events.delete' => ['group' => 'events', 'label' => 'Delete events', 'description' => 'Delete events that have no registrations.'],
        'events.assign_coordinators' => ['group' => 'events', 'label' => 'Assign coordinators', 'description' => 'Choose which coordinators manage an event.'],
        'events.declare_results' => ['group' => 'events', 'label' => 'Declare results', 'description' => 'Record winners and send winner emails.'],
        'events.manage_all' => ['group' => 'events', 'label' => 'All events (no scoping)', 'description' => 'Act on every event. Without this, users only see the events they are assigned to.'],

        // Registrations
        'registrations.view' => ['group' => 'registrations', 'label' => 'View registrations', 'description' => 'See registrations and team members.'],
        'registrations.create' => ['group' => 'registrations', 'label' => 'On-spot registration', 'description' => 'Register participants for events at the desk.'],
        'registrations.update' => ['group' => 'registrations', 'label' => 'Mark attendance', 'description' => 'Mark members present or absent.'],
        'registrations.delete' => ['group' => 'registrations', 'label' => 'Cancel registrations', 'description' => 'Cancel registrations on behalf of participants.'],
        'registrations.export' => ['group' => 'registrations', 'label' => 'Export registrations', 'description' => 'Download registration lists (CSV).'],

        // Participants
        'participants.view' => ['group' => 'participants', 'label' => 'View participants', 'description' => 'See participant profiles (scoped to their events).'],
        'participants.create' => ['group' => 'participants', 'label' => 'Add participants', 'description' => 'Create participant accounts at the desk.'],
        'participants.update' => ['group' => 'participants', 'label' => 'Edit participants', 'description' => 'Edit participant profiles and contact details.'],
        'participants.delete' => ['group' => 'participants', 'label' => 'Delete participants', 'description' => 'Permanently delete participant accounts.'],
        'participants.import' => ['group' => 'participants', 'label' => 'Import participants', 'description' => 'Bulk import participants from CSV.'],
        'participants.export' => ['group' => 'participants', 'label' => 'Export participants', 'description' => 'Download participant lists (CSV/PDF).'],

        // Papers
        'papers.view' => ['group' => 'papers', 'label' => 'View submissions', 'description' => 'See paper titles and abstracts.'],
        'papers.download' => ['group' => 'papers', 'label' => 'Download files', 'description' => 'Download uploaded paper files.'],
        'papers.review' => ['group' => 'papers', 'label' => 'Review papers', 'description' => 'Select or reject papers and notify teams.'],
        'papers.export' => ['group' => 'papers', 'label' => 'Export abstracts', 'description' => 'Download abstracts (CSV).'],

        // Payments
        'payments.view' => ['group' => 'payments', 'label' => 'View payments', 'description' => 'See all payments and receipts.'],
        'payments.record' => ['group' => 'payments', 'label' => 'Record payments', 'description' => 'Record on-spot payments and waive fees.'],
        'payments.export' => ['group' => 'payments', 'label' => 'Export payments', 'description' => 'Download payment reports (CSV).'],

        // Feedback
        'feedback.view' => ['group' => 'feedback', 'label' => 'View feedback', 'description' => 'See ratings and comments.'],
        'feedback.delete' => ['group' => 'feedback', 'label' => 'Delete feedback', 'description' => 'Remove abusive feedback.'],

        // Website
        'gallery.manage' => ['group' => 'website', 'label' => 'Manage gallery', 'description' => 'Upload, reorder and delete gallery photos.'],
        'messages.view' => ['group' => 'website', 'label' => 'Read messages', 'description' => 'Read contact-form messages.'],
        'messages.manage' => ['group' => 'website', 'label' => 'Manage messages', 'description' => 'Mark messages read and delete them.'],
        'speakers.manage' => ['group' => 'website', 'label' => 'Manage speakers', 'description' => 'Add and edit chief guests and speakers shown on the website.'],
        'team.manage' => ['group' => 'website', 'label' => 'Manage team page', 'description' => 'Add, import and order the people shown on the public Team page.'],
        'sponsors.manage' => ['group' => 'website', 'label' => 'Manage sponsors', 'description' => 'Add and edit sponsors and partners shown on the website.'],

        // Reports
        'reports.view' => ['group' => 'reports', 'label' => 'View reports', 'description' => 'Registration, participant, attendance, paper, feedback and results reports (scoped to their events).'],
        'reports.financial' => ['group' => 'reports', 'label' => 'Financial reports', 'description' => 'Collections, outstanding dues and revenue by event.'],
        'reports.export' => ['group' => 'reports', 'label' => 'Export reports', 'description' => 'Download reports as CSV or PDF.'],

        // Communication
        'email_templates.view' => ['group' => 'communication', 'label' => 'View email templates', 'description' => 'See the emails the system sends.'],
        'email_templates.manage' => ['group' => 'communication', 'label' => 'Edit email templates', 'description' => 'Change subjects and bodies of system emails and create custom templates.'],
        'broadcasts.send' => ['group' => 'communication', 'label' => 'Send announcements', 'description' => 'Email announcements to participants, event teams or other audiences.'],

        // QR & check-in
        'qr.manage' => ['group' => 'checkin', 'label' => 'QR codes', 'description' => 'Download the venue and per-event QR codes for on-spot registration.'],
        'checkin.scan' => ['group' => 'checkin', 'label' => 'Check in participants', 'description' => 'Scan participant passes to check them in and mark event attendance.'],

        // Certificates
        'certificates.view' => ['group' => 'certificates', 'label' => 'View certificates', 'description' => 'See issued certificates and download them (for events in scope).'],
        'certificates.templates' => ['group' => 'certificates', 'label' => 'Manage certificate templates', 'description' => 'Create and design certificate templates (background, fields, variables).'],
        'certificates.issue' => ['group' => 'certificates', 'label' => 'Issue certificates', 'description' => 'Generate, re-issue, revoke and e-mail certificates (for events in scope).'],

        // Coordinators
        'coordinators.view' => ['group' => 'coordinators', 'label' => 'View coordinators', 'description' => 'See coordinator accounts and their events.'],
        'coordinators.create' => ['group' => 'coordinators', 'label' => 'Invite coordinators', 'description' => 'Create coordinator accounts and send invitations.'],
        'coordinators.update' => ['group' => 'coordinators', 'label' => 'Edit coordinators', 'description' => 'Change coordinator details, role and events.'],
        'coordinators.delete' => ['group' => 'coordinators', 'label' => 'Remove coordinators', 'description' => 'Delete coordinator accounts.'],

        // Users & access
        'users.view' => ['group' => 'access', 'label' => 'View staff users', 'description' => 'See staff accounts and their roles.'],
        'users.manage' => ['group' => 'access', 'label' => 'Manage staff users', 'description' => 'Create, edit, deactivate staff and assign roles.'],
        'roles.view' => ['group' => 'access', 'label' => 'View roles', 'description' => 'See roles and their permissions.'],
        'roles.manage' => ['group' => 'access', 'label' => 'Manage roles', 'description' => 'Create, edit and delete custom roles.'],
        'users.reset_two_factor' => ['group' => 'access', 'label' => 'Reset two-factor', 'description' => 'Remove a staff member\'s two-factor methods when they lose access to them.'],
        'audit.view' => ['group' => 'access', 'label' => 'View audit log', 'description' => 'See who changed what, sign-ins and security events.'],

        // Settings
        'settings.branding' => ['group' => 'settings', 'label' => 'Branding', 'description' => 'College details, logos and colours.'],
        'settings.symposium' => ['group' => 'settings', 'label' => 'Symposium', 'description' => 'Name, edition, venue and description.'],
        'settings.schedule' => ['group' => 'settings', 'label' => 'Important dates', 'description' => 'Registration window, deadlines and milestones.'],
        'settings.contacts' => ['group' => 'settings', 'label' => 'Contacts', 'description' => 'Coordinator contacts and social links.'],
        'settings.registration' => ['group' => 'settings', 'label' => 'Registration', 'description' => 'Registration rules, fees and guidelines.'],
        'settings.security' => ['group' => 'settings', 'label' => 'Security', 'description' => 'Two-factor requirements, audit log retention.'],
        'settings.signatures' => ['group' => 'settings', 'label' => 'Signatures', 'description' => 'Signatories and their signature images for certificates, letters and receipts.'],
        'settings.regional' => ['group' => 'settings', 'label' => 'Regional', 'description' => 'Currency, number format and phone number format.'],
        'settings.payments' => ['group' => 'settings', 'label' => 'Payments', 'description' => 'Online payments and Razorpay keys.'],
        'settings.mail' => ['group' => 'settings', 'label' => 'Mail', 'description' => 'Sender name, address and signature.'],
        'settings.content' => ['group' => 'settings', 'label' => 'Website content', 'description' => 'Homepage text and section visibility.'],
        'system.maintenance' => ['group' => 'settings', 'label' => 'System & updates', 'description' => 'Check for new releases and run maintenance commands (cache, migrations, storage link).'],
        'backups.view' => ['group' => 'settings', 'label' => 'View backups', 'description' => 'See the backup list and status, and download backups.'],
        'backups.manage' => ['group' => 'settings', 'label' => 'Manage backups', 'description' => 'Run, delete and configure backups (destinations, schedule, retention).'],
        'system.health' => ['group' => 'settings', 'label' => 'View system health', 'description' => 'See the health checks (database, storage, queue, scheduler, disk space).'],
        'settings.setup' => ['group' => 'settings', 'label' => 'Run setup wizard', 'description' => 'Complete (or re-run) the first-time setup wizard.'],
    ],

    /*
     * Default system roles. 'permissions' => '*' means every permission.
     * System roles cannot be deleted; only the super admin role is locked.
     */
    'roles' => [
        'super-admin' => [
            'label' => 'Super Admin',
            'description' => 'Full access to everything, including roles and settings. Cannot be edited.',
            'color' => 'danger',
            'permissions' => '*',
        ],
        'admin' => [
            'label' => 'Administrator',
            'description' => 'Runs the symposium: events, people, payments, website and settings. Cannot manage roles.',
            'color' => 'warning',
            'permissions' => [
                'panel.access', 'dashboard.view', 'dashboard.view_revenue',
                'events.*',
                'registrations.*', 'participants.*', 'papers.*', 'payments.*', 'feedback.*',
                'departments.*',
                'gallery.manage', 'messages.view', 'messages.manage', 'speakers.manage', 'sponsors.manage', 'team.manage',
                'email_templates.*', 'broadcasts.send', 'qr.manage', 'checkin.scan',
                'reports.*',
                'coordinators.*',
                'users.view', 'roles.view', 'audit.view',
                'certificates.*',
                'backups.*', 'system.health',
                'settings.*',
            ],
        ],
        'overall-coordinator' => [
            'label' => 'Overall Coordinator',
            'description' => 'Coordinates the whole symposium on event day across all events.',
            'color' => 'info',
            'permissions' => [
                'panel.access', 'dashboard.view', 'dashboard.view_revenue',
                'events.view', 'events.update', 'events.publish', 'events.declare_results', 'events.manage_all',
                'registrations.*', 'participants.view', 'participants.create', 'participants.update', 'participants.export',
                'papers.*', 'payments.view', 'payments.record', 'feedback.view',
                'coordinators.view', 'messages.view', 'departments.view',
                'broadcasts.send', 'qr.manage', 'checkin.scan',
                'certificates.view', 'certificates.issue',
                'reports.*',
            ],
        ],
        'coordinator' => [
            'label' => 'Event Coordinator',
            'description' => 'Manages only the events they are assigned to.',
            'color' => 'primary',
            'permissions' => [
                'panel.access', 'dashboard.view',
                'events.view', 'events.update', 'events.declare_results',
                'registrations.view', 'registrations.create', 'registrations.update', 'registrations.export',
                'participants.view', 'participants.create',
                'papers.view', 'papers.download', 'papers.review', 'papers.export',
                'payments.record', 'feedback.view', 'checkin.scan',
                'certificates.view', 'certificates.issue',
                'reports.view', 'reports.export',
            ],
        ],
        'department-admin' => [
            'label' => 'Department Admin',
            'description' => 'Runs everything for the departments they are assigned to (multi-department mode).',
            'color' => 'success',
            'permissions' => [
                'panel.access', 'dashboard.view', 'dashboard.view_revenue',
                'departments.view',
                'events.view', 'events.create', 'events.update', 'events.update_fees', 'events.publish', 'events.delete', 'events.assign_coordinators', 'events.declare_results',
                'registrations.*', 'participants.view', 'participants.create', 'participants.update', 'participants.export',
                'papers.*', 'payments.view', 'payments.record', 'feedback.view',
                'coordinators.view', 'coordinators.create', 'coordinators.update',
                'broadcasts.send', 'qr.manage', 'checkin.scan',
                'certificates.view', 'certificates.issue',
                'reports.*',
            ],
        ],
        'participant' => [
            'label' => 'Participant',
            'description' => 'Students who register on the public site. No admin panel access.',
            'color' => 'gray',
            'permissions' => [],
        ],
    ],
];
