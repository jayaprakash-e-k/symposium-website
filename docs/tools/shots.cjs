/*
 * Screenshot definitions for docs/tools/capture-screenshots.cjs.
 *
 * name      output path under docs/images (without extension)
 * as        guest | admin | coordinator | deptAdmin | participant | paperAuthor
 * url       path to open
 * viewport  desktop (1440×900, default) | mobile (390×844)
 * steps     [{ click | hover | fill: [target, value] | press | scroll | scrollTo | eval | waitFor, wait }]
 * clip      { selector, pad } or { x, y, width, height }
 * fullPage  true for the whole page
 * mask      CSS selectors to blur (keys, secrets)
 * annotate  [{ target, label?, side? }]  numbered highlight boxes, explained in the guide
 *
 * Targets are CSS / Playwright selectors, or { role, name } / { text } / { label }.
 * IDs (registration 7, template 1, announcement 1 …) refer to the demo data from DemoSeeder.
 */
const header = (label) => `.fi-header :text("${label}")`;
const firstRowActions = '.fi-ta-row >> nth=0 >> .fi-ta-actions';
const filters = '.fi-ta-filters-trigger-action-ctn, .fi-ta-filters-dropdown, [x-ref="filtersTrigger"]';
const search = '.fi-ta-search-field';

module.exports = [
    /* ---------------- Public site ---------------- */
    { name: 'public/home-hero', url: '/', annotate: [
        { target: '[data-site-header] :text("Register")', side: 'right' },
        { target: ':text("Register now")' },
        { target: '[data-countdown]' },
    ] },
    { name: 'public/home-poster', url: '/', steps: [{ scroll: '[data-lightbox="poster-viewer"]' }, { eval: 'window.scrollBy(0, -120)' }], annotate: [
        { target: '[data-lightbox="poster-viewer"] span', side: 'right' },
    ] },
    { name: 'public/poster-viewer', url: '/', steps: [{ scroll: '[data-lightbox="poster-viewer"]' }, { click: '[data-lightbox="poster-viewer"]', wait: 1000 }] },
    { name: 'public/home-full', url: '/', fullPage: true },
    { name: 'public/home-mobile', url: '/', viewport: 'mobile' },
    { name: 'public/events', url: '/events' },
    { name: 'public/event-detail', url: '/events/project-expo' },
    { name: 'public/department', url: '/departments/cse' },
    { name: 'public/gallery', url: '/gallery' },
    { name: 'public/team', url: '/team' },
    { name: 'public/contact', url: '/contact' },
    { name: 'public/onspot', url: '/on-spot', viewport: 'mobile' },
    { name: 'public/certificate-verify', url: '/certificates/verify/QWGV-S4B8-VLGG-HK9S' },
    { name: 'public/poster-page', url: '/poster', clip: { x: 0, y: 0, width: 1080, height: 900 } },

    /* ---------------- Sign-in & participants ---------------- */
    { name: 'participant/login', url: '/login' },
    { name: 'participant/register', url: '/register', fullPage: true },
    { name: 'participant/forgot-password', url: '/forgot-password' },
    { name: 'participant/dashboard', as: 'participant', url: '/dashboard', annotate: [{ target: ':text("Download participant pass (PDF)")', side: 'right' }] },
    { name: 'participant/dashboard-mobile', as: 'participant', url: '/dashboard', viewport: 'mobile' },
    { name: 'participant/my-events', as: 'participant', url: '/my-events' },
    { name: 'participant/registration-team', as: 'participant', url: '/registrations/9' },
    { name: 'participant/event-register', as: 'participant', url: '/events/connexions', steps: [{ scroll: 'form :text("Register for this event")' }, { eval: 'window.scrollBy(0, 200)' }], annotate: [{ target: 'form input[name=team_name]' }, { target: 'form input[name="members[0]"]' }, { target: 'form :text("Register for this event")' }] },
    { name: 'participant/paper', as: 'paperAuthor', url: '/registrations/1/paper' },
    { name: 'participant/payments', as: 'participant', url: '/payments' },
    { name: 'participant/feedback', as: 'participant', url: '/feedback' },
    { name: 'participant/certificates', as: 'participant', url: '/certificates' },
    { name: 'participant/profile', as: 'participant', url: '/profile' },

    /* ---------------- Admin: getting started ---------------- */
    { name: 'admin/dashboard', as: 'admin', url: '/admin', annotate: [
        { target: '.fi-sidebar-nav', label: 'Sidebar' },
        { target: '.fi-global-search-field', side: 'right' },
        { target: header('On-spot registration') },
        { target: '.fi-user-menu, .fi-topbar .fi-avatar', side: 'right' },
    ] },
    { name: 'admin/setup-wizard', as: 'admin', url: '/admin/setup' },
    { name: 'admin/global-search', as: 'admin', url: '/admin', steps: [{ fill: ['.fi-global-search-field input', 'TNV0091'], wait: 1500 }] },
    { name: 'admin/profile', as: 'admin', url: '/admin/profile', annotate: [{ target: ':text("Authenticator app")', side: 'right' }, { target: ':text("Email verification codes")', side: 'right' }] },

    /* ---------------- Admin: Symposium ---------------- */
    { name: 'admin/events', as: 'admin', url: '/admin/events', annotate: [
        { target: header('New event'), side: 'right' },
        { target: search },
        { target: filters, side: 'right' },
        { target: firstRowActions, side: 'right' },
    ] },
    { name: 'admin/events-row-actions', as: 'admin', url: '/admin/events', steps: [{ click: `${firstRowActions} button[aria-label="Actions"]`, wait: 800 }] },
    { name: 'admin/event-edit', as: 'admin', url: '/admin/events/project-expo/edit' },
    { name: 'admin/event-edit-fees', as: 'admin', url: '/admin/events/project-expo/edit', steps: [{ scroll: ':text("Fees & visibility")' }, { eval: 'window.scrollBy(0, -90)' }] },
    { name: 'admin/departments', as: 'admin', url: '/admin/departments' },
    { name: 'admin/registrations', as: 'admin', url: '/admin/event-registrations', annotate: [
        { target: header('On-spot registration') },
        { target: header('Export spreadsheet'), side: 'right' },
        { target: filters, side: 'right' },
    ] },
    { name: 'admin/registration-detail', as: 'admin', url: '/admin/event-registrations/7' },
    { name: 'admin/registration-members', as: 'admin', url: '/admin/event-registrations/7', steps: [{ eval: 'window.scrollTo(0, document.body.scrollHeight)', wait: 5000 }, { eval: 'window.scrollTo(0, document.body.scrollHeight)', wait: 1500 }] },
    { name: 'admin/onspot-modal', as: 'admin', url: '/admin/event-registrations', steps: [{ click: header('On-spot registration'), wait: 1200 }] },
    { name: 'admin/check-in', as: 'admin', url: '/admin/check-in', annotate: [
        { target: ':text("Scan a pass")' },
        { target: ':text("Enter participant ID")' },
    ] },
    { name: 'admin/qr-codes', as: 'admin', url: '/admin/qr-codes' },
    { name: 'admin/results', as: 'admin', url: '/admin/results', annotate: [
        { target: `.fi-ta-row >> nth=0 >> :text("Edit results")`, side: 'right' },
        { target: header('Results & leaderboard report'), side: 'right' },
    ] },
    { name: 'admin/results-declare', as: 'admin', url: '/admin/results', steps: [{ click: '.fi-ta-row >> nth=0 >> :text("Edit results")', wait: 1500 }] },
    { name: 'admin/paper-submissions', as: 'admin', url: '/admin/paper-submissions', annotate: [
        { target: firstRowActions, side: 'right' },
        { target: header('Export abstracts'), side: 'right' },
    ] },
    { name: 'admin/certificates', as: 'admin', url: '/admin/certificates', annotate: [
        { target: header('Generate certificates') },
        { target: header('Issue certificate') },
        { target: header('Download ZIP') },
        { target: firstRowActions, side: 'right' },
    ] },
    { name: 'admin/certificates-generate', as: 'admin', url: '/admin/certificates', steps: [{ click: header('Generate certificates'), wait: 1500 }] },
    { name: 'admin/certificate-templates', as: 'admin', url: '/admin/certificate-templates' },
    { name: 'admin/certificate-gallery', as: 'admin', url: '/admin/certificate-templates', steps: [{ click: { role: 'button', name: 'Template gallery' }, wait: 2500 }, { waitFor: '.fi-modal-window' }] },
    { name: 'admin/certificate-template-new', as: 'admin', url: '/admin/certificate-templates/create' },
    { name: 'admin/certificate-designer', as: 'admin', url: '/admin/certificate-templates/1/edit', annotate: [
        { target: '.fi-section:has-text("Preview") >> nth=0', label: 'Live preview' },
        { target: header('Preview saved PDF'), side: 'right' },
    ] },
    { name: 'admin/certificate-designer-fields', as: 'admin', url: '/admin/certificate-templates/1/edit', steps: [{ scroll: ':text("Text fields")' }, { eval: 'window.scrollBy(0, -80)' }] },

    /* ---------------- Admin: People ---------------- */
    { name: 'admin/participants', as: 'admin', url: '/admin/participants', annotate: [
        { target: header('On-spot registration') },
        { target: header('Import') },
        { target: header('Export'), side: 'right' },
    ] },
    { name: 'admin/participants-import', as: 'admin', url: '/admin/participants', steps: [{ click: header('Import'), wait: 600 }] },
    { name: 'admin/participant-view', as: 'admin', url: '/admin/participants/1' },
    { name: 'admin/coordinators', as: 'admin', url: '/admin/coordinators', annotate: [{ target: header('Invite coordinator'), side: 'right' }] },
    { name: 'admin/coordinator-invite', as: 'admin', url: '/admin/coordinators/create' },
    { name: 'admin/feedback', as: 'admin', url: '/admin/feedback' },

    /* ---------------- Admin: Finance ---------------- */
    { name: 'admin/payments', as: 'admin', url: '/admin/payments', annotate: [{ target: filters, side: 'right' }, { target: header('Export spreadsheet'), side: 'right' }] },

    /* ---------------- Admin: Reports ---------------- */
    { name: 'admin/report-overview', as: 'admin', url: '/admin/reports/overview', annotate: [
        { target: header('Refresh') },
        { target: header('Export'), side: 'right' },
    ] },
    { name: 'admin/report-export', as: 'admin', url: '/admin/reports/overview', steps: [{ click: header('Export'), wait: 600 }] },
    { name: 'admin/report-trend', as: 'admin', url: '/admin/reports/trend' },
    { name: 'admin/report-participants', as: 'admin', url: '/admin/reports/participants' },
    { name: 'admin/report-financial', as: 'admin', url: '/admin/reports/financial' },
    { name: 'admin/report-attendance', as: 'admin', url: '/admin/reports/attendance' },
    { name: 'admin/report-papers', as: 'admin', url: '/admin/reports/papers' },
    { name: 'admin/report-feedback', as: 'admin', url: '/admin/reports/feedback' },
    { name: 'admin/report-results', as: 'admin', url: '/admin/reports/results' },

    /* ---------------- Admin: Website ---------------- */
    { name: 'admin/gallery', as: 'admin', url: '/admin/gallery-images' },
    { name: 'admin/messages', as: 'admin', url: '/admin/contact-messages' },
    { name: 'admin/speakers', as: 'admin', url: '/admin/speakers' },
    { name: 'admin/sponsors', as: 'admin', url: '/admin/sponsors' },
    { name: 'admin/team-page', as: 'admin', url: '/admin/team-members', annotate: [{ target: header('Import coordinators') }] },

    /* ---------------- Admin: Communication ---------------- */
    { name: 'admin/email-templates', as: 'admin', url: '/admin/email-templates' },
    { name: 'admin/email-template-edit', as: 'admin', url: '/admin/email-templates/2/edit', annotate: [{ target: '.fi-section:has-text("Content") >> nth=0' }, { target: '.fi-section:has-text("Settings") >> nth=-1', side: 'right' }] },
    { name: 'admin/email-template-preview', as: 'admin', url: '/admin/email-templates/2/edit', steps: [{ click: header('Preview'), wait: 1500 }] },
    { name: 'admin/announcements', as: 'admin', url: '/admin/announcements' },
    { name: 'admin/announcement-create', as: 'admin', url: '/admin/announcements/create', annotate: [{ target: ':text("Start from a template")' }, { target: '.fi-section:has-text("Audience") >> nth=0', side: 'right' }] },
    { name: 'admin/announcement-log', as: 'admin', url: '/admin/announcements/1', annotate: [{ target: header('Retry failed'), side: 'right' }] },

    /* ---------------- Admin: Users & access ---------------- */
    { name: 'admin/staff', as: 'admin', url: '/admin/staff' },
    { name: 'admin/roles', as: 'admin', url: '/admin/roles' },
    { name: 'admin/role-view', as: 'admin', url: '/admin/roles/4' },
    { name: 'admin/audit-log', as: 'admin', url: '/admin/audit-log', annotate: [{ target: filters, side: 'right' }, { target: `.fi-ta-row >> nth=0 >> :text("Details")`, side: 'right' }] },
    { name: 'admin/audit-details', as: 'admin', url: '/admin/audit-log', steps: [{ click: '.fi-ta-row >> nth=0 >> :text("Details")', wait: 1500 }] },

    /* ---------------- Admin: Settings ---------------- */
    { name: 'admin/settings-branding', as: 'admin', url: '/admin/settings/branding' },
    
    { name: 'admin/settings-symposium-poster', as: 'admin', url: '/admin/settings/symposium', annotate: [
        { target: header('View poster') },
        { target: header('Regenerate poster'), side: 'right' },
    ] },
    { name: 'admin/settings-schedule', as: 'admin', url: '/admin/settings/schedule' },
    { name: 'admin/settings-contacts', as: 'admin', url: '/admin/settings/contacts' },
    { name: 'admin/settings-registration', as: 'admin', url: '/admin/settings/registration' },
    { name: 'admin/settings-payments', as: 'admin', url: '/admin/settings/payments', mask: ['input[type=password]', 'input[id*="key"]', 'input[id*="secret"]', 'input[id*="Key"]', 'input[id*="Secret"]'] },
    { name: 'admin/settings-mail', as: 'admin', url: '/admin/settings/mail' },
    { name: 'admin/settings-regional', as: 'admin', url: '/admin/settings/regional' },
    { name: 'admin/settings-content', as: 'admin', url: '/admin/settings/content' },
    { name: 'admin/settings-security', as: 'admin', url: '/admin/settings/security', steps: [{ eval: "document.querySelectorAll('.fi-section-header-description, p, .fi-callout').forEach(el => { if (el.textContent.includes('REQUIRE_TWO_FACTOR_ROLES')) el.remove(); })" }] },

    { name: 'admin/signatures', as: 'admin', url: '/admin/settings/signatures' },
    { name: 'admin/certificate-designer-signatures', as: 'admin', url: '/admin/certificate-templates/1/edit', steps: [{ scroll: '.fi-section-header-heading:text-is("Signatures")' }, { eval: 'window.scrollBy(0, -80)' }] },
    { name: 'participant/payments-receipt', as: 'participant', url: '/payments' },

    /* ---------------- Super admin & two-factor (docs-only accounts, see DocsAccountsSeeder) ---------------- */
    { name: 'admin/system', as: 'superAdmin', url: '/admin/system', annotate: [
        { target: { role: 'button', name: 'Check now' }, side: 'right' },
        { target: { text: 'Clear all caches' } },
    ] },
    { name: 'admin/role-edit', as: 'superAdmin', url: '/admin/roles/4/edit' },
    { name: 'admin/role-create', as: 'superAdmin', url: '/admin/roles/create' },
    { name: 'admin/staff-create', as: 'superAdmin', url: '/admin/staff/create' },
    { name: 'admin/staff-reset-2fa', as: 'superAdmin', url: '/admin/staff/192/edit', steps: [{ click: { role: 'button', name: 'Reset two-factor' }, wait: 1000 }] },
    { name: 'admin/profile-2fa-enabled', as: 'twoFactor', url: '/admin/profile' },
    { name: 'auth/two-factor-challenge', as: 'twoFactor', challenge: true, url: '/two-factor-challenge' },
    { name: 'auth/two-factor-required', as: 'enforcedAdmin', url: '/admin' },

    /* ---------------- Other roles ---------------- */
    { name: 'admin/coordinator-dashboard', as: 'coordinator', url: '/admin' },
    { name: 'admin/dept-admin-dashboard', as: 'deptAdmin', url: '/admin' },
];
