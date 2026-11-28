<?php

namespace App\Http\Controllers;

use App\Enums\GalleryCategory;
use App\Models\Department;
use App\Models\Event;
use App\Models\GalleryImage;
use App\Models\Participant;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Settings\ContentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Settings\SymposiumSettings;
use App\Support\Seo;
use Countable;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ScheduleSettings $schedule, RegistrationSettings $registration, SymposiumSettings $symposium, ContentSettings $content, Seo $seo): View
    {
        $sections = $content->enabledSections();
        $multiDepartment = $symposium->multi_department;

        $events = Event::query()
            ->published()
            ->with('departmentRecord')
            ->orderByDesc('is_featured')
            ->ordered()
            ->get();

        $data = [
            'events' => $events,
            'departments' => $multiDepartment && in_array('departments', $sections, true)
                ? Department::query()->active()->withCount(['events' => fn ($q) => $q->where('is_published', true)])->get()
                : collect(),
            'speakers' => in_array('speakers', $sections, true) ? Speaker::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get() : collect(),
            'sponsors' => in_array('sponsors', $sections, true)
                ? Sponsor::query()->where('is_published', true)->orderBy('sort_order')->get()->groupBy('tier')->sortBy(fn ($group, $tier) => array_search($tier, Sponsor::TIERS, true))
                : collect(),
            'gallery' => in_array('gallery', $sections, true)
                ? GalleryImage::query()->where('category', GalleryCategory::Gallery)->orderBy('sort_order')->orderByDesc('id')->limit(7)->get()
                : collect(),
            'stats' => in_array('stats', $sections, true) && $content->show_live_stats ? $this->liveStats($events->count()) : null,
            'agenda' => $events->filter(fn (Event $e) => $e->starts_at !== null)->sortBy('starts_at')->groupBy(fn (Event $e) => $e->starts_at?->toDateString() ?? ''),
            'schedule' => $schedule,
            'registrationOpen' => $registration->registration_enabled && $registration->mode()->value === 'online' && $schedule->registrationWindowIsOpen(),
            'registrationFee' => $registration->registration_fee,
            'schema' => [$seo->symposiumEvent($events->take(20)), $seo->faq($content->faqs)],
        ];

        // Only sections that have something to show; only headed sections are numbered (01, 02…).
        $visible = array_values(array_filter($sections, fn (string $key) => $this->hasContent($key, $data, $content, $symposium, $schedule)));
        $numbered = array_values(array_diff($visible, ['ticker', 'stats']));

        return view('home', [...$data, 'sections' => $visible, 'numbers' => array_combine($numbered, array_map(fn (int $i) => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), array_keys($numbered))) ?: []]);
    }

    /**
     * @param  array{events: Countable, departments: Countable, speakers: Countable, sponsors: Countable, gallery: Countable, stats: array{participants: int, colleges: int, events: int}|null, agenda: Countable}  $data
     */
    private function hasContent(string $section, array $data, ContentSettings $content, SymposiumSettings $symposium, ScheduleSettings $schedule): bool
    {
        return match ($section) {
            'hero', 'contact' => true,
            'ticker', 'events' => count($data['events']) > 0,
            'about' => filled($content->about_text) || filled($symposium->description) || filled($symposium->vision),
            'stats' => ($data['stats'] !== null && array_sum($data['stats']) > 0) || count($content->highlights) > 0,
            'departments' => count($data['departments']) > 0,
            'agenda' => count($data['agenda']) > 0 || $schedule->registration_opens_at !== null || count($schedule->milestones) > 0,
            'speakers' => count($data['speakers']) > 0,
            'sponsors' => count($data['sponsors']) > 0,
            'gallery' => count($data['gallery']) > 0,
            'prizes' => count($content->prizes) > 0,
            'faq' => count($content->faqs) > 0,
            'venue' => filled($symposium->venue) || filled($symposium->map_embed_url) || filled($content->travel_info),
            default => false,
        };
    }

    /**
     * Live numbers for the stats strip (cached briefly; cheap aggregate queries).
     *
     * @return array{participants: int, colleges: int, events: int}
     */
    private function liveStats(int $events): array
    {
        return Cache::remember('home.live-stats', now()->addMinutes(5), fn () => [
            'participants' => Participant::query()->count(),
            'colleges' => Participant::query()->distinct()->count('college'),
            'events' => $events,
        ]);
    }
}
