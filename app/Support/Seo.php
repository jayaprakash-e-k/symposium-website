<?php

namespace App\Support;

use App\Models\Event;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\ContentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\SymposiumSettings;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Meta tags and schema.org structured data built from Settings.
 */
class Seo
{
    public function __construct(
        private BrandingSettings $branding,
        private SymposiumSettings $symposium,
        private ContentSettings $content,
        private ContactSettings $contact,
        private RegistrationSettings $registration,
    ) {}

    public function title(?string $page = null): string
    {
        $site = $this->content->seo_title ?: $this->symposium->fullName().' — '.($this->symposium->tagline ?: $this->branding->college_name);

        return $page ? $page.' · '.$this->symposium->fullName() : $site;
    }

    public function description(?string $override = null): string
    {
        $text = $override
            ?: $this->content->seo_description
            ?: $this->symposium->description
            ?: trim($this->symposium->fullName().' — '.$this->symposium->tagline.' at '.$this->branding->college_name.'.');

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? ''), 160, '…');
    }

    public function image(?string $override = null): ?string
    {
        foreach ([$override, $this->content->og_image, $this->symposium->posterPath(), $this->content->hero_image, $this->branding->symposium_logo, $this->branding->college_logo] as $path) {
            if ($url = Branding::url($path)) {
                return url($url);
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        return array_filter([
            '@type' => 'CollegeOrUniversity',
            'name' => $this->branding->college_name,
            'url' => $this->branding->college_website ?: url('/'),
            'logo' => ($logo = Branding::url($this->branding->college_logo)) ? url($logo) : null,
            'email' => $this->contact->email,
            'telephone' => $this->contact->phone,
            'address' => $this->branding->college_address,
            'sameAs' => collect($this->contact->social_links)->pluck('url')->filter(fn ($u) => is_string($u) && str_starts_with($u, 'https://'))->values()->all() ?: null,
        ]);
    }

    /**
     * The symposium as a schema.org Event (with events as sub-events on the home page).
     *
     * @param  iterable<array-key, Event>  $subEvents
     * @return array<string, mixed>
     */
    public function symposiumEvent(iterable $subEvents = []): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $this->symposium->fullName(),
            'description' => $this->description(),
            'startDate' => $this->symposium->starts_at?->toIso8601String(),
            'endDate' => ($this->symposium->ends_at ?? $this->symposium->starts_at?->endOfDay())?->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'image' => $this->image(),
            'url' => url('/'),
            'location' => $this->place(),
            'organizer' => $this->organization(),
            'offers' => [
                '@type' => 'Offer',
                'url' => route('register'),
                'price' => number_format($this->registration->registration_fee / 100, 2, '.', ''),
                'priceCurrency' => Money::currency(),
                'availability' => 'https://schema.org/InStock',
            ],
            'subEvent' => collect($subEvents)->map(fn (Event $event) => $this->event($event, withContext: false))->values()->all() ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function event(Event $event, bool $withContext = true): array
    {
        return array_filter([
            '@context' => $withContext ? 'https://schema.org' : null,
            '@type' => 'Event',
            'name' => $event->name,
            'description' => Str::limit(strip_tags((string) $event->description), 300),
            'startDate' => $event->starts_at?->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'url' => route('events.show', $event),
            'location' => $this->place($event->venue),
            'organizer' => $withContext ? $this->organization() : null,
            'superEvent' => $withContext ? ['@type' => 'Event', 'name' => $this->symposium->fullName(), 'url' => url('/')] : null,
            'offers' => [
                '@type' => 'Offer',
                'url' => route('events.show', $event),
                'price' => number_format($event->fee / 100, 2, '.', ''),
                'priceCurrency' => Money::currency(),
            ],
        ]);
    }

    /**
     * @param  array<int, array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>|null
     */
    public function faq(array $faqs): ?array
    {
        $items = collect($faqs)->filter(fn (array $f): bool => filled($f['question']) && filled($f['answer']));

        return $items->isEmpty() ? null : [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $items->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $crumbs  [label, url]
     * @return array<string, mixed>
     */
    public function breadcrumbs(array $crumbs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]])->all(),
        ];
    }

    /**
     * Render JSON-LD safely (</script> and quotes are escaped).
     *
     * @param  array<int, array<string, mixed>|null>  $schemas
     */
    public static function jsonLd(array $schemas): HtmlString
    {
        return new HtmlString(collect($schemas)->filter()->map(fn (array $schema) => '<script type="application/ld+json">'
            .json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
            .'</script>')->implode("\n"));
    }

    /**
     * @return array<string, mixed>
     */
    private function place(?string $venue = null): array
    {
        return array_filter([
            '@type' => 'Place',
            'name' => $venue ?: ($this->symposium->venue ?: $this->branding->college_name),
            'address' => $this->branding->college_address ?: $this->branding->college_name,
        ]);
    }
}
