<?php

namespace App\Filament\Pages;

use App\Models\Event;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Settings\BrandingSettings;
use App\Settings\RegistrationSettings;
use App\Support\CurrentUser;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Printable QR codes for on-spot self-registration: one for the venue and one per event.
 */
class QrCodes extends Page
{
    protected string $view = 'filament.pages.qr-codes';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedViewfinderCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Symposium';

    protected static ?int $navigationSort = 90;

    protected static ?string $navigationLabel = 'QR codes';

    protected static ?string $title = 'QR codes';

    protected static ?string $slug = 'qr-codes';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('qr.manage');
    }

    public function getSubheading(): ?string
    {
        return 'Print these at the venue. Walk-in students scan them to register on their phones.';
    }

    public function venueUrl(): string
    {
        return route('onspot.create');
    }

    public function eventUrl(Event $event): string
    {
        return route('onspot.create', ['event' => $event->slug]);
    }

    #[Computed]
    public function selfRegistrationEnabled(): bool
    {
        return app(RegistrationSettings::class)->onspot_self_registration;
    }

    /**
     * @return Collection<int, Event>
     */
    #[Computed]
    public function events(): Collection
    {
        $ids = CurrentUser::get()->managedEventIds();

        return Event::query()->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->ordered()->get();
    }

    public function previewSvg(string $url): string
    {
        return app(QrCodeService::class)->svg($url, 220, $this->brandColor());
    }

    public function download(string $format, ?int $eventId = null): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        abort_unless(in_array($format, ['png', 'svg', 'poster'], true), 404);

        $event = null;

        if ($eventId !== null) {
            $event = Event::query()->findOrFail($eventId);
            abort_unless(CurrentUser::get()->canManageEvent($event), 403);
        }

        $url = $event ? $this->eventUrl($event) : $this->venueUrl();
        $name = 'qr-'.($event ? $event->slug : 'venue-registration');
        $qr = app(QrCodeService::class);

        return match ($format) {
            'png' => response()->streamDownload(fn () => print ($qr->png($url, 1000, $this->brandColor())), $name.'.png', ['Content-Type' => 'image/png']),
            'svg' => response()->streamDownload(fn () => print ($qr->svg($url, 1000, $this->brandColor())), $name.'.svg', ['Content-Type' => 'image/svg+xml']),
            'poster' => response()->streamDownload(
                fn () => print (app(PdfService::class)->qrPoster($url, $event->name ?? 'On-spot registration', $event?->starts_at?->format('D j M, g:i A').($event?->venue ? ' · '.$event->venue : ''))->output()),
                Str::slug($name).'-poster.pdf',
                ['Content-Type' => 'application/pdf'],
            ),
        };
    }

    private function brandColor(): string
    {
        return app(BrandingSettings::class)->primary_color;
    }
}
