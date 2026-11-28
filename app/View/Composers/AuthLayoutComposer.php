<?php

namespace App\View\Composers;

use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

/**
 * Event names for the ticker on the sign-in / register brand panel.
 */
class AuthLayoutComposer
{
    public function compose(View $view): void
    {
        try {
            $names = Cache::remember('auth.ticker-events', now()->addMinutes(10), fn () => Event::query()->published()->ordered()->limit(12)->pluck('name')->all());
        } catch (Throwable) {
            $names = [];
        }

        $view->with('tickerEvents', $names);
    }
}
