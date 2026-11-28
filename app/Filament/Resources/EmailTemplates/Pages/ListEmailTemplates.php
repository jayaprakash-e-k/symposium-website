<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Services\Mail\TemplateRepository;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEmailTemplates extends ListRecords
{
    protected static string $resource = EmailTemplateResource::class;

    protected ?string $subheading = 'Every email the system sends. Edit the wording, preview it with sample data, and send yourself a test.';

    public function mount(): void
    {
        // System templates get a row the first time this screen is opened.
        app(TemplateRepository::class)->ensureSystemTemplates();

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('New custom template')->icon('heroicon-o-plus')];
    }
}
