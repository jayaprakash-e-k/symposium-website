<?php

namespace App\View\Composers;

use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\ContentSettings;
use App\Settings\SymposiumSettings;
use Illuminate\View\View;

/**
 * Shares the site-wide settings with every view (settings are resolved once per request).
 */
class SiteComposer
{
    public function __construct(
        private BrandingSettings $branding,
        private SymposiumSettings $symposium,
        private ContactSettings $contact,
        private ContentSettings $content,
    ) {}

    public function compose(View $view): void
    {
        $view->with([
            'branding' => $this->branding,
            'symposium' => $this->symposium,
            'contact' => $this->contact,
            'content' => $this->content,
        ]);
    }
}
