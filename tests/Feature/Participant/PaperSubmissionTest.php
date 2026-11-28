<?php

namespace Tests\Feature\Participant;

use App\Enums\PaperStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Settings\ScheduleSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaperSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function paperRegistration(): EventRegistration
    {
        return EventRegistration::factory()->for(Event::factory()->papers()->team(1, 3))->create();
    }

    private function submit(EventRegistration $registration, array $overrides = []): TestResponse
    {
        return $this->actingAs($registration->leader->user)->put(route('papers.update', $registration), [
            'title' => 'Edge AI for crop disease detection',
            'abstract' => str_repeat('A lightweight CNN identifies leaf diseases offline. ', 3),
            'file' => UploadedFile::fake()->create('paper.pdf', 500, 'application/pdf'),
            ...$overrides,
        ]);
    }

    public function test_leader_uploads_a_paper_to_private_storage(): void
    {
        Storage::fake('local');
        $registration = $this->paperRegistration();

        $this->submit($registration)->assertRedirect(route('papers.edit', $registration));

        $paper = $registration->paperSubmission()->firstOrFail();
        $this->assertSame(PaperStatus::Pending, $paper->status);
        Storage::disk('local')->assertExists($paper->file_path);
        $this->assertStringNotContainsString($registration->leader->code, $paper->file_path, 'file names must not be guessable');
    }

    public function test_disallowed_file_types_are_rejected(): void
    {
        Storage::fake('local');
        $registration = $this->paperRegistration();

        $this->submit($registration, ['file' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])->assertSessionHasErrors('file');
        $this->submit($registration, ['file' => UploadedFile::fake()->create('big.pdf', 11 * 1024, 'application/pdf')])->assertSessionHasErrors('file');
    }

    public function test_only_team_members_can_download_and_only_leader_can_submit(): void
    {
        Storage::fake('local');
        $registration = $this->paperRegistration();
        $member = Participant::factory()->create();
        $registration->members()->create(['event_id' => $registration->event_id, 'participant_id' => $member->id]);
        $this->submit($registration);
        $paper = $registration->paperSubmission()->firstOrFail();

        $this->actingAs($member->user)->get(route('papers.download', $paper))->assertOk();
        $this->actingAs(Participant::factory()->create()->user)->get(route('papers.download', $paper))->assertForbidden();
        Auth::logout();
        $this->get(route('papers.download', $paper))->assertRedirect(route('login'));

        $this->actingAs($member->user)->put(route('papers.update', $registration), ['title' => 'Hijack', 'abstract' => str_repeat('x', 60)])->assertForbidden();
    }

    public function test_submissions_close_after_the_deadline_and_after_review(): void
    {
        Storage::fake('local');
        $registration = $this->paperRegistration();
        $this->submit($registration);

        $registration->paperSubmission->update(['status' => PaperStatus::Selected]);
        $this->submit($registration->fresh(), ['title' => 'Changed after review'])->assertForbidden();

        $this->settings(ScheduleSettings::class, ['paper_submission_deadline' => CarbonImmutable::now()->subMinute()]);
        $this->submit($this->paperRegistration())->assertSessionHasErrors('general');
    }
}
