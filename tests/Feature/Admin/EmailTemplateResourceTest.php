<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Resources\EmailTemplates\Pages\CreateEmailTemplate;
use App\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use App\Mail\CustomMail;
use App\Models\Coordinator;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Mail\TemplateRegistry;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class EmailTemplateResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);

        Mail::fake();
        $this->admin = User::factory()->admin()->create()->refresh();
    }

    private function template(string $key): EmailTemplate
    {
        return EmailTemplate::query()->where('key', $key)->firstOrFail();
    }

    public function test_list_creates_system_templates_and_admin_can_open_every_editor(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListEmailTemplates::class)->assertOk();
        $this->assertSame(count(app(TemplateRegistry::class)->all()), EmailTemplate::query()->count());

        $this->get('/admin/email-templates')->assertOk()->assertSee('Payment receipt');

        foreach (EmailTemplate::all() as $template) {
            $this->get("/admin/email-templates/{$template->id}/edit")->assertOk();
        }
    }

    public function test_users_without_permission_cannot_reach_templates(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user->refresh());

        $this->get('/admin/email-templates')->assertForbidden();
    }

    public function test_editing_saves_subject_body_and_editor(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListEmailTemplates::class);
        $template = $this->template('participant.welcome');

        Livewire::test(EditEmailTemplate::class, ['record' => $template->getKey()])
            ->fillForm(['subject' => 'Hello {{ recipient.name }}!', 'body' => '<p>Welcome {{ participant.code }}</p>', 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $template->refresh();
        $this->assertSame('Hello {{ recipient.name }}!', $template->subject);
        $this->assertStringContainsString('{{ participant.code }}', $template->body);
        $this->assertFalse($template->is_active);
        $this->assertSame($this->admin->id, $template->updated_by);
    }

    public function test_unknown_variables_are_rejected(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListEmailTemplates::class);

        Livewire::test(EditEmailTemplate::class, ['record' => $this->template('payment.receipt')->getKey()])
            ->fillForm(['subject' => 'Receipt {{ payment.nonsense }}'])
            ->call('save')
            ->assertHasFormErrors(['subject']);
    }

    public function test_mandatory_templates_stay_active(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListEmailTemplates::class);
        $template = $this->template('auth.email_verification');

        Livewire::test(EditEmailTemplate::class, ['record' => $template->getKey()])
            ->fillForm(['is_active' => false])
            ->call('save');

        $this->assertTrue($template->refresh()->is_active);
    }

    public function test_preview_send_test_and_reset(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListEmailTemplates::class);
        $template = $this->template('payment.receipt');
        $template->update(['subject' => 'Custom receipt {{ payment.receipt_number }}']);

        Livewire::test(EditEmailTemplate::class, ['record' => $template->getKey()])
            ->mountAction('preview')
            ->assertActionMounted('preview')
            ->unmountAction()
            ->callAction('sendTest')
            ->callAction('reset');

        Mail::assertSent(CustomMail::class, fn (CustomMail $mail) => $mail->hasTo($this->admin->email)
            && str_starts_with($mail->rendered->subject, '[TEST] Custom receipt'));

        $this->assertSame('Payment receipt {{ payment.receipt_number }}', $template->refresh()->subject);

        $preview = EmailTemplateResource::renderSample(['subject' => 'Custom receipt {{ payment.receipt_number }}', 'body' => $template->body, 'record' => $template]);
        $this->assertSame('Custom receipt RCPT-000001', $preview->subject);
        $this->assertStringContainsString('pay_TEST123', $preview->html);
        $this->assertStringContainsString('<iframe sandbox=""', view('filament.email-templates.preview', ['subject' => 'x', 'html' => '<p>y</p>'])->render());
    }

    public function test_custom_templates_can_be_created_and_deleted_but_system_ones_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin);
        Livewire::test(ListEmailTemplates::class);

        Livewire::test(CreateEmailTemplate::class)
            ->fillForm(['name' => 'Schedule change', 'subject' => 'Update for {{ recipient.name }}', 'body' => '<p>Your ID {{ participant.code }}</p>', 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $custom = EmailTemplate::query()->where('key', 'custom.schedule_change')->firstOrFail();
        $this->assertFalse($custom->is_system);
        $this->assertTrue($this->admin->can('delete', $custom));
        $this->assertFalse($this->admin->can('delete', $this->template('payment.receipt')));
    }
}
