<?php

namespace App\Filament\Pages\Settings;

use App\Settings\ContactSettings;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageContacts extends AdminSettingsPage
{
    protected static string $settings = ContactSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?int $navigationSort = 4;

    protected static string $permission = 'settings.contacts';

    protected static ?string $slug = 'settings/contacts';

    protected static ?string $title = 'Contacts';

    private static function people(string $name): Repeater
    {
        return Repeater::make($name)->columns(3)->reorderable()->defaultItems(0)->maxItems(10)->schema([
            TextInput::make('name')->required()->maxLength(100),
            TextInput::make('phone')->tel()->maxLength(20),
            TextInput::make('role')->maxLength(100),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('General')->columns(2)->columnSpanFull()->schema([
                TextInput::make('email')->email()->maxLength(150),
                TextInput::make('phone')->tel()->maxLength(20),
            ]),
            Section::make('Coordinators shown on the website')->columnSpanFull()->schema([
                static::people('faculty_coordinators'),
                static::people('student_coordinators'),
            ]),
            Section::make('Social links')->columnSpanFull()->schema([
                Repeater::make('social_links')->hiddenLabel()->columns(2)->defaultItems(0)->maxItems(10)->schema([
                    Select::make('platform')->required()->options([
                        'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'facebook' => 'Facebook',
                        'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'website' => 'Website',
                    ]),
                    TextInput::make('url')->required()->url()->maxLength(500)->rule('starts_with:https://'),
                ]),
            ]),
        ]);
    }
}
