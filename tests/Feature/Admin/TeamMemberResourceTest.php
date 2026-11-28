<?php

namespace Tests\Feature\Admin;

use App\Enums\TeamGroup;
use App\Filament\Resources\TeamMembers\Pages\ManageTeamMembers;
use App\Models\Coordinator;
use App\Models\Participant;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TeamMemberResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_team_page_screen_requires_the_team_permission(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user->refresh());
        $this->get('/admin/team-members')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create()->refresh());
        $this->get('/admin/team-members')->assertOk();
    }

    public function test_admin_adds_a_member_and_rejects_unsafe_links(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(ManageTeamMembers::class)
            ->callAction('create', ['name' => 'Priya Raman', 'role' => 'Design lead', 'group' => TeamGroup::Organising->value, 'linkedin_url' => 'https://linkedin.com/in/priya', 'is_published' => true])
            ->assertHasNoActionErrors();

        Livewire::test(ManageTeamMembers::class)
            ->callAction('create', ['name' => 'Bad Link', 'group' => TeamGroup::Volunteers->value, 'github_url' => 'javascript:alert(1)'])
            ->assertHasActionErrors(['github_url']);

        $this->assertSame('Design lead', TeamMember::query()->sole()->role);
    }

    public function test_import_coordinators_creates_linked_members_once(): void
    {
        $admin = User::factory()->admin()->create()->refresh();
        $faculty = Coordinator::factory()->overall()->create();
        $student = Coordinator::factory()->create();
        $participant = Participant::factory()->create();
        $this->actingAs($admin);

        $candidates = ManageTeamMembers::importCandidates()->pluck('id');
        $this->assertTrue($candidates->contains($faculty->user_id));
        $this->assertFalse($candidates->contains($participant->user_id), 'participants are never offered');

        Livewire::test(ManageTeamMembers::class)
            ->callAction('importCoordinators', ['users' => [$participant->user_id]])
            ->assertHasActionErrors(['users.0']);

        Livewire::test(ManageTeamMembers::class)
            ->callAction('importCoordinators', ['users' => [$faculty->user_id, $student->user_id]])
            ->assertHasNoActionErrors()
            ->assertNotified('Imported 2 people');

        $this->assertSame(0, ManageTeamMembers::import([$participant->user_id]), 'participants are ignored even if posted');

        $this->assertSame(2, TeamMember::query()->count());
        $this->assertSame(TeamGroup::FacultyAdvisors, TeamMember::query()->where('user_id', $faculty->user_id)->sole()->group);
        $this->assertSame(TeamGroup::StudentCoordinators, TeamMember::query()->where('user_id', $student->user_id)->sole()->group);
        $this->assertSame($faculty->user->email, TeamMember::query()->where('user_id', $faculty->user_id)->sole()->email);

        // Second run imports nobody: already linked.
        $this->assertSame(0, ManageTeamMembers::import([$faculty->user_id, $student->user_id]));
        $this->assertFalse(ManageTeamMembers::importCandidates()->pluck('id')->contains($faculty->user_id));
        $this->assertSame(2, TeamMember::query()->count());
    }

    public function test_import_can_force_a_section(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());
        $coordinator = Coordinator::factory()->create();

        $this->assertSame(1, ManageTeamMembers::import([$coordinator->user_id], TeamGroup::Volunteers));
        $this->assertSame(TeamGroup::Volunteers, TeamMember::query()->sole()->group);
    }

    public function test_members_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());
        [$a, $b] = TeamMember::factory()->count(2)->create(['group' => TeamGroup::Organising]);

        Livewire::test(ManageTeamMembers::class)
            ->call('reorderTable', [(string) $b->id, (string) $a->id])
            ->assertHasNoErrors();

        $this->assertLessThan($a->fresh()->sort_order, $b->fresh()->sort_order);
    }
}
