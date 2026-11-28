<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Exports\ExportFormat;
use App\Filament\Pages\Reports\FinancialSummary;
use App\Filament\Pages\Reports\RegistrationSummary;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\Feedback;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\User;
use App\Services\Reports\FinancialReport;
use App\Services\Reports\OverviewReport;
use App\Services\Reports\ReportCache;
use App\Services\Reports\ReportExporter;
use App\Services\Reports\ReportScope;
use App\Services\Reports\ResultsReport;
use App\Services\Reports\TrendReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const SLUGS = ['overview', 'trend', 'participants', 'financial', 'attendance', 'papers', 'feedback', 'results'];

    private function registrations(Event $event, int $count): void
    {
        EventRegistration::factory()->count($count)->for($event)->create();
    }

    public function test_admin_can_open_every_report(): void
    {
        $event = Event::factory()->papers()->create(['name' => 'Robo Race', 'starts_at' => now()->subDay()]);
        $this->registrations($event, 2);
        $admin = User::factory()->admin()->create()->refresh();
        $registration = EventRegistration::query()->firstOrFail();
        $registration->members()->update(['attendance' => 'present']);
        $registration->leader->forceFill(['checked_in_at' => now(), 'checked_in_by' => $admin->id])->save();
        Feedback::query()->create(['event_id' => $event->id, 'participant_id' => $registration->leader_id, 'rating' => 5, 'comments' => 'Brilliant event']);
        PaperSubmission::query()->create(['event_registration_id' => $registration->id, 'event_id' => $event->id, 'title' => 'Edge AI', 'abstract' => 'x', 'status' => 'selected'])
            ->forceFill(['reviewed_by' => $admin->id, 'reviewed_at' => now()->addHours(5)])->save();
        EventResult::query()->create(['event_id' => $event->id, 'position' => 1, 'event_registration_id' => $registration->id]);
        $payment = new Payment(['participant_id' => $registration->leader_id, 'purpose' => PaymentPurpose::EventFee, 'amount' => 15000, 'currency' => 'INR', 'method' => PaymentMethod::Razorpay]);
        $payment->payable()->associate($registration);
        $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();

        $this->actingAs($admin);

        foreach (self::SLUGS as $slug) {
            $this->get('/admin/reports/'.$slug)->assertOk();
        }

        $this->get('/admin/reports/overview')->assertSee('Robo Race');
        $this->get('/admin/reports/feedback')->assertSee('Brilliant event');
        $this->get('/admin/reports/papers')->assertSee('Robo Race')->assertDontSee('Nothing to chart');
        $this->get('/admin/reports/results')->assertSee('First place');
        $this->get('/admin/reports/financial')->assertSee('₹150');
        $this->get('/admin/reports/attendance')->assertSee('Check-ins by staff member');
    }

    public function test_reports_require_the_reports_permissions(): void
    {
        $role = Role::create(['name' => 'desk', 'guard_name' => 'web']);
        $role->givePermissionTo('panel.access');
        $desk = User::factory()->create();
        $desk->assignRole($role);

        $this->actingAs($desk->refresh());
        $this->get('/admin/reports/overview')->assertForbidden();

        // Event coordinators may view reports but not financial ones.
        $this->actingAs(Coordinator::factory()->create()->user->refresh());
        $this->get('/admin/reports/overview')->assertOk();
        $this->get('/admin/reports/financial')->assertForbidden();
    }

    public function test_scoped_coordinator_only_sees_their_events(): void
    {
        $mine = Event::factory()->create(['name' => 'My Event']);
        $other = Event::factory()->create(['name' => 'Someone Else Event']);
        $this->registrations($mine, 2);
        $this->registrations($other, 3);

        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($mine);
        $user = $coordinator->user->refresh();

        $data = app(OverviewReport::class)->build(new ReportScope($user));
        $this->assertSame('2', $data['stats'][1]['value'], 'teams');
        $this->assertSame(['My Event'], array_column($data['tables'][0]['rows'], 0));

        // An event filter outside their scope does not widen it.
        $filtered = app(OverviewReport::class)->build(new ReportScope($user, ['event' => $other->id]));
        $this->assertSame('0', $filtered['stats'][1]['value']);

        $this->actingAs($user);
        $this->get('/admin/reports/overview')->assertOk()->assertSee('My Event')->assertDontSee('Someone Else Event');

        $admin = app(OverviewReport::class)->build(new ReportScope(User::factory()->admin()->create()->refresh()));
        $this->assertSame('5', $admin['stats'][1]['value']);
    }

    public function test_trend_counts_daily_signups(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        Participant::factory()->count(3)->create();
        Participant::factory()->create(['created_at' => now()->subDays(2)]);

        $data = app(TrendReport::class)->build(new ReportScope(User::factory()->admin()->create()->refresh(), ['from' => now()->subDays(6)->toDateString(), 'until' => now()->toDateString()]));

        $this->assertSame('4', $data['stats'][0]['value']);
        $this->assertSame(7, count($data['charts'][0]['labels']));
        $this->assertSame(3, end($data['charts'][0]['series'][0]['values']));
    }

    public function test_financial_totals(): void
    {
        $participant = Participant::factory()->create();
        foreach ([[20000, PaymentMethod::Razorpay], [20000, PaymentMethod::Onspot]] as [$amount, $method]) {
            $payment = new Payment(['participant_id' => $participant->id, 'purpose' => PaymentPurpose::RegistrationFee, 'amount' => $amount, 'currency' => 'INR', 'method' => $method]);
            $payment->payable()->associate($participant);
            $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => now()])->save();
        }
        $failed = new Payment(['participant_id' => $participant->id, 'purpose' => PaymentPurpose::RegistrationFee, 'amount' => 20000, 'currency' => 'INR', 'method' => PaymentMethod::Razorpay]);
        $failed->payable()->associate($participant);
        $failed->forceFill(['status' => PaymentStatus::Failed])->save();

        $data = app(FinancialReport::class)->build(new ReportScope(User::factory()->admin()->create()->refresh()));

        $this->assertSame('₹400', $data['stats'][0]['value']);
        $this->assertSame('1', $data['stats'][3]['value']);
    }

    public function test_leaderboard_awards_points_per_position(): void
    {
        $event = Event::factory()->create();
        $first = EventRegistration::factory()->for($event)->create();
        $second = EventRegistration::factory()->for($event)->create();
        $first->leader->update(['college' => 'Alpha College']);
        $second->leader->update(['college' => 'Beta College']);
        EventResult::query()->create(['event_id' => $event->id, 'position' => 1, 'event_registration_id' => $first->id]);
        EventResult::query()->create(['event_id' => $event->id, 'position' => 2, 'event_registration_id' => $second->id]);

        $board = app(ResultsReport::class)->build(new ReportScope(User::factory()->admin()->create()->refresh()))['tables'][0]['rows'];

        $this->assertSame([1, 'Alpha College', ResultsReport::POINTS[1]], array_slice($board[0], 0, 3));
        $this->assertSame([2, 'Beta College', ResultsReport::POINTS[2]], array_slice($board[1], 0, 3));
    }

    public function test_csv_export_is_formula_safe_with_correct_totals(): void
    {
        $event = Event::factory()->create(['name' => '=HYPERLINK("http://evil")']);
        $this->registrations($event, 3);
        $admin = User::factory()->admin()->create()->refresh();
        $scope = new ReportScope($admin);
        $report = app(OverviewReport::class);

        $csv = Excel::raw(app(ReportExporter::class)->workbook($report, $scope, $report->build($scope), ExportFormat::Csv), ExcelWriter::CSV);

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
        $this->assertStringNotContainsString('"=HYPERLINK', $csv);
        $this->assertMatchesRegularExpression('/"\'=HYPERLINK\(""http:\/\/evil""\)",[^,]*,[^,]*,"?3"?,"?3"?,"?3"?,"?0"?/', $csv);
    }

    public function test_pdf_export_renders(): void
    {
        $this->registrations(Event::factory()->create(), 1);
        $scope = new ReportScope(User::factory()->admin()->create()->refresh());
        $report = app(OverviewReport::class);

        $this->assertStringStartsWith('%PDF', app(ReportExporter::class)->pdfString($report, $scope, $report->build($scope)));
    }

    public function test_export_actions_download_and_are_gated(): void
    {
        $this->registrations(Event::factory()->create(), 1);

        $this->actingAs(User::factory()->admin()->create()->refresh());
        Livewire::test(RegistrationSummary::class)->callAction('exportSpreadsheet')->assertFileDownloaded();
        Livewire::test(FinancialSummary::class)->callAction('exportPdf')->assertFileDownloaded();

        $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
        $role->givePermissionTo(['panel.access', 'reports.view']);
        $viewer = User::factory()->create();
        $viewer->assignRole($role);

        $this->actingAs($viewer->refresh());
        Livewire::test(RegistrationSummary::class)->assertActionHidden('exportSpreadsheet');
    }

    public function test_pdf_includes_line_and_bar_charts(): void
    {
        $event = Event::factory()->create(['name' => 'Robo Race']);
        $this->registrations($event, 2);
        $registration = EventRegistration::query()->firstOrFail();
        EventResult::query()->create(['event_id' => $event->id, 'position' => 1, 'event_registration_id' => $registration->id]);
        $scope = new ReportScope(User::factory()->admin()->create()->refresh());
        $exporter = app(ReportExporter::class);

        $trend = app(TrendReport::class);
        $html = $exporter->pdfHtml($trend, $scope, $trend->build($scope));
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        preg_match('/data:image\/svg\+xml;base64,([^"]+)/', $html, $m);
        $this->assertStringContainsString('<polyline', base64_decode($m[1]));

        $results = app(ResultsReport::class);
        $html = $exporter->pdfHtml($results, $scope, $results->build($scope));
        $this->assertStringContainsString('Top colleges by points', $html);
        $this->assertStringContainsString('class="bar-fill"', $html);

        $this->assertStringStartsWith('%PDF', $exporter->pdfString($trend, $scope, $trend->build($scope)));
    }

    public function test_reports_are_cached_until_the_data_changes(): void
    {
        $event = Event::factory()->create();
        $this->registrations($event, 1);
        $scope = new ReportScope(User::factory()->admin()->create()->refresh());
        $cache = app(ReportCache::class);
        $report = app(OverviewReport::class);

        $first = $cache->get($report, $scope);
        $this->assertFalse($first['cached']);
        $this->assertTrue($cache->get($report, $scope)['cached']);
        $this->assertSame($first['data'], $cache->get($report, $scope)['data']);

        $this->registrations($event, 1);
        $after = $cache->get($report, $scope);
        $this->assertFalse($after['cached'], 'a new registration changes the data version');
        $this->assertNotSame($first['data'], $after['data']);

        $this->assertFalse($cache->get($report, $scope, fresh: true)['cached']);
    }

    public function test_cache_keys_are_separated_by_scope_and_filters(): void
    {
        $mine = Event::factory()->create();
        $coordinator = Coordinator::factory()->create();
        $coordinator->events()->attach($mine);
        $admin = User::factory()->admin()->create()->refresh();
        $cache = app(ReportCache::class);
        $report = app(OverviewReport::class);

        $keys = [
            $cache->key($report, new ReportScope($admin)),
            $cache->key($report, new ReportScope($coordinator->user->refresh())),
            $cache->key($report, new ReportScope($admin, ['event' => $mine->id])),
            $cache->key($report, new ReportScope($admin, ['from' => '2026-11-01'])),
            $cache->key(app(TrendReport::class), new ReportScope($admin)),
        ];

        $this->assertCount(5, array_unique($keys));
    }

    public function test_refresh_action_rebuilds_and_page_shows_generated_time(): void
    {
        $this->registrations(Event::factory()->create(), 1);
        $this->actingAs(User::factory()->admin()->create()->refresh());

        Livewire::test(RegistrationSummary::class)->assertSee('Generated');

        $component = Livewire::test(RegistrationSummary::class);
        $this->assertTrue($component->instance()->result['cached']);

        $component->callAction('refresh')->assertNotified('Report refreshed');
        $this->assertFalse($component->instance()->result['cached']);
    }
}
