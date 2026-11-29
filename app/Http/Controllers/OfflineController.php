<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Shown by the service worker when a page is requested without a network connection.
 */
class OfflineController extends Controller
{
    public function __invoke(): View
    {
        return view('pwa.offline');
    }
}
