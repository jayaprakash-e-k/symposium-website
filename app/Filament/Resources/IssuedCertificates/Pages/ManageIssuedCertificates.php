<?php

namespace App\Filament\Resources\IssuedCertificates\Pages;

use App\Filament\Resources\CertificateTemplates\CertificateTemplateResource;
use App\Filament\Resources\IssuedCertificates\IssuedCertificateResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageIssuedCertificates extends ManageRecords
{
    protected static string $resource = IssuedCertificateResource::class;

    public function getSubheading(): ?string
    {
        return 'Every certificate carries a QR code and code that anyone can check on the public verification page.';
    }

    protected function getHeaderActions(): array
    {
        return [
            IssuedCertificateResource::generateAction(),
            IssuedCertificateResource::issueManuallyAction(),
            IssuedCertificateResource::archiveAction(),
            Action::make('templates')->label('Templates')->icon(Heroicon::OutlinedSwatch)->color('gray')
                ->visible(fn (): bool => CertificateTemplateResource::canViewAny())
                ->url(fn (): string => CertificateTemplateResource::getUrl()),
        ];
    }
}
