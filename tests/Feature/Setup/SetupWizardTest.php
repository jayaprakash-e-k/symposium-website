<?php

namespace Tests\Feature\Setup;

use App\Filament\Pages\Setup;
use App\Models\Coordinator;
use App\Models\Department;
use App\Models\User;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Settings\SetupSettings;
use App\Settings\SymposiumSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->settings(SetupSettings::class, ['completed_at' => null, 'completed_by' => null]);
    }

    /**
     * @return array<string, mixed>
     */
    private function wizardData(bool $multiDepartment = true): array
    {
        return [
            'branding' => [
                'college_name' => 'Example Institute of Technology',
                'college_short_name' => 'EIT',
                'college_tagline' => 'An Autonomous Institution',
                'primary_color' => '#0f766e',
                'secondary_color' => '#111827',
                'accent_color' => '#f97316',
            ],
            'symposium' => [
                'name' => 'QUANTA',
                'edition' => '2K27',
                'tagline' => 'Where ideas compete',
                'venue' => 'Main Auditorium',
                'participant_code_prefix' => 'qnt',
                'starts_at' => '2027-02-10 09:00:00',
                'ends_at' => '2027-02-10 17:00:00',
                'multi_department' => $multiDepartment,
            ],
            'departments' => [
                ['name' => 'Computer Science and Engineering', 'short_name' => 'cse', 'color' => '#2563eb'],
                ['name' => 'Mechanical Engineering', 'short_name' => 'MECH', 'color' => '#dc2626'],
            ],
            'schedule' => [
                'registration_opens_at' => '2027-01-01 09:00:00',
                'registration_closes_at' => '2027-02-05 23:59:00',
            ],
            'registration' => [
                'registration_enabled' => true,
                'mode' => 'online',
                'registration_fee' => 250,
                'require_fee_before_event_registration' => false,
                'onspot_self_registration' => true,
            ],
            'payments' => ['online_payments_enabled' => false],
            'contact' => [
                'email' => 'quanta@example.com',
                'phone' => '9876543210',
                'faculty_coordinators' => [['name' => 'Dr. A. Rao', 'phone' => '9876500000', 'role' => 'Convenor']],
                'student_coordinators' => [],
                'social_links' => [],
            ],
        ];
    }

    public function test_admins_are_sent_to_the_wizard_until_setup_is_complete(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        $this->get('/admin')->assertRedirect(Setup::getUrl());
        $this->get('/admin/events')->assertRedirect(Setup::getUrl());
        $this->get('/admin/setup')->assertOk()->assertSee('Set up your symposium');
    }

    public function test_staff_who_cannot_run_setup_see_the_pending_page(): void
    {
        $this->actingAs(Coordinator::factory()->create()->user->refresh());

        $this->get('/admin')->assertRedirect('/admin/setup-pending');
        $this->get('/admin/setup-pending')->assertOk()->assertSee('The symposium is being set up');
        $this->get('/admin/setup')->assertForbidden();
    }

    public function test_completing_the_wizard_saves_settings_creates_departments_and_unlocks_the_panel(): void
    {
        $admin = User::factory()->superAdmin()->create()->refresh();
        $this->actingAs($admin);

        Livewire::test(Setup::class)
            ->fillForm($this->wizardData())
            ->call('complete')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertTrue(app(SetupSettings::class)->isComplete());
        $this->assertSame($admin->id, app(SetupSettings::class)->completed_by);
        $this->assertSame('Example Institute of Technology', app(BrandingSettings::class)->college_name);
        $this->assertSame('#0f766e', app(BrandingSettings::class)->primary_color);

        $symposium = app(SymposiumSettings::class);
        $this->assertSame('QUANTA', $symposium->name);
        $this->assertSame('QNT', $symposium->participant_code_prefix);
        $this->assertTrue($symposium->multi_department);
        $this->assertTrue($symposium->starts_at->equalTo(CarbonImmutable::parse('2027-02-10 09:00:00')));

        $this->assertSame(25000, app(RegistrationSettings::class)->registration_fee);
        $this->assertTrue(app(RegistrationSettings::class)->onspot_self_registration);
        $this->assertNotNull(app(ScheduleSettings::class)->registration_closes_at);
        $this->assertSame('Dr. A. Rao', app(ContactSettings::class)->faculty_coordinators[0]['name']);

        $this->assertEqualsCanonicalizing(['CSE', 'MECH'], Department::query()->pluck('short_name')->all());

        $this->get('/admin')->assertOk();
    }

    public function test_wizard_validates_required_fields(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        $data = $this->wizardData(false);
        $data['branding']['college_name'] = '';
        $data['symposium']['participant_code_prefix'] = 'TOO-LONG-1';

        Livewire::test(Setup::class)
            ->fillForm($data)
            ->call('complete')
            ->assertHasFormErrors(['branding.college_name', 'symposium.participant_code_prefix']);

        $this->assertFalse(app(SetupSettings::class)->isComplete());
    }

    public function test_departments_are_not_created_for_a_single_department_symposium(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        Livewire::test(Setup::class)
            ->fillForm($this->wizardData(false))
            ->call('complete')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('departments', 0);
        $this->assertFalse(app(SymposiumSettings::class)->multi_department);
    }

    public function test_wizard_can_be_rerun_and_is_prefilled(): void
    {
        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);
        $this->settings(SymposiumSettings::class, ['name' => 'PREVIOUS']);
        $this->actingAs(User::factory()->superAdmin()->create()->refresh());

        $this->get('/admin')->assertOk();

        Livewire::test(Setup::class)->assertFormSet(['symposium.name' => 'PREVIOUS']);
    }
}
