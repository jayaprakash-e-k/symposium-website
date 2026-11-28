<?php

use App\Support\AuditRetention;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Audit log retention (Settings → Security).
Schedule::command('activitylog:clean', ['--days' => AuditRetention::days(), '--force'])
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();
