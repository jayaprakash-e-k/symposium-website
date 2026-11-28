<?php

namespace App\Filament\Pages\Settings;

use App\Enums\RegistrationMode;
use App\Settings\RegistrationSettings;
use App\Support\Money;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageRegistration extends AdminSettingsPage
{
    protected static string $settings = RegistrationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 5;

    protected static string $permission = 'settings.registration';

    protected static ?string $slug = 'settings/registration';

    protected static ?string $title = 'Registration';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registration')->columns(2)->columnSpanFull()->schema([
                Toggle::make('registration_enabled')->label('Online registration enabled'),
                Select::make('mode')->options(RegistrationMode::class)->required()
                    ->helperText('On-spot only: participants register at the help desk; online sign-up is closed.'),
                TextInput::make('registration_fee')->label('Symposium registration fee')->prefix(fn (): string => Money::symbol())->numeric()->minValue(0)->maxValue(100000)->required(),
                Toggle::make('require_fee_before_event_registration')->label('Require registration fee before event registration'),
                TextInput::make('max_events_per_participant')->numeric()->integer()->minValue(1)->helperText('Leave empty for no limit.'),
                Toggle::make('onspot_self_registration')->label('On-spot self-registration')
                    ->helperText('Walk-ins scan the venue or event QR code and register on their phone, even when online registration is closed.'),
            ]),
            Section::make('Registration form')->columns(2)->columnSpanFull()->schema([
                TagsInput::make('degree_options')->label('Degree options')->required()->reorderable()
                    ->nestedRecursiveRules(['string', 'max:40'])->helperText('Press Enter after each option.'),
                TagsInput::make('year_options')->label('Year of study options')->required()->reorderable()
                    ->nestedRecursiveRules(['string', 'max:20']),
                Textarea::make('terms_text')->label('Terms participants must accept')->required()->rows(2)->maxLength(500)->columnSpanFull(),
            ]),
            Section::make('Guidelines')->columnSpanFull()->schema([
                MarkdownEditor::make('guidelines')->maxLength(20000),
                FileUpload::make('guidelines_document')->label('Guidelines PDF')
                    ->disk('public')->directory('documents')->visibility('public')
                    ->acceptedFileTypes(['application/pdf'])->maxSize(10240),
            ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['registration_fee'] = ((int) $data['registration_fee']) / 100;

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['registration_fee'] = Money::toPaise($data['registration_fee'] ?? 0);
        $data['max_events_per_participant'] = filled($data['max_events_per_participant'] ?? null) ? (int) $data['max_events_per_participant'] : null;
        $data['degree_options'] = $this->cleanOptions($data['degree_options'] ?? []);
        $data['year_options'] = $this->cleanOptions($data['year_options'] ?? []);
        $data['mode'] = $data['mode'] instanceof RegistrationMode ? $data['mode']->value : (string) $data['mode'];

        return parent::mutateFormDataBeforeSave($data);
    }

    /**
     * @param  array<int, mixed>  $options
     * @return list<string>
     */
    private function cleanOptions(array $options): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($option): string => trim((string) $option), $options), fn (string $option): bool => $option !== '')));
    }
}
