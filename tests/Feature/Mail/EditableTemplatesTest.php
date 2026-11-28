<?php

namespace Tests\Feature\Mail;

use App\Mail\ContactAcknowledgementMail;
use App\Mail\CoordinatorInvitationMail;
use App\Mail\EmailVerificationCodeMail;
use App\Mail\WelcomeMail;
use App\Models\ContactMessage;
use App\Models\EmailTemplate;
use App\Models\Participant;
use App\Models\User;
use App\Services\Mail\TemplateMailer;
use App\Services\Mail\TemplateRegistry;
use App\Services\Mail\TemplateRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EditableTemplatesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function every_registry_default_renders_with_sample_data_and_only_known_variables(): void
    {
        $registry = app(TemplateRegistry::class);
        $mailer = app(TemplateMailer::class);

        foreach ($registry->all() as $definition) {
            $this->assertSame([], $mailer->renderer()->unknownVariables($definition->subject, $definition->body, array_keys($definition->variables)), $definition->key);

            $rendered = $mailer->renderContent($definition->subject, $definition->body, $mailer->sampleValues($definition->key));
            $this->assertNotSame('', $rendered->subject, $definition->key);
            $this->assertStringNotContainsString('{{', $rendered->html, $definition->key);
            $this->assertStringNotContainsString('{{', $rendered->subject, $definition->key);
        }
    }

    #[Test]
    public function an_edited_template_changes_the_sent_subject_and_body(): void
    {
        EmailTemplate::query()->create([
            'key' => 'auth.email_verification',
            'name' => 'Email verification code',
            'subject' => 'Your code for {{ symposium.name }}',
            'body' => '<p>Dear {{ recipient.name }}, your code is <strong>{{ code }}</strong>.</p>',
            'is_system' => true,
            'is_active' => true,
        ]);

        $user = User::factory()->create(['name' => 'Asha Kumar']);
        $mail = new EmailVerificationCodeMail($user, '424242');

        $mail->assertHasSubject('Your code for Symposium');
        $mail->assertSeeInHtml('Dear Asha Kumar, your code is');
        $mail->assertSeeInHtml('424242');
        $mail->assertSeeInText('your code is 424242');
    }

    #[Test]
    public function disabled_optional_templates_are_skipped_but_mandatory_ones_always_send(): void
    {
        config(['mail.default' => 'array']);
        $participant = Participant::factory()->create();

        EmailTemplate::query()->create(['key' => 'participant.welcome', 'name' => 'Welcome', 'subject' => 'x', 'body' => '<p>x</p>', 'is_system' => true, 'is_active' => false]);
        EmailTemplate::query()->create(['key' => 'auth.email_verification', 'name' => 'Code', 'subject' => 'Code {{ code }}', 'body' => '<p>{{ code }}</p>', 'is_system' => true, 'is_active' => false]);

        Mail::mailer('array')->to($participant->user)->sendNow(new WelcomeMail($participant));
        Mail::mailer('array')->to($participant->user)->sendNow(new EmailVerificationCodeMail($participant->user, '111222'));

        $subjects = collect(app('mail.manager')->mailer('array')->getSymfonyTransport()->messages())
            ->map(fn ($message) => $message->getOriginalMessage()->getSubject());

        $this->assertSame(['Code 111222'], $subjects->values()->all());
    }

    #[Test]
    public function repository_tracks_customisation_and_reset(): void
    {
        $repository = app(TemplateRepository::class);
        $repository->ensureSystemTemplates();

        $this->assertSame(count(app(TemplateRegistry::class)->all()), EmailTemplate::query()->where('is_system', true)->count());

        $template = EmailTemplate::query()->where('key', 'contact.acknowledgement')->firstOrFail();
        $this->assertFalse($repository->isCustomised($template));

        $template->update(['subject' => 'Thanks, {{ message.name }}!']);
        $this->assertTrue($repository->isCustomised($template));

        $message = ContactMessage::query()->create(['name' => 'Ravi', 'email' => 'ravi@example.com', 'subject' => 'Hi', 'message' => 'Hello there team']);
        (new ContactAcknowledgementMail($message))->assertHasSubject('Thanks, Ravi!');

        $repository->reset($template);
        $this->assertFalse($repository->isCustomised($template->fresh()));
    }

    #[Test]
    public function invitation_never_contains_a_password(): void
    {
        $user = User::factory()->create();
        (new CoordinatorInvitationMail($user, 'tok'))->assertDontSeeInHtml('password:', false);
    }
}
