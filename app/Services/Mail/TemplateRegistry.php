<?php

namespace App\Services\Mail;

use App\Models\EmailTemplate;
use App\Support\Money;
use Illuminate\Support\Str;

/**
 * Catalogue of every email the system sends, with default subject/body and variables.
 *
 * Bodies are HTML with {{ variable }} tokens. Variables of type "html" are system-generated,
 * already-escaped blocks (tables, highlight boxes). {{ button:Label|url_variable }} renders a
 * branded call-to-action button.
 */
class TemplateRegistry
{
    public const CUSTOM_PREFIX = 'custom.';

    /** @var array<string, TemplateDefinition>|null */
    private ?array $definitions = null;

    /**
     * @return array<string, TemplateDefinition>
     */
    public function all(): array
    {
        return $this->definitions ??= collect($this->build())->keyBy(fn (TemplateDefinition $d) => $d->key)->all();
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->all());
    }

    public function get(string $key): TemplateDefinition
    {
        return $this->all()[$key] ?? throw new \InvalidArgumentException("Unknown email template [{$key}].");
    }

    /**
     * Definition for any key: system definitions as registered; custom templates (announcements)
     * get the participant variable set.
     */
    public function definitionFor(EmailTemplate|string $template): TemplateDefinition
    {
        $key = $template instanceof EmailTemplate ? $template->key : $template;

        if ($this->has($key)) {
            return $this->get($key);
        }

        return new TemplateDefinition(
            key: $key,
            name: $template instanceof EmailTemplate ? $template->name : Str::headline(Str::after($key, self::CUSTOM_PREFIX)),
            description: 'Custom template for announcements.',
            group: 'Custom',
            subject: '',
            body: '',
            variables: $this->participantVariables(),
            canDisable: true,
            isSystem: false,
        );
    }

    /**
     * Variables available in every email.
     *
     * @return array<string, array{label: string, sample: string, type?: string}>
     */
    public function commonVariables(): array
    {
        return [
            'recipient.name' => ['label' => 'Recipient name', 'sample' => 'Asha Kumar'],
            'recipient.email' => ['label' => 'Recipient email', 'sample' => 'asha@example.com'],
            'symposium.name' => ['label' => 'Symposium name', 'sample' => 'TECHNOVA'],
            'symposium.edition' => ['label' => 'Edition', 'sample' => '2K26'],
            'symposium.full_name' => ['label' => 'Symposium full name', 'sample' => 'TECHNOVA 2K26'],
            'symposium.tagline' => ['label' => 'Symposium tagline', 'sample' => 'A National Level Technical Symposium'],
            'symposium.date' => ['label' => 'Symposium date', 'sample' => 'Fri, 18 Dec 2026 · 09:30 AM'],
            'symposium.venue' => ['label' => 'Symposium venue', 'sample' => 'Main Block'],
            'college.name' => ['label' => 'College name', 'sample' => 'Demo College of Engineering'],
            'college.short_name' => ['label' => 'College short name', 'sample' => 'DCE'],
            'contact.email' => ['label' => 'Contact email', 'sample' => 'symposium@example.com'],
            'contact.phone' => ['label' => 'Contact phone', 'sample' => '9000000001'],
            'site_url' => ['label' => 'Website link', 'sample' => 'https://example.com', 'type' => TemplateDefinition::TYPE_URL],
            'dashboard_url' => ['label' => 'Participant dashboard link', 'sample' => 'https://example.com/dashboard', 'type' => TemplateDefinition::TYPE_URL],
        ];
    }

    /**
     * Variables for messages addressed to participants (announcements).
     *
     * @return array<string, array{label: string, sample: string, type?: string}>
     */
    public function participantVariables(): array
    {
        return $this->commonVariables() + [
            'participant.code' => ['label' => 'Participant ID', 'sample' => 'TNV0001'],
            'participant.college' => ['label' => 'College', 'sample' => 'Sunrise Institute of Technology'],
            'participant.department' => ['label' => 'Department', 'sample' => 'Computer Science and Engineering'],
            'participant.events' => ['label' => 'Registered events', 'sample' => 'Code Debugging, Paper Presentation'],
        ];
    }

    /**
     * @return list<TemplateDefinition>
     */
    private function build(): array
    {
        $common = $this->commonVariables();
        $button = fn (string $label, string $variable): string => "<p>{{ button:{$label}|{$variable} }}</p>";

        return [
            new TemplateDefinition(
                key: 'auth.email_verification',
                name: 'Email verification code',
                description: 'Sent after registration and when a participant changes their email. Contains the 6-digit code.',
                group: 'Accounts',
                subject: 'Verify your email address',
                body: '<h1>Verify your email address</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Use the code below to verify your email address and finish setting up your {{ symposium.full_name }} account.</p>'
                    .'<p>{{ code_box }}</p>'
                    .'<p>Never share this code with anyone. Our team will never ask you for it.</p>'
                    .'<p>If you did not create an account, you can safely ignore this email.</p>',
                variables: $common + [
                    'code' => ['label' => 'Verification code', 'sample' => '042917'],
                    'expires_minutes' => ['label' => 'Minutes until the code expires', 'sample' => '10'],
                    'code_box' => ['label' => 'Code highlight box', 'sample' => '042917', 'type' => TemplateDefinition::TYPE_HTML],
                ],
                canDisable: false,
            ),
            new TemplateDefinition(
                key: 'auth.password_reset',
                name: 'Password reset',
                description: 'Secure link to choose a new password.',
                group: 'Accounts',
                subject: 'Reset your password',
                body: '<h1>Reset your password</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>We received a request to reset the password for your account. Click the button below to choose a new password.</p>'
                    .$button('Reset password', 'action_url')
                    .'<p>This link expires in {{ expires_minutes }} minutes. If you did not request a password reset, no action is needed — your password will not change.</p>',
                variables: $common + [
                    'action_url' => ['label' => 'Reset link', 'sample' => 'https://example.com/reset-password/token', 'type' => TemplateDefinition::TYPE_URL],
                    'expires_minutes' => ['label' => 'Minutes until the link expires', 'sample' => '60'],
                ],
                canDisable: false,
            ),
            new TemplateDefinition(
                key: 'auth.two_factor_code',
                name: 'Two-factor sign-in code',
                description: 'Sent to staff who use e-mail codes for two-factor authentication, when they sign in or turn it on.',
                group: 'Accounts',
                subject: 'Your sign-in code',
                body: '<h1>Your sign-in code</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Use the code below to finish signing in to the {{ symposium.full_name }} admin panel.</p>'
                    .'<p>{{ code_box }}</p>'
                    .'<p>Never share this code with anyone. If you did not try to sign in, change your password straight away.</p>',
                variables: $common + [
                    'code' => ['label' => 'Sign-in code', 'sample' => '042917'],
                    'expires_minutes' => ['label' => 'Minutes until the code expires', 'sample' => '10'],
                    'code_box' => ['label' => 'Code highlight box', 'sample' => '042917', 'type' => TemplateDefinition::TYPE_HTML],
                ],
                canDisable: false,
            ),
            new TemplateDefinition(
                key: 'security.two_factor_reset',
                name: 'Two-factor reset notice',
                description: 'Sent when an administrator removes a staff member\'s two-factor methods.',
                group: 'Accounts',
                subject: 'Two-factor authentication was reset on your account',
                body: '<h1>Two-factor authentication was reset</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>{{ reset_by }} removed the two-factor authentication methods from your {{ symposium.full_name }} account on {{ reset_at }}.</p>'
                    .'<p>Set two-factor authentication up again from your profile the next time you sign in.</p>'
                    .'<p>If you did not ask for this, contact the organising team immediately.</p>',
                variables: $common + [
                    'reset_by' => ['label' => 'Who reset it', 'sample' => 'Dr. A. Rao'],
                    'reset_at' => ['label' => 'When', 'sample' => 'Mon, 01 Dec 2026 · 10:30 AM'],
                ],
                canDisable: false,
            ),
            new TemplateDefinition(
                key: 'staff.coordinator_invitation',
                name: 'Coordinator invitation',
                description: 'Sent when staff are added. Contains a set-password link (never a password).',
                group: 'Staff',
                subject: 'You have been added as a coordinator',
                body: '<h1>Welcome to the organising team</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>You have been added as a coordinator for {{ symposium.full_name }}. Use the button below to set your password and sign in to the coordinator panel.</p>'
                    .'<p>{{ details_table }}</p>'
                    .$button('Set my password', 'action_url')
                    .'<p>This link expires in {{ expires_minutes }} minutes. If it expires, use "Forgot password" on the login page to get a new one. We will never send your password by email.</p>',
                variables: $common + [
                    'action_url' => ['label' => 'Set-password link', 'sample' => 'https://example.com/reset-password/token', 'type' => TemplateDefinition::TYPE_URL],
                    'panel_url' => ['label' => 'Admin panel link', 'sample' => 'https://example.com/admin', 'type' => TemplateDefinition::TYPE_URL],
                    'responsibility' => ['label' => 'Assigned events / responsibility', 'sample' => 'Tech Quiz, Code Debugging'],
                    'expires_minutes' => ['label' => 'Minutes until the link expires', 'sample' => '60'],
                    'details_table' => ['label' => 'Account details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                ],
                canDisable: false,
            ),
            new TemplateDefinition(
                key: 'participant.welcome',
                name: 'Welcome',
                description: 'Sent once a participant verifies their email. The participant pass PDF is attached.',
                group: 'Participants',
                subject: 'Welcome to {{ symposium.full_name }} — your participant ID is {{ participant.code }}',
                body: '<h1>Welcome aboard, {{ recipient.name }}!</h1>'
                    .'<p>Your email is verified and your registration for {{ symposium.full_name }} is complete. We are excited to have you with us.</p>'
                    .'<p>{{ code_box }}</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p>{{ key_dates_table }}</p>'
                    .'<p>Your participant pass is attached. Please carry it (printed or on your phone) on the event day.</p>'
                    .$button('Browse events & register', 'dashboard_url'),
                variables: $common + [
                    'participant.code' => ['label' => 'Participant ID', 'sample' => 'TNV0001'],
                    'participant.college' => ['label' => 'College', 'sample' => 'Sunrise Institute of Technology'],
                    'participant.department' => ['label' => 'Department', 'sample' => 'Computer Science and Engineering'],
                    'participant.degree' => ['label' => 'Degree / year', 'sample' => 'BE · III'],
                    'code_box' => ['label' => 'Participant ID highlight box', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'details_table' => ['label' => 'Participant details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'key_dates_table' => ['label' => 'Important dates table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                ],
            ),
            new TemplateDefinition(
                key: 'registration.confirmed',
                name: 'Event registration confirmed',
                description: 'Sent to every team member when a registration is confirmed (or paid).',
                group: 'Participants',
                subject: 'Registration confirmed: {{ event.name }}',
                body: '<h1>You are registered for {{ event.name }}</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>{{ intro }}</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p>{{ team_table }}</p>'
                    .'<p>{{ payment_panel }}</p>'
                    .'<p>{{ rules_block }}</p>'
                    .$button('View registration', 'action_url'),
                variables: $common + [
                    'event.name' => ['label' => 'Event name', 'sample' => 'Code Sprint'],
                    'event.date' => ['label' => 'Event date & time', 'sample' => 'Fri, 18 Dec 2026 · 11:00 AM'],
                    'event.venue' => ['label' => 'Venue', 'sample' => 'Lab 3'],
                    'team.name' => ['label' => 'Team name', 'sample' => 'Null Pointers'],
                    'team.leader' => ['label' => 'Team leader', 'sample' => 'Asha Kumar'],
                    'team.members' => ['label' => 'Team members (list)', 'sample' => 'Asha Kumar, Ravi S'],
                    'registration.number' => ['label' => 'Registration number', 'sample' => '#42'],
                    'registration.status' => ['label' => 'Registration status', 'sample' => 'Confirmed'],
                    'amount_due' => ['label' => 'Balance due', 'sample' => Money::format(25000)],
                    'intro' => ['label' => 'Intro line (leader / added by leader)', 'sample' => 'Your registration has been confirmed. Here are the details:'],
                    'action_url' => ['label' => 'Registration link', 'sample' => 'https://example.com/registrations/42', 'type' => TemplateDefinition::TYPE_URL],
                    'details_table' => ['label' => 'Registration details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'team_table' => ['label' => 'Team members table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'payment_panel' => ['label' => 'Payment status panel', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'rules_block' => ['label' => 'Event rules', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                ],
            ),
            new TemplateDefinition(
                key: 'payment.receipt',
                name: 'Payment receipt',
                description: 'Sent when an online or on-spot payment is recorded.',
                group: 'Participants',
                subject: 'Payment receipt {{ payment.receipt_number }}',
                body: '<h1>Payment received</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Thank you! We have received your payment. Please keep this email as your receipt.</p>'
                    .'<p>{{ amount_box }}</p>'
                    .'<p>{{ details_table }}</p>'
                    .$button('View my payments', 'action_url'),
                variables: $common + [
                    'payment.amount' => ['label' => 'Amount', 'sample' => Money::format(20000)],
                    'payment.receipt_number' => ['label' => 'Receipt number', 'sample' => 'RCPT-000001'],
                    'payment.purpose' => ['label' => 'Purpose', 'sample' => 'Registration fee'],
                    'payment.method' => ['label' => 'Payment method', 'sample' => 'Online (Razorpay)'],
                    'payment.transaction_id' => ['label' => 'Transaction ID', 'sample' => 'pay_TEST123'],
                    'payment.paid_at' => ['label' => 'Paid on', 'sample' => '18 Nov 2026, 10:20 AM'],
                    'participant.code' => ['label' => 'Participant ID', 'sample' => 'TNV0001'],
                    'action_url' => ['label' => 'Payments page link', 'sample' => 'https://example.com/payments', 'type' => TemplateDefinition::TYPE_URL],
                    'amount_box' => ['label' => 'Amount highlight box', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                    'details_table' => ['label' => 'Receipt details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                ],
            ),
            new TemplateDefinition(
                key: 'paper.selected',
                name: 'Paper selected',
                description: 'Sent to team members when their paper is selected. The selection letter PDF is attached.',
                group: 'Papers & results',
                subject: 'Your paper has been selected: {{ paper.title }}',
                body: '<h1>Your paper has been selected!</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Congratulations! After review, your team\'s paper has been shortlisted for presentation at {{ event.name }}.</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p>Next steps: your selection letter is attached. Please bring your presentation and arrive at the venue at least 15 minutes early.</p>'
                    .$button('View submission', 'action_url'),
                variables: $common + $this->paperVariables(),
            ),
            new TemplateDefinition(
                key: 'paper.rejected',
                name: 'Paper not selected',
                description: 'Sent to team members when their paper is not shortlisted.',
                group: 'Papers & results',
                subject: 'Update on your paper submission: {{ paper.title }}',
                body: '<h1>Update on your paper submission</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Thank you for submitting your paper to {{ event.name }}. After careful review, we are unable to shortlist it for presentation this time.</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p>You are still welcome to take part in the other events. We hope to see you there!</p>'
                    .$button('View submission', 'action_url'),
                variables: $common + $this->paperVariables(),
            ),
            new TemplateDefinition(
                key: 'results.winner',
                name: 'Winner announcement',
                description: 'Sent to winning team members. The winner certificate PDF is attached.',
                group: 'Papers & results',
                subject: 'Congratulations! {{ position }} in {{ event.name }}',
                body: '<h1>Congratulations, {{ recipient.name }}!</h1>'
                    .'<p>{{ trophy_box }}</p>'
                    .'<p>We are delighted to announce that {{ team.name }} has won {{ position_lower }} in {{ event.name }} at {{ symposium.full_name }}. Well done!</p>'
                    .'<p>Your certificate is attached. Prizes will be presented at the valedictory function.</p>'
                    .$button('Go to my dashboard', 'dashboard_url'),
                variables: $common + [
                    'position' => ['label' => 'Position (e.g. First place)', 'sample' => 'First place'],
                    'position_lower' => ['label' => 'Position, lower case', 'sample' => 'first place'],
                    'event.name' => ['label' => 'Event name', 'sample' => 'Debugging'],
                    'team.name' => ['label' => 'Team / winner name', 'sample' => 'Null Pointers'],
                    'trophy_box' => ['label' => 'Trophy highlight box', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
                ],
            ),
            new TemplateDefinition(
                key: 'certificates.issued',
                name: 'Certificate',
                description: 'Sends a participant, winner or coordinator their certificate. The PDF is attached.',
                group: 'Papers & results',
                subject: 'Your certificate: {{ certificate.title }}',
                body: '<h1>Your certificate is ready</h1>'
                    .'<p>Hi {{ recipient.name }},</p>'
                    .'<p>Please find attached your {{ certificate.title_lower }} for {{ certificate.for }}.</p>'
                    .'<p>Anyone can confirm it is genuine with the verification code <strong>{{ certificate.code }}</strong>.</p>'
                    .$button('Verify certificate', 'certificate.verify_url')
                    .'<p>Thank you for being part of {{ symposium.full_name }}.</p>',
                variables: $common + [
                    'certificate.title' => ['label' => 'Certificate title', 'sample' => 'Certificate of Participation'],
                    'certificate.title_lower' => ['label' => 'Certificate title, lower case', 'sample' => 'certificate of participation'],
                    'certificate.for' => ['label' => 'What it is for (event or symposium)', 'sample' => 'Code Debugging'],
                    'certificate.code' => ['label' => 'Verification code', 'sample' => '7KQ2-M9XD-4TRP-W8HC'],
                    'certificate.verify_url' => ['label' => 'Verification link', 'sample' => 'https://example.com/certificates/verify/7KQ2-M9XD-4TRP-W8HC', 'type' => TemplateDefinition::TYPE_URL],
                    'event.name' => ['label' => 'Event name', 'sample' => 'Code Debugging'],
                ],
            ),
            new TemplateDefinition(
                key: 'contact.message',
                name: 'Contact form → organisers',
                description: 'Forwards website contact-form messages to the organisers. Reply-to is the visitor.',
                group: 'Website',
                subject: 'Website enquiry: {{ message.subject }}',
                body: '<h1>New website enquiry</h1>'
                    .'<p>A visitor sent a message through the contact form. Reply to this email to respond directly.</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p><strong>Message</strong></p>'
                    .'<p>{{ message.body }}</p>',
                variables: $common + $this->contactVariables(),
            ),
            new TemplateDefinition(
                key: 'contact.acknowledgement',
                name: 'Contact form acknowledgement',
                description: 'Confirms to the visitor that their message was received.',
                group: 'Website',
                subject: 'We received your message',
                body: '<h1>Thanks for getting in touch</h1>'
                    .'<p>Hi {{ message.name }},</p>'
                    .'<p>We have received your message and a member of the organising team will get back to you shortly. Here is a copy for your records:</p>'
                    .'<p>{{ details_table }}</p>'
                    .'<p>{{ message.body }}</p>'
                    .$button('Visit the website', 'site_url'),
                variables: $common + $this->contactVariables(),
            ),
        ];
    }

    /**
     * @return array<string, array{label: string, sample: string, type?: string}>
     */
    private function paperVariables(): array
    {
        return [
            'paper.title' => ['label' => 'Paper title', 'sample' => 'Edge AI for Agriculture'],
            'paper.status' => ['label' => 'Result', 'sample' => 'Selected'],
            'event.name' => ['label' => 'Event name', 'sample' => 'Paper Presentation'],
            'event.date' => ['label' => 'Presentation date & time', 'sample' => 'Fri, 18 Dec 2026 · 10:00 AM'],
            'event.venue' => ['label' => 'Venue', 'sample' => 'Seminar Hall 1'],
            'team.members' => ['label' => 'Team members (list)', 'sample' => 'Asha Kumar, Ravi S'],
            'action_url' => ['label' => 'Submission link', 'sample' => 'https://example.com/registrations/42', 'type' => TemplateDefinition::TYPE_URL],
            'details_table' => ['label' => 'Paper details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
        ];
    }

    /**
     * @return array<string, array{label: string, sample: string, type?: string}>
     */
    private function contactVariables(): array
    {
        return [
            'message.name' => ['label' => 'Sender name', 'sample' => 'Ravi S'],
            'message.email' => ['label' => 'Sender email', 'sample' => 'ravi@example.com'],
            'message.subject' => ['label' => 'Message subject', 'sample' => 'Accommodation'],
            'message.body' => ['label' => 'Message text', 'sample' => 'Is accommodation available for outstation students?', 'type' => TemplateDefinition::TYPE_HTML],
            'message.received_at' => ['label' => 'Received at', 'sample' => '18 Nov 2026, 10:20 AM'],
            'details_table' => ['label' => 'Message details table', 'sample' => '', 'type' => TemplateDefinition::TYPE_HTML],
        ];
    }
}
