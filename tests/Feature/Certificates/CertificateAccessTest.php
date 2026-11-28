<?php

namespace Tests\Feature\Certificates;

use App\Enums\Attendance;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\IssuedCertificate;
use App\Models\User;
use App\Services\Certificates\CertificateIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class CertificateAccessTest extends TestCase
{
    use RefreshDatabase;

    private function issued(?Event $event = null): IssuedCertificate
    {
        $registration = EventRegistration::factory()->for($event ?? Event::factory()->create(['name' => 'Code Relay']))->create();
        $registration->members()->update(['attendance' => Attendance::Present->value]);
        app(CertificateIssuer::class)->issueParticipation($registration->event);

        return IssuedCertificate::query()->where('participant_id', $registration->leader_id)->sole();
    }

    public function test_verification_page_shows_valid_revoked_and_unknown(): void
    {
        $certificate = $this->issued();

        $this->get(route('certificates.verify', $certificate->code))
            ->assertOk()
            ->assertSee('Valid certificate')
            ->assertSee($certificate->recipient_name)
            ->assertSee('Code Relay')
            ->assertDontSee($certificate->recipient_email)
            ->assertSee('noindex', false);

        // Codes are accepted without dashes and in lower case.
        $this->get('/certificates/verify?code='.strtolower(str_replace('-', '', $certificate->code)))
            ->assertRedirect(route('certificates.verify', $certificate->code));

        app(CertificateIssuer::class)->revoke($certificate, 'Mistake');
        $this->get(route('certificates.verify', $certificate->code))->assertOk()->assertSee('no longer valid')->assertDontSee('Mistake');

        $this->get(route('certificates.verify', 'AAAA-BBBB-CCCC-DDDD'))->assertOk()->assertSee('No certificate matches');
        $this->get(route('certificates.verify', 'nonsense'))->assertOk()->assertSee('No certificate matches');
    }

    public function test_verification_is_throttled(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/certificates/verify/AAAA-BBBB-CCCC-DDDD')->assertOk();
        }

        $this->get('/certificates/verify/AAAA-BBBB-CCCC-DDDD')->assertTooManyRequests();
    }

    public function test_participants_download_only_their_own_valid_certificates(): void
    {
        $mine = $this->issued();
        $theirs = $this->issued();
        $owner = $mine->participant->user;

        $this->actingAs($owner)->get(route('participant.certificates'))->assertOk()->assertSee('Code Relay')->assertSee($mine->code)->assertDontSee($theirs->code);
        $this->actingAs($owner)->get(route('dashboard'))->assertOk()->assertSee('1 certificate ready to download');

        $this->actingAs($owner)->get(route('certificates.download', $mine))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($owner)->get(route('certificates.download', $theirs))->assertForbidden();

        app(CertificateIssuer::class)->revoke($mine, 'Mistake');
        $this->actingAs($owner)->get(route('certificates.download', $mine))->assertForbidden();
        $this->get(route('participant.certificates'))->assertDontSee($mine->code);
    }

    public function test_staff_download_is_scoped_to_managed_events(): void
    {
        $mine = $this->issued();
        $other = $this->issued();
        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($mine->event_id);
        $user = $coordinator->user->refresh();

        $this->actingAs($user)->get(route('certificates.download', $mine))->assertOk();
        $this->actingAs($user)->get(route('certificates.download', $other))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('certificates.download', $other))->assertOk();
        $this->get(route('certificates.download', $other))->assertOk();

        auth()->logout();
        $this->get(route('certificates.download', $other))->assertRedirect(route('login'));
    }

    public function test_zip_archive_contains_every_valid_certificate_of_the_event(): void
    {
        $event = Event::factory()->create(['name' => 'Code Relay']);
        $first = $this->issued($event);
        $this->issued($event);
        $this->issued($event);
        app(CertificateIssuer::class)->revoke($first, 'Mistake');
        $outsider = $this->issued();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('certificates.archive', ['event' => $event->id]));
        $response->assertOk()->assertDownload('code-relay-certificates.zip');

        $zip = new ZipArchive;
        $zip->open($response->baseResponse->getFile()->getPathname());
        $this->assertSame(2, $zip->numFiles);
        $this->assertStringStartsWith('%PDF', $zip->getFromIndex(0));
        $zip->close();

        $coordinator = Coordinator::factory()->create();
        $this->actingAs($coordinator->user->refresh())->get(route('certificates.archive', ['event' => $event->id]))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->get(route('certificates.archive', ['event' => $outsider->event_id, 'type' => 'winner']))->assertNotFound();
    }
}
