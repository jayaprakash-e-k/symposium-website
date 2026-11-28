<?php

namespace Tests\Feature\CheckIn;

use App\Filament\Pages\QrCodes;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\User;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QrCodesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);
    }

    public function test_qr_service_outputs_valid_svg_png_and_data_uris(): void
    {
        $qr = app(QrCodeService::class);

        $this->assertStringStartsWith('<svg', ltrim($qr->svg('https://example.test/on-spot')));
        $this->assertSame("\x89PNG", substr($qr->png('https://example.test/on-spot', 300, '#4f46e5'), 0, 4));
        $this->assertStringStartsWith('data:image/png;base64,', $qr->pngDataUri('x'));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qr->svgDataUri('x'));
        // Invalid / light colours fall back to black instead of breaking scanning.
        $this->assertSame("\x89PNG", substr($qr->png('x', 200, 'red;}'), 0, 4));
    }

    public function test_qr_center_requires_the_qr_permission(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(QrCodes::getUrl())->assertOk()->assertSee('Venue registration');
        $this->actingAs(Coordinator::factory()->create()->user)->get(QrCodes::getUrl())->assertForbidden();
    }

    public function test_event_list_and_downloads_are_scoped_to_managed_events(): void
    {
        $role = Role::create(['name' => 'qr-volunteer', 'guard_name' => 'web']);
        $role->givePermissionTo(['panel.access', 'qr.manage']);
        $coordinator = Coordinator::factory()->create();
        $coordinator->user->syncRoles([$role]);
        $mine = Event::factory()->create(['name' => 'Robo Race']);
        $other = Event::factory()->create(['name' => 'Secret Hackathon']);
        $coordinator->events()->attach($mine);

        $this->actingAs($coordinator->user);

        Livewire::test(QrCodes::class)
            ->assertSee('Robo Race')
            ->assertDontSee('Secret Hackathon')
            ->call('download', 'png', $mine->id)->assertFileDownloaded('qr-'.$mine->slug.'.png')
            ->call('download', 'png', $other->id)->assertForbidden();
    }

    public function test_venue_poster_and_svg_download(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(QrCodes::class)
            ->call('download', 'poster')->assertFileDownloaded('qr-venue-registration-poster.pdf')
            ->call('download', 'svg')->assertFileDownloaded('qr-venue-registration.svg');
    }

    public function test_poster_pdf_renders(): void
    {
        $pdf = app(PdfService::class)->qrPoster(route('onspot.create'), 'On-spot registration')->output();

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('/Subtype /Image', $pdf, 'QR image must be embedded');
    }
}
