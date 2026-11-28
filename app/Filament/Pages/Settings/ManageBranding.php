<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\Setup;
use App\Settings\BrandingSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageBranding extends AdminSettingsPage
{
    protected static string $settings = BrandingSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 1;

    protected static string $permission = 'settings.branding';

    protected static ?string $slug = 'settings/branding';

    protected static ?string $title = 'Branding & theme';

    public static function logoUpload(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('branding')
            ->visibility('public')
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml', 'image/x-icon', 'image/vnd.microsoft.icon'])
            ->maxSize(2048);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rerunSetup')
                ->label('Re-run setup wizard')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('gray')
                ->url(fn (): string => Setup::getUrl())
                ->visible(fn (): bool => Setup::canAccess()),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return $schema->components([
            Section::make('College')->columns(2)->columnSpanFull()->schema([
                TextInput::make('college_name')->required()->maxLength(200),
                TextInput::make('college_short_name')->required()->maxLength(30),
                TextInput::make('college_tagline')->maxLength(150)->placeholder('e.g. An Autonomous Institution'),
                TextInput::make('college_website')->url()->maxLength(255),
                Textarea::make('college_address')->rows(3)->maxLength(500)->columnSpanFull(),
            ]),
            Section::make('Logos')->columns(2)->columnSpanFull()->schema([
                static::logoUpload('college_logo', 'College logo'),
                static::logoUpload('accreditation_logo', 'Accreditation logo (e.g. NAAC)'),
                static::logoUpload('symposium_logo', 'Symposium logo'),
                static::logoUpload('favicon', 'Favicon')->maxSize(512),
            ]),
            Section::make('Theme colours')->description('Used on the website, admin panel, e-mails and PDFs.')->columns(3)->columnSpanFull()->schema([
                ColorPicker::make('primary_color')->hex()->rules($hex),
                ColorPicker::make('secondary_color')->hex()->rules($hex),
                ColorPicker::make('accent_color')->hex()->rules($hex),
            ]),
            Section::make('Footer')->columnSpanFull()->schema([
                TextInput::make('footer_credit')->maxLength(200),
            ]),
        ]);
    }
}
