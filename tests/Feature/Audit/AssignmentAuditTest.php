<?php

namespace Tests\Feature\Audit;

use App\Actions\InviteCoordinator;
use App\Enums\CoordinatorPosition;
use App\Filament\Resources\Coordinators\Pages\EditCoordinator;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\Event;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AssignmentAuditTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return list<array{event: string, subject: int, person: int}>
     */
    private function assignmentLog(string $subjectType = Event::class): array
    {
        return Activity::query()
            ->where('log_name', AuditLogger::LOG_ACCESS)
            ->whereIn('event', ['assigned', 'unassigned'])
            ->where('subject_type', (new $subjectType)->getMorphClass())
            ->orderBy('id')
            ->get()
            ->map(fn (Activity $activity): array => [
                'event' => (string) $activity->event,
                'subject' => (int) $activity->subject_id,
                'person' => (int) ($activity->properties['coordinator_id'] ?? $activity->properties['user_id']),
            ])
            ->all();
    }

    public function test_attach_detach_and_sync_on_the_relationship_are_recorded(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $coordinator = Coordinator::factory()->create();
        [$a, $b] = Event::factory()->count(2)->create();

        $coordinator->events()->attach($a);
        $coordinator->events()->sync([$b->id]);
        $b->coordinators()->detach($coordinator);

        $this->assertSame([
            ['event' => 'assigned', 'subject' => $a->id, 'person' => $coordinator->id],
            ['event' => 'unassigned', 'subject' => $a->id, 'person' => $coordinator->id],
            ['event' => 'assigned', 'subject' => $b->id, 'person' => $coordinator->id],
            ['event' => 'unassigned', 'subject' => $b->id, 'person' => $coordinator->id],
        ], $this->assignmentLog());

        $entry = Activity::query()->where('event', 'assigned')->firstOrFail();
        $this->assertSame($admin->id, (int) $entry->causer_id);
        $this->assertSame($coordinator->user->name, $entry->properties['coordinator']);
    }

    public function test_deleting_an_event_coordinator_or_department_records_the_removed_assignments(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        [$coordinator, $other] = Coordinator::factory()->count(2)->create();
        [$event, $kept] = Event::factory()->count(2)->create();
        $coordinator->events()->attach([$event->id, $kept->id]);
        $other->events()->attach($kept);
        Activity::query()->delete();

        $event->delete();
        $other->delete();

        $this->assertSame([
            ['event' => 'unassigned', 'subject' => $event->id, 'person' => $coordinator->id],
            ['event' => 'unassigned', 'subject' => $kept->id, 'person' => $other->id],
        ], $this->assignmentLog());

        $department = Department::factory()->create();
        $staff = User::factory()->create();
        $department->users()->attach($staff);
        Activity::query()->delete();

        $department->delete();

        $this->assertSame([
            ['event' => 'unassigned', 'subject' => $department->id, 'person' => $staff->id],
        ], $this->assignmentLog(Department::class));
    }

    public function test_assigning_coordinators_on_the_event_form_is_recorded(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $event = Event::factory()->create();
        [$keep, $remove, $add] = Coordinator::factory()->count(3)->create();
        $event->coordinators()->attach([$keep->id, $remove->id]);
        Activity::query()->delete();

        Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
            ->fillForm(['coordinators' => [$keep->id, $add->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([
            ['event' => 'unassigned', 'subject' => $event->id, 'person' => $remove->id],
            ['event' => 'assigned', 'subject' => $event->id, 'person' => $add->id],
        ], $this->assignmentLog());
    }

    public function test_assigning_events_on_the_coordinator_form_is_recorded(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $coordinator = Coordinator::factory()->create();
        $event = Event::factory()->create();

        Livewire::test(EditCoordinator::class, ['record' => $coordinator->getRouteKey()])
            ->fillForm(['events' => [$event->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([['event' => 'assigned', 'subject' => $event->id, 'person' => $coordinator->id]], $this->assignmentLog());
    }

    public function test_inviting_a_coordinator_records_their_event_assignments(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());
        $event = Event::factory()->create();

        $coordinator = app(InviteCoordinator::class)->handle([
            'name' => 'New Coordinator', 'email' => 'new.coord@example.com', 'position' => CoordinatorPosition::Student, 'events' => [$event->id],
        ]);

        $this->assertSame([['event' => 'assigned', 'subject' => $event->id, 'person' => $coordinator->id]], $this->assignmentLog());
    }

    public function test_department_admin_assignments_are_recorded(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $department = Department::factory()->create();
        $staff = User::factory()->create();

        $department->users()->attach($staff);
        $staff->departments()->detach($department);

        $this->assertSame([
            ['event' => 'assigned', 'subject' => $department->id, 'person' => $staff->id],
            ['event' => 'unassigned', 'subject' => $department->id, 'person' => $staff->id],
        ], $this->assignmentLog(Department::class));
    }
}
