<?php

namespace App\Filament\Pages\Settings;

use App\Settings\SymposiumSettings;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSymposium extends AdminSettingsPage
{
    protected static string $settings = SymposiumSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 2;

    protected static string $permission = 'settings.symposium';

    protected static ?string $slug = 'settings/symposium';

    protected static ?string $title = 'Symposium';

    protected array $dateFields = ['starts_at', 'ends_at'];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identity')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(80),
                TextInput::make('edition')->required()->maxLength(20)->placeholder('e.g. 2K26'),
                TextInput::make('tagline')->maxLength(150),
                TextInput::make('organizing_departments')->maxLength(200),
                TextInput::make('participant_code_prefix')->label('Participant ID prefix')->required()
                    ->regex('/^[A-Za-z]{2,6}$/')->maxLength(6)
                    ->helperText('2–6 letters, e.g. ESEC → ESEC0001. Applies to new participants only.'),
                TextInput::make('participant_code_digits')->label('Participant ID digits')->required()
                    ->numeric()->integer()->minValue(3)->maxValue(8)
                    ->helperText('Zero-padded length of the number: 4 → ESEC0001.'),
                ManageBranding::logoUpload('poster', 'Poster')->maxSize(4096),
                Toggle::make('multi_department')->label('Multi-department symposium')->inline(false)
                    ->helperText('Several departments run their own events under this website. Enables Symposium → Departments, department pages and Department Admins.'),
                Textarea::make('description')->rows(4)->maxLength(5000)->columnSpanFull(),
                Textarea::make('vision')->rows(3)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Certificates')->columnSpanFull()->schema([
                TagsInput::make('certificate_signatories')->label('Signature lines')->reorderable()
                    ->nestedRecursiveRules(['string', 'max:60'])
                    ->helperText('Printed left to right under the signature lines (up to 4), e.g. Event Coordinator, Head of the Department, Principal.'),
            ]),
            Section::make('When & where')->columns(2)->columnSpanFull()->schema([
                DateTimePicker::make('starts_at')->seconds(false),
                DateTimePicker::make('ends_at')->seconds(false)->afterOrEqual('starts_at'),
                TextInput::make('venue')->maxLength(200),
                TextInput::make('map_embed_url')->label('Google Maps embed URL')->url()->maxLength(1000)
                    ->rule('starts_with:https://www.google.com/maps/embed,https://maps.google.com/')
                    ->helperText('Google Maps → Share → Embed a map → copy the src URL.'),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['participant_code_digits'] = (int) $data['participant_code_digits'];
        $data['certificate_signatories'] = collect($data['certificate_signatories'] ?? [])
            ->map(fn ($label): string => trim((string) $label))->filter()->take(4)->values()->all();

        return parent::mutateFormDataBeforeSave($data);
    }
}
