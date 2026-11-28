<?php

namespace Tests\Feature\Mail;

use App\Enums\PaperStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Mail\ContactAcknowledgementMail;
use App\Mail\ContactMessageMail;
use App\Mail\CoordinatorInvitationMail;
use App\Mail\EmailVerificationCodeMail;
use App\Mail\EventRegistrationConfirmedMail;
use App\Mail\PaperResultMail;
use App\Mail\PaymentReceiptMail;
use App\Mail\ResetPasswordMail;
use App\Mail\WelcomeMail;
use App\Mail\WinnerMail;
use App\Models\ContactMessage;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Settings\BrandingSettings;
use App\Settings\MailSettings;
use App\Settings\SymposiumSettings;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MailablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SymposiumSettings::class, ['name' => 'TECHNOVA', 'edition' => '2K26']);
        $this->settings(BrandingSettings::class, ['college_name' => 'Sample College of Engineering', 'primary_color' => '#0f766e']);
    }

    #[Test]
    public function verification_code_mail_shows_code_and_expiry(): void
    {
        $user = User::factory()->create(['name' => 'Asha Kumar']);
        $mail = new EmailVerificationCodeMail($user, '042917');

        $mail->assertHasSubject('Verify your email address');
        $mail->assertSeeInHtml('042917');
        $mail->assertSeeInHtml('10 minutes');
        $mail->assertSeeInText('042917');
        $mail->assertSeeInHtml('TECHNOVA 2K26');
        $mail->assertSeeInHtml('#0f766e', false);
        $this->assertInstanceOf(ShouldQueue::class, $mail);
    }

    #[Test]
    public function sender_comes_from_mail_settings_with_config_fallback(): void
    {
        $user = User::factory()->create();

        $mail = new EmailVerificationCodeMail($user, '123456');
        $mail->assertFrom(config('mail.from.address'));

        $this->settings(MailSettings::class, ['from_address' => 'events@college.test', 'from_name' => 'Events Team', 'reply_to' => 'help@college.test']);

        $mail = new EmailVerificationCodeMail($user, '123456');
        $mail->assertFrom('events@college.test', 'Events Team');
        $mail->assertHasReplyTo('help@college.test');
    }

    #[Test]
    public function welcome_mail_includes_participant_id_and_pass_attachment(): void
    {
        $participant = Participant::factory()->create();
        $mail = new WelcomeMail($participant);

        $mail->assertHasSubject("Welcome to TECHNOVA 2K26 — your participant ID is {$participant->code}");
        $mail->assertSeeInHtml($participant->code);
        $mail->assertSeeInText($participant->code);
        $this->assertPdfAttachment($mail, 'participant-pass-'.$participant->code.'.pdf');
    }

    #[Test]
    public function event_registration_mail_lists_team_and_balance(): void
    {
        $event = Event::factory()->team(1, 3)->paid(25000)->create(['name' => 'Code Sprint', 'venue' => 'Lab 3']);
        $registration = EventRegistration::factory()->for($event)->create(['team_name' => 'Null Pointers']);
        $teammate = Participant::factory()->create();
        $registration->members()->create(['event_id' => $event->id, 'participant_id' => $teammate->id]);

        $mail = new EventRegistrationConfirmedMail($registration, $teammate);

        $mail->assertHasSubject('Registration confirmed: Code Sprint');
        $mail->assertSeeInHtml('Null Pointers');
        $mail->assertSeeInHtml('Lab 3');
        $mail->assertSeeInHtml($teammate->code);
        $mail->assertSeeInHtml($registration->leader->user->name.' has added you to their team', false);
        $mail->assertSeeInHtml('₹250');
        $mail->assertSeeInText('Payment due');
    }

    #[Test]
    public function payment_receipt_mail_shows_receipt_details(): void
    {
        $participant = Participant::factory()->create();
        $payment = $this->paidPayment($participant, 20000, 'pay_TEST123');

        $mail = new PaymentReceiptMail($payment);

        $number = 'RCPT-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
        $mail->assertHasSubject("Payment receipt {$number}");
        $mail->assertSeeInHtml($number);
        $mail->assertSeeInHtml('₹200');
        $mail->assertSeeInHtml('pay_TEST123');
        $mail->assertSeeInHtml('Registration fee');
        $mail->assertSeeInText('Online (Razorpay)');
    }

    #[Test]
    public function coordinator_invitation_links_to_password_reset_and_never_contains_a_password(): void
    {
        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach(Event::factory()->create(['name' => 'Tech Quiz']));
        $user = $coordinator->user;

        $mail = new CoordinatorInvitationMail($user, 'reset-token-abc');

        $url = route('password.reset', ['token' => 'reset-token-abc', 'email' => $user->email]);
        $mail->assertSeeInHtml(e($url), false);
        $mail->assertSeeInText($url);
        $mail->assertSeeInHtml('Tech Quiz');
        $mail->assertDontSeeInHtml('password:', false);
    }

    #[Test]
    public function paper_result_mail_attaches_letter_only_when_selected(): void
    {
        [$paper, $leader] = $this->paper(PaperStatus::Selected);

        $selected = new PaperResultMail($paper, $leader);
        $selected->assertHasSubject('Your paper has been selected: Edge AI for Agriculture');
        $selected->assertSeeInHtml('Edge AI for Agriculture');
        $this->assertPdfAttachment($selected, 'selection-letter.pdf');

        $paper->update(['status' => PaperStatus::Rejected]);
        $rejected = new PaperResultMail($paper->fresh(), $leader);
        $rejected->assertSeeInHtml('unable to shortlist');
        $this->assertCount(0, $rejected->attachments());
    }

    #[Test]
    public function winner_mail_names_the_position_and_attaches_certificate(): void
    {
        $event = Event::factory()->create(['name' => 'Debugging']);
        $registration = EventRegistration::factory()->for($event)->create();
        $result = EventResult::query()->create(['event_id' => $event->id, 'position' => 1, 'event_registration_id' => $registration->id]);

        $mail = new WinnerMail($result, $registration->leader);

        $mail->assertHasSubject('Congratulations! First place in Debugging');
        $mail->assertSeeInHtml('First place');
        $this->assertPdfAttachment($mail, 'certificate-'.$registration->leader->code.'.pdf');
    }

    #[Test]
    public function contact_mails_escape_user_supplied_html(): void
    {
        $message = ContactMessage::query()->create([
            'name' => 'Eve <b>Hacker</b>',
            'email' => 'eve@example.com',
            'subject' => 'Hello <img src=x onerror=alert(1)>',
            'message' => "<script>alert('xss')</script>\nSecond line",
            'ip_address' => '203.0.113.9',
        ]);

        foreach ([new ContactMessageMail($message), new ContactAcknowledgementMail($message)] as $mail) {
            $mail->assertDontSeeInHtml("<script>alert('xss')</script>", false);
            $mail->assertDontSeeInHtml('<img src=x', false);
            $mail->assertDontSeeInHtml('<b>Hacker</b>', false);
            $mail->assertSeeInHtml('&lt;script&gt;', false);
        }

        $forward = new ContactMessageMail($message);
        $forward->assertHasReplyTo('eve@example.com');
        $forward->assertSeeInHtml('203.0.113.9');
    }

    #[Test]
    public function reset_password_notification_sends_branded_mail(): void
    {
        $user = User::factory()->create();
        $mail = (new ResetPasswordNotification('tok123'))->toMail($user);

        $this->assertInstanceOf(ResetPasswordMail::class, $mail);
        $mail->assertTo($user->email);
        $mail->assertSeeInHtml(e(route('password.reset', ['token' => 'tok123', 'email' => $user->email])), false);
        $mail->assertSeeInHtml('60 minutes');

        Notification::fake();
        $user->sendPasswordResetNotification('tok123');
        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    #[Test]
    public function mail_is_queued_and_delivered_after_commit(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        Mail::to($user)->send(new EmailVerificationCodeMail($user, '111111'));

        Mail::assertQueued(EmailVerificationCodeMail::class, fn (EmailVerificationCodeMail $mail) => $mail->hasTo($user->email));
    }

    #[Test]
    public function invalid_brand_colour_falls_back_to_safe_default(): void
    {
        $this->settings(BrandingSettings::class, ['primary_color' => 'red;background:url(javascript:alert(1))']);

        $mail = new EmailVerificationCodeMail(User::factory()->create(), '123456');

        $mail->assertDontSeeInHtml('javascript:alert', false);
        $mail->assertSeeInHtml('#4f46e5', false);
    }

    private function assertPdfAttachment(Mailable $mail, string $name): void
    {
        $attachments = collect($mail->attachments());

        /** @var Attachment|null $attachment */
        $attachment = $attachments->first(fn (Attachment $a) => $a->as === $name);
        $this->assertNotNull($attachment, "Missing attachment {$name}");
        $this->assertSame('application/pdf', $attachment->mime);

        // Render the full message so attachment closures run.
        $mail->render();
        $built = $attachment->attachWith(fn () => null, fn ($data) => $data());
        $this->assertStringStartsWith('%PDF', $built);
    }

    private function paidPayment(Participant $participant, int $amount, string $gatewayId): Payment
    {
        $payment = new Payment([
            'participant_id' => $participant->id,
            'purpose' => PaymentPurpose::RegistrationFee,
            'amount' => $amount,
            'currency' => 'INR',
            'method' => PaymentMethod::Razorpay,
        ]);
        $payment->payable()->associate($participant);
        $payment->forceFill(['status' => PaymentStatus::Paid, 'gateway_payment_id' => $gatewayId, 'paid_at' => now()])->save();

        return $payment;
    }

    /**
     * @return array{0: PaperSubmission, 1: Participant}
     */
    private function paper(PaperStatus $status): array
    {
        $event = Event::factory()->papers()->team(1, 3)->create(['name' => 'Paper Presentation']);
        $registration = EventRegistration::factory()->for($event)->create();

        $paper = PaperSubmission::query()->create([
            'event_registration_id' => $registration->id,
            'event_id' => $event->id,
            'title' => 'Edge AI for Agriculture',
            'abstract' => 'Low-power models for crop disease detection.',
            'status' => $status,
        ]);

        return [$paper, $registration->leader];
    }
}
