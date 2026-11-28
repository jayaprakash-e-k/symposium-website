<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Models\EmailTemplate;
use App\Services\Mail\TemplateRegistry;
use App\Support\FormData;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateEmailTemplate extends CreateRecord
{
    protected static string $resource = EmailTemplateResource::class;

    protected static ?string $title = 'New custom template';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $base = TemplateRegistry::CUSTOM_PREFIX.(Str::slug(FormData::from($data)->string('name'), '_') ?: 'template');
        $key = $base;
        $n = 2;

        while (EmailTemplate::query()->where('key', $key)->exists()) {
            $key = $base.'_'.$n++;
        }

        return [...$data, 'key' => $key, 'is_system' => false];
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof EmailTemplate) {
            $record->forceFill(['updated_by' => auth()->id()])->save();
        }
    }
}
