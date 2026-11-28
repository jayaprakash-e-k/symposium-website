<?php

namespace App\Filament\Pages\Settings;

use App\Enums\PhoneFormat;
use App\Settings\RegionalSettings;
use App\Support\Money;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use ResourceBundle;

class ManageRegional extends AdminSettingsPage
{
    protected static string $settings = RegionalSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 7;

    protected static string $permission = 'settings.regional';

    protected static ?string $slug = 'settings/regional';

    protected static ?string $title = 'Regional';

    /**
     * Currencies offered in the picker (ISO 4217 codes with two-decimal minor units).
     *
     * @var list<string>
     */
    public const CURRENCIES = ['INR', 'USD', 'EUR', 'GBP', 'AED', 'SGD', 'MYR', 'LKR', 'NPR', 'BDT', 'AUD', 'CAD', 'ZAR', 'NGN', 'KES'];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Money')->columns(2)->columnSpanFull()
                ->description('Fees are stored in the currency\'s minor unit (paise, cents). Change the currency before any fee is collected; existing payments keep the currency they were made in.')
                ->schema([
                    Select::make('currency')->required()->searchable()
                        ->options(array_combine(self::CURRENCIES, self::CURRENCIES))
                        ->in(self::CURRENCIES)
                        ->helperText('Online payments must use a currency your Razorpay account accepts.'),
                    Select::make('locale')->label('Number format')->required()->searchable()
                        ->options(fn (): array => self::locales())
                        ->in(array_keys(self::locales()))
                        ->helperText(fn (): string => 'Preview: '.Money::format(12345600)),
                ]),
            Section::make('Phone numbers')->columnSpanFull()->schema([
                Select::make('phone_format')->label('Accepted format')->required()
                    ->options(PhoneFormat::class)
                    ->helperText('Used by registration, on-spot sign-up, profile and CSV import.'),
            ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function locales(): array
    {
        $locales = ['en_IN', 'en_US', 'en_GB', 'en_AE', 'en_SG', 'en_MY', 'en_AU', 'en_CA', 'en_ZA', 'en_NG', 'en_KE', 'si_LK', 'ta_IN', 'hi_IN', 'ne_NP', 'bn_BD'];
        $available = class_exists(ResourceBundle::class) ? (ResourceBundle::getLocales('') ?: []) : [];

        return collect($locales)
            ->filter(fn (string $locale): bool => $available === [] || in_array($locale, $available, true))
            ->mapWithKeys(fn (string $locale): array => [$locale => locale_get_display_name($locale, 'en').' ('.$locale.')'])
            ->all();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['phone_format'] = $data['phone_format'] instanceof PhoneFormat ? $data['phone_format']->value : (string) $data['phone_format'];

        return parent::mutateFormDataBeforeSave($data);
    }
}
