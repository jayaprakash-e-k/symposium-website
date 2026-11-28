<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Event;
use App\Settings\SymposiumSettings;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(SymposiumSettings $symposium): Response
    {
        $urls = collect([
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('events.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => route('gallery'), 'priority' => '0.5', 'changefreq' => 'weekly'],
            ['loc' => route('team'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.4', 'changefreq' => 'monthly'],
            ['loc' => route('register'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ])->merge(
            Event::query()->published()->ordered()->get(['id', 'slug', 'updated_at'])
                ->map(fn (Event $e) => ['loc' => route('events.show', $e), 'lastmod' => $e->updated_at?->toAtomString(), 'priority' => '0.8', 'changefreq' => 'weekly'])
        )->merge(
            $symposium->multi_department
                ? Department::query()->active()->get(['id', 'slug', 'updated_at'])->map(fn (Department $d) => ['loc' => route('departments.show', $d), 'lastmod' => $d->updated_at?->toAtomString(), 'priority' => '0.7', 'changefreq' => 'weekly'])
                : []
        );

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /dashboard', 'Disallow: /my-events', 'Disallow: /registrations', 'Disallow: /payments', 'Disallow: /profile', 'Disallow: /verify-email', 'Disallow: /check-in', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
