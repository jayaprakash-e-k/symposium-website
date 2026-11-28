<?php

namespace App\Services\Poster;

use App\Models\Event;
use App\Services\QrCodeService;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\ContentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Settings\SymposiumSettings;
use App\Support\Branding;
use App\Support\FormData;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Everything the generated poster shows, resolved from Settings and published events.
 */
class PosterData
{
    public const WIDTH = 1080;

    public const HEIGHT = 1350;

    public const MAX_EVENTS = 12;

    public function __construct(
        private SymposiumSettings $symposium,
        private BrandingSettings $branding,
        private ScheduleSettings $schedule,
        private RegistrationSettings $registration,
        private ContentSettings $content,
        private ContactSettings $contact,
        private QrCodeService $qr,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $events = Event::query()->published()->orderByDesc('is_featured')->ordered()->get();
        $starts = $this->local($this->symposium->starts_at);
        $ends = $this->local($this->symposium->ends_at);
        $registerUrl = route('register');

        return [
            'name' => $this->symposium->name,
            'edition' => $this->symposium->edition,
            'nameSize' => $this->nameSize($this->symposium->name),
            'tagline' => $this->symposium->tagline,
            'organisers' => $this->symposium->organizing_departments,
            'college' => $this->branding->college_name,
            'collegeShort' => $this->branding->college_short_name ?: $this->branding->college_name,
            'collegeTagline' => $this->branding->college_tagline,
            'logo' => $this->imageDataUri($this->branding->college_logo),
            'symposiumLogo' => $this->imageDataUri($this->branding->symposium_logo),
            'brand' => Branding::color($this->branding->primary_color, '#4f46e5'),
            'accent' => Branding::color($this->branding->accent_color, '#f59e0b'),
            'dateLine' => $this->dateLine($starts, $ends),
            'dayLine' => $starts ? trim($starts->format('l').($ends && ! $ends->isSameDay($starts) ? ' – '.$ends->format('l') : '').' · '.$starts->format('g:i A')) : null,
            'venue' => $this->symposium->venue,
            'deadline' => ($deadline = $this->local($this->schedule->registration_closes_at)) ? $deadline->format('d M Y') : null,
            'paperDeadline' => ($paper = $this->local($this->schedule->paper_submission_deadline)) ? $paper->format('d M Y') : null,
            'fee' => $this->registration->registration_fee > 0 ? Money::format($this->registration->registration_fee) : __('Free'),
            'highlights' => collect($this->content->highlights)
                ->filter(fn (array $h): bool => filled($h['value']) && filled($h['label']))
                ->take(3)->values()->all(),
            'events' => $events->take(self::MAX_EVENTS)->map(fn (Event $event): array => [
                'name' => $event->name,
                'category' => $event->category->getLabel(),
                'time' => ($at = $this->local($event->starts_at)) ? $at->format('d M · g:i A') : null,
                'team' => $event->is_team ? ($event->min_team_size === $event->max_team_size ? __('Team of :n', ['n' => $event->max_team_size]) : __('Team :a–:b', ['a' => $event->min_team_size, 'b' => $event->max_team_size])) : __('Solo'),
            ])->all(),
            'moreEvents' => max(0, $events->count() - self::MAX_EVENTS),
            'registerUrl' => $registerUrl,
            'registerHost' => preg_replace('#^https?://#', '', rtrim($registerUrl, '/')),
            'qr' => $this->qr->svgDataUri($registerUrl, 360, '#111113'),
            'contacts' => collect([...$this->contact->faculty_coordinators, ...$this->contact->student_coordinators])
                ->filter(fn (array $c): bool => filled($c['name']))
                ->take(4)->values()->all(),
            'email' => $this->contact->email,
            'fonts' => $this->fontFaces(),
        ];
    }

    /**
     * Display size (px) for the symposium name so long names still fit one line.
     */
    public function nameSize(string $name): int
    {
        $length = max(1, mb_strlen($name));

        return (int) max(96, min(236, floor(1560 / $length)));
    }

    /**
     * @return list<array{family: string, weight: int, src: string}>
     */
    private function fontFaces(): array
    {
        $faces = [];

        foreach (glob(public_path('build/assets/*-normal-*.woff2')) ?: [] as $file) {
            if (! preg_match('/^(instrument-sans|space-grotesk|jetbrains-mono)-(\d{3})-normal-/', basename($file), $m)) {
                continue;
            }

            $faces[] = [
                'family' => ['instrument-sans' => 'Instrument Sans', 'space-grotesk' => 'Space Grotesk', 'jetbrains-mono' => 'JetBrains Mono'][$m[1]],
                'weight' => (int) $m[2],
                'src' => 'data:font/woff2;base64,'.base64_encode((string) file_get_contents($file)),
            ];
        }

        return $faces;
    }

    private function imageDataUri(?string $path): ?string
    {
        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'image/gif'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode((string) Storage::disk('public')->get($path));
    }

    private function dateLine(?CarbonImmutable $starts, ?CarbonImmutable $ends): ?string
    {
        if ($starts === null) {
            return null;
        }

        if ($ends === null || $ends->isSameDay($starts)) {
            return $starts->format('d M Y');
        }

        return $starts->isSameMonth($ends)
            ? $starts->format('d').'–'.$ends->format('d M Y')
            : $starts->format('d M').' – '.$ends->format('d M Y');
    }

    private function local(?\DateTimeInterface $date): ?CarbonImmutable
    {
        return $date ? CarbonImmutable::instance($date)->setTimezone(FormData::textOf(config('app.timezone'), 'UTC')) : null;
    }
}
