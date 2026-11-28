<?php

namespace App\Filament\Resources\CertificateTemplates\Pages;

use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCertificateTemplates extends ListRecords
{
    protected static string $resource = CertificateTemplateResource::class;

    public function getSubheading(): ?string
    {
        return 'Start from the template gallery or design certificates on your own background. Each event uses its chosen template, then the department default, then the site default, then the built-in Classic design.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CertificateTemplateResource::galleryAction(),
            CreateAction::make()->label('Blank template')->color('gray'),
        ];
    }
}
