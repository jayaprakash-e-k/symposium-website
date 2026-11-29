<?php

namespace App\Http\Controllers;

use App\Support\FormData;
use Illuminate\Http\Response;

/**
 * The participant app's service worker, served from the app's base path so its scope covers the site
 * (also when the app lives in a sub-folder such as /symposium-website).
 */
class ServiceWorkerController extends Controller
{
    public function __invoke(): Response
    {
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        $manifest = public_path('build/manifest.json');
        $version = substr(hash('sha256', (is_file($manifest) ? (string) filemtime($manifest) : 'dev').'|'.FormData::textOf(config('symposium.version')).'|v1'), 0, 10);

        return response()
            ->view('pwa.sw', [
                'base' => $base,
                'version' => $version,
                'offlineUrl' => route('offline'),
            ])
            ->header('Content-Type', 'application/javascript; charset=utf-8')
            ->header('Cache-Control', 'no-cache')
            ->header('Service-Worker-Allowed', $base === '' ? '/' : $base.'/');
    }
}
