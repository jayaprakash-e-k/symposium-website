<?php

namespace Tests\Feature\Certificates;

use App\Enums\Attendance;
use App\Enums\CertificateType;
use App\Filament\Pages\Results;
use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Filament\Resources\CertificateTemplates\Pages\CreateCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\EditCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\ListCertificateTemplates;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\IssuedCertificates\Pages\ManageIssuedCertificates;
use App\Mail\CertificateMail;
use App\Models\CertificateTemplate;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\IssuedCertificate;
use App\Models\Participant;
use App\Models\User;
use App\Services\Certificates\CertificateIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CertificateAdminTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function templateData(array $overrides = []): array
    {
        return [
            'name' => 'Gold border',
            'type' => CertificateType::Participation->value,
            'orientation' => 'landscape',
            'is_default' => true,
            'is_active' => true,
            'fields' => [
                ['content' => '{{ participant.name }}', 'x_mm' => 20, 'y_mm' => 90, 'width_mm' => 257, 'size_pt' => 28, 'font' => 'serif', 'color' => '#112233', 'align' => 'center', 'bold' => true, 'italic' => false, 'uppercase' => false],
            ],
            'qr' => ['enabled' => true, 'x_mm' => 250, 'y_mm' => 170, 'size_mm' => 26],
            ...$overrides,
        ];
    }

    public function test_admin_creates_a_template_with_a_background_and_previews_it(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateCertificateTemplate::class)
            ->fillForm($this->templateData(['background' => UploadedFile::fake()->image('bg.png', 1200, 850)]))
            ->assertSee('Live preview with sample data')
            ->assertSee('Asha Kumar')
            ->call('create')
            ->assertHasNoFormErrors();

        $template = CertificateTemplate::query()->sole();
        $this->assertSame('#112233', $template->fields[0]['color']);
        $this->assertEquals(90, $template->fields[0]['y_mm']);
        $this->assertTrue($template->qr['enabled']);
        $this->assertNotNull($template->background);
        Storage::disk('public')->assertExists($template->background);

        $this->get(route('certificates.templates.preview', $template))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        Livewire::test(EditCertificateTemplate::class, ['record' => $template->getRouteKey()])->assertOk();
    }

    public function test_template_fields_are_validated(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateCertificateTemplate::class)
            ->fillForm($this->templateData(['fields' => [
                ['content' => '{{ participant.password }}', 'x_mm' => 400, 'y_mm' => -5, 'width_mm' => 50, 'size_pt' => 500, 'font' => 'serif', 'color' => 'red', 'align' => 'center'],
            ]]))
            ->call('create')
            ->assertHasFormErrors();

        $this->assertDatabaseCount('certificate_templates', 0);

        $component = Livewire::test(CreateCertificateTemplate::class)
            ->fillForm($this->templateData(['fields' => [
                ['content' => '{{ participant.password }}', 'x_mm' => 20, 'y_mm' => 20, 'width_mm' => 50, 'size_pt' => 12, 'font' => 'serif', 'color' => '#000000', 'align' => 'center'],
            ]]))
            ->call('create');
        $this->assertStringContainsString('participant.password', collect($component->errors()->all())->implode(' '));
    }

    public function test_template_permissions_and_delete_rules(): void
    {
        $template = CertificateTemplate::factory()->create();

        $coordinator = Coordinator::factory()->create();
        $this->actingAs($coordinator->user->refresh());
        $this->assertFalse(CertificateTemplateResource::canViewAny());
        $this->get(route('certificates.templates.preview', $template))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListCertificateTemplates::class)
            ->assertCanSeeTableRecords([$template])
            ->callTableAction('duplicate', $template);
        $this->assertSame(2, CertificateTemplate::query()->count());

        // A template with issued certificates can't be deleted.
        $registration = EventRegistration::factory()->create();
        $registration->members()->update(['attendance' => Attendance::Present->value]);
        $template->update(['is_default' => true]);
        app(CertificateIssuer::class)->issueParticipation($registration->event);

        Livewire::test(ListCertificateTemplates::class)->assertTableActionHidden('delete', $template);
    }

    public function test_generate_from_the_events_table_and_email(): void
    {
        Mail::fake();
        $event = Event::factory()->create();
        $registration = EventRegistration::factory()->for($event)->create();
        $registration->members()->update(['attendance' => Attendance::Present->value]);
        $event->results()->create(['position' => 1, 'event_registration_id' => $registration->id]);

        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListEvents::class)
            ->callTableAction('generateCertificates', $event, data: ['types' => ['participation', 'winner'], 'email' => true])
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, IssuedCertificate::query()->count());
        Mail::assertQueued(CertificateMail::class, 2);

        // Running again issues nothing new and sends nothing.
        Livewire::test(ListEvents::class)->callTableAction('generateCertificates', $event, data: ['types' => ['participation', 'winner'], 'email' => true]);
        $this->assertSame(2, IssuedCertificate::query()->count());
        Mail::assertQueued(CertificateMail::class, 2);
    }

    public function test_results_page_generates_winner_certificates(): void
    {
        $event = Event::factory()->create();
        $registration = EventRegistration::factory()->for($event)->create();
        $event->results()->create(['position' => 1, 'event_registration_id' => $registration->id]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(Results::class)
            ->callTableAction('generateCertificates', $event, data: ['types' => ['winner'], 'email' => false])
            ->assertHasNoTableActionErrors();

        $this->assertSame(CertificateType::Winner, IssuedCertificate::query()->sole()->type);
    }

    public function test_event_can_pick_its_own_templates(): void
    {
        $event = Event::factory()->create();
        $template = CertificateTemplate::factory()->winner()->create();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ListEvents::class)
            ->callTableAction('certificateTemplates', $event, data: ['winner' => $template->id, 'participation' => null, 'coordinator' => null])
            ->assertHasNoTableActionErrors();

        $this->assertSame($template->id, DB::table('event_certificate_templates')->where(['event_id' => $event->id, 'type' => 'winner'])->value('certificate_template_id'));
    }

    public function test_coordinators_see_and_manage_only_their_events_certificates(): void
    {
        $mine = Event::factory()->create();
        $other = Event::factory()->create();

        foreach ([$mine, $other] as $event) {
            $registration = EventRegistration::factory()->for($event)->create();
            $registration->members()->update(['attendance' => Attendance::Present->value]);
            app(CertificateIssuer::class)->issueParticipation($event);
        }

        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($mine);
        $this->actingAs($coordinator->user->refresh());

        $own = IssuedCertificate::query()->where('event_id', $mine->id)->sole();
        $foreign = IssuedCertificate::query()->where('event_id', $other->id)->sole();

        Livewire::test(ManageIssuedCertificates::class)
            ->assertCanSeeTableRecords([$own])
            ->assertCanNotSeeTableRecords([$foreign])
            ->callTableAction('revoke', $own, data: ['reason' => 'Wrong spelling'])
            ->assertHasNoTableActionErrors();

        $this->assertTrue($own->fresh()->isRevoked());

        Livewire::test(ListEvents::class)
            ->assertTableActionVisible('generateCertificates', $mine);
    }

    public function test_manual_merit_certificates(): void
    {
        $participant = Participant::factory()->create();
        $template = CertificateTemplate::factory()->create(['type' => CertificateType::Merit]);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageIssuedCertificates::class)
            ->callAction('issueManually', data: ['type' => 'merit', 'event_id' => null, 'participants' => [$participant->id], 'template_id' => $template->id, 'email' => false])
            ->assertHasNoActionErrors();

        $certificate = IssuedCertificate::query()->sole();
        $this->assertSame(CertificateType::Merit, $certificate->type);
        $this->assertSame($template->id, $certificate->certificate_template_id);
        $this->assertNull($certificate->event_id);
    }

    public function test_participants_and_unprivileged_staff_cannot_reach_certificates(): void
    {
        $this->actingAs(Participant::factory()->create()->user);
        $this->get(CertificateTemplateResource::getUrl())->assertForbidden();
        $this->get(route('filament.admin.resources.certificates.index'))->assertForbidden();
    }
}
