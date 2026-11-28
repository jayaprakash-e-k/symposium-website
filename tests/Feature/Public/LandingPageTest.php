<?php

namespace Tests\Feature\Public;

use App\Models\Department;
use App\Models\Event;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Settings\ContentSettings;
use App\Settings\SetupSettings;
use App\Settings\SymposiumSettings;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sections_render_in_configured_order_and_are_numbered_consecutively(): void
    {
        $this->settings(SymposiumSettings::class, ['name' => 'QUANTA', 'description' => 'A festival of ideas.']);
        $this->settings(ContentSettings::class, ['faqs' => [['question' => 'Who can join?', 'answer' => 'Everyone.']]]);
        Event::factory()->create(['name' => 'Robo Race']);
        Speaker::factory()->create(['name' => 'Dr. Ada Example']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('Robo Race', $html);
        $this->assertStringContainsString('Dr. Ada Example', $html);
        $this->assertStringContainsString('Who can join?', $html);

        preg_match_all('/<span class="text-(?:brand|accent)">(\d{2})<\/span>/', $html, $m);
        $this->assertSame(array_map(fn ($i) => str_pad((string) $i, 2, '0', STR_PAD_LEFT), range(1, count($m[1]))), $m[1], 'section numbers must be consecutive');
    }

    public function test_disabled_sections_and_empty_sections_are_not_rendered(): void
    {
        Sponsor::factory()->create(['name' => 'Hidden Sponsor Co']);
        $sections = collect(app(ContentSettings::class)->sections)->map(fn ($s) => $s['key'] === 'sponsors' ? [...$s, 'enabled' => false] : $s)->all();
        $this->settings(ContentSettings::class, ['sections' => $sections]);

        $this->get('/')->assertOk()->assertDontSee('Hidden Sponsor Co')->assertDontSee('id="speakers"', false);
    }

    public function test_seo_meta_and_structured_data_are_present_and_escaped(): void
    {
        $this->settings(SymposiumSettings::class, ['name' => 'QUANTA', 'starts_at' => CarbonImmutable::now()->addDays(10)]);
        $this->settings(ContentSettings::class, [
            'seo_description' => 'Best symposium </script><script>alert(1)</script>',
            'faqs' => [['question' => 'Q?', 'answer' => 'A.']],
        ]);

        $response = $this->get('/')->assertOk();
        $html = $response->getContent();

        $response->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertSee('"@type":"Event"', false)
            ->assertSee('"@type":"FAQPage"', false);

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    public function test_coming_soon_page_until_setup_is_complete(): void
    {
        $this->settings(SetupSettings::class, ['completed_at' => null]);

        $this->get('/')->assertStatus(503)->assertSee('Coming soon');
        $this->get('/events')->assertStatus(503);
        $this->get('/login')->assertOk();
    }

    public function test_sitemap_and_robots(): void
    {
        $event = Event::factory()->create();
        Event::factory()->create(['is_published' => false, 'slug' => 'secret-event']);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('events.show', $event), false)
            ->assertDontSee('secret-event');

        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_department_pages_only_exist_in_multi_department_mode(): void
    {
        $department = Department::factory()->create(['name' => 'Information Technology', 'short_name' => 'IT']);
        Event::factory()->create(['name' => 'Hackathon Sprint', 'department_id' => $department->id]);

        $this->get(route('departments.show', $department))->assertNotFound();

        $this->settings(SymposiumSettings::class, ['multi_department' => true]);
        $this->get(route('departments.show', $department))->assertOk()->assertSee('Hackathon Sprint');
        $this->get('/')->assertSee('Information Technology');
    }
}
