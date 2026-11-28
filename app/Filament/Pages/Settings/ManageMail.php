<?php

namespace App\Filament\Pages\Settings;

use App\Settings\MailSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageMail extends AdminSettingsPage
{
    protected static string $settings = MailSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 7;

    protected static string $permission = 'settings.mail';

    protected static ?string $slug = 'settings/mail';

    protected static ?string $title = 'E-mail';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Sender')->description('The mail server itself is configured in .env (MAIL_*).')->columns(2)->columnSpanFull()->schema([
                TextInput::make('from_name')->maxLength(100),
                TextInput::make('from_address')->email()->maxLength(150),
                TextInput::make('reply_to')->email()->maxLength(150),
                Textarea::make('signature')->rows(3)->maxLength(500)->columnSpanFull(),
            ]),
        ]);
    }
}
