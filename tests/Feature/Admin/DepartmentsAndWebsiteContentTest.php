<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Filament\Pages\Settings\ManageContent;
use App\Filament\Resources\Departments\Pages\ManageDepartments;
use App\Filament\Resources\EventRegistrations\Pages\ListEventRegistrations;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Speakers\Pages\ManageSpeakers;
use App\Filament\Resources\Sponsors\Pages\ManageSponsors;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Models\User;
use App\Settings\ContentSettings;
use App\Settings\SetupSettings;
use App\Settings\SymposiumSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class DepartmentsAndWebsiteContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);
    }

    private function multiDepartment(bool $on = true): void
    {
        $this->settings(SymposiumSettings::class, ['multi_department' => $on]);
    }

    public function test_departments_screen_only_exists_in_multi_department_mode(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());

        $this->multiDepartment(false);
        $this->get('/admin/departments')->assertForbidden();

        $this->multiDepartment();
        $this->get('/admin/departments')->assertOk();
    }

    public function test_admin_creates_a_department_with_department_admins(): void
    {
        $this->multiDepartment();
        $this->actingAs(User::factory()->admin()->create()->refresh());
        $staff = User::factory()->create();
        $staff->assignRole(Role::DepartmentAdmin->value);

        Livewire::test(ManageDepartments::class)
            ->callAction('create', [
                'name' => 'Information Technology',
                'short_name' => 'it',
                'color' => '#0ea5e9',
                'is_active' => true,
                'users' => [$staff->id],
            ])
            ->assertHasNoActionErrors();

        $department = Department::query()->firstOrFail();
        $this->assertSame('IT', $department->short_name);
        $this->assertSame('it', $department->slug);
        $this->assertTrue($department->users->contains($staff));
    }

    public function test_coordinators_cannot_manage_departments(): void
    {
        $this->multiDepartment();
        $this->actingAs(Coordinator::factory()->create()->user->refresh());

        $this->get('/admin/departments')->assertForbidden();
    }

    public function test_department_admins_only_see_their_departments_events_and_registrations(): void
    {
        $this->multiDepartment();
        [$mine, $other] = Department::factory()->count(2)->create();
        $ownEvent = Event::factory()->create(['department_id' => $mine->id]);
        $foreignEvent = Event::factory()->create(['department_id' => $other->id]);
        $ownRegistration = EventRegistration::factory()->for($ownEvent)->create();
        $foreignRegistration = EventRegistration::factory()->for($foreignEvent)->create();

        $deptAdmin = User::factory()->create();
        $deptAdmin->assignRole(Role::DepartmentAdmin->value);
        $deptAdmin->departments()->attach($mine);
        $this->actingAs($deptAdmin->refresh());

        Livewire::test(ListEvents::class)
            ->assertCanSeeTableRecords([$ownEvent])
            ->assertCanNotSeeTableRecords([$foreignEvent]);

        Livewire::test(ListEventRegistrations::class)
            ->assertCanSeeTableRecords([$ownRegistration])
            ->assertCanNotSeeTableRecords([$foreignRegistration]);

        $this->get("/admin/events/{$foreignEvent->slug}/edit")->assertNotFound();
        $this->get("/admin/events/{$ownEvent->slug}/edit")->assertOk();
    }

    public function test_events_can_be_filtered_by_department(): void
    {
        $this->multiDepartment();
        [$a, $b] = Department::factory()->count(2)->create();
        $eventA = Event::factory()->create(['department_id' => $a->id]);
        $eventB = Event::factory()->create(['department_id' => $b->id]);
        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(ListEvents::class)
            ->filterTable('department', $a->id)
            ->assertCanSeeTableRecords([$eventA])
            ->assertCanNotSeeTableRecords([$eventB]);
    }

    public function test_speakers_and_sponsors_are_managed_by_permission(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user->refresh());
        $this->get('/admin/speakers')->assertForbidden();
        $this->get('/admin/sponsors')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create()->refresh());
        $this->get('/admin/speakers')->assertOk();
        $this->get('/admin/sponsors')->assertOk();

        Livewire::test(ManageSpeakers::class)
            ->callAction('create', ['name' => 'Dr. Meera Iyer', 'designation' => 'Principal Scientist', 'organisation' => 'ISRO', 'is_published' => true])
            ->assertHasNoActionErrors();

        Livewire::test(ManageSponsors::class)
            ->callAction('create', ['name' => 'Acme Labs', 'tier' => 'gold', 'url' => 'https://acme.example', 'is_published' => true])
            ->assertHasNoActionErrors();

        Livewire::test(ManageSponsors::class)
            ->callAction('create', ['name' => 'Bad', 'tier' => 'gold', 'url' => 'javascript:alert(1)'])
            ->assertHasActionErrors(['url']);

        $this->assertSame('ISRO', Speaker::query()->firstOrFail()->organisation);
        $this->assertSame(1, Sponsor::query()->count());
    }

    public function test_home_page_content_saves_section_order_faq_and_seo(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());

        $component = Livewire::test(ManageContent::class);
        $sections = collect($component->get('data.sections'))->values();
        $this->assertCount(count(ManageContent::SECTIONS), $sections);

        $reordered = $sections->sortByDesc(fn (array $s) => $s['key'] === 'faq')->values()
            ->map(fn (array $s) => [...$s, 'enabled' => $s['key'] !== 'sponsors'])
            ->mapWithKeys(fn (array $s, int $i) => ['item'.$i => $s])->all();

        $component
            ->set('data.sections', $reordered)
            ->fillForm([
                'faqs' => [['question' => 'Is there a fee?', 'answer' => '₹250 per participant.']],
                'highlights' => [['value' => '₹50,000', 'label' => 'Prize pool']],
                'seo_title' => 'QUANTA 2K27',
                'seo_description' => 'National level technical symposium.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $content = app(ContentSettings::class);
        $this->assertSame('faq', $content->sections[0]['key']);
        $this->assertNotContains('sponsors', $content->enabledSections());
        $this->assertSame('Is there a fee?', $content->faqs[0]['question']);
        $this->assertSame('Prize pool', $content->highlights[0]['label']);
        $this->assertSame('QUANTA 2K27', $content->seo_title);
    }

    public function test_branding_page_offers_rerunning_setup(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        $this->get('/admin/settings/branding')->assertOk()->assertSee('Re-run setup wizard');
    }
}
