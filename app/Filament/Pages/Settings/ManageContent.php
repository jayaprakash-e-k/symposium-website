<?php

namespace App\Filament\Pages\Settings;

use App\Settings\ContentSettings;
use App\Support\FormData;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageContent extends AdminSettingsPage
{
    protected static string $settings = ContentSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 8;

    protected static string $permission = 'settings.content';

    protected static ?string $slug = 'settings/content';

    protected static ?string $title = 'Home page content';

    protected array $dateFields = ['announcement_until'];

    /**
     * Home page sections, in their default order.
     *
     * @var array<string, string>
     */
    public const SECTIONS = [
        'hero' => 'Hero',
        'ticker' => 'Event ticker',
        'about' => 'About',
        'stats' => 'Highlights & stats',
        'departments' => 'Departments',
        'events' => 'Events',
        'agenda' => 'Agenda',
        'speakers' => 'Speakers & guests',
        'prizes' => 'Prizes',
        'sponsors' => 'Sponsors',
        'gallery' => 'Gallery',
        'faq' => 'FAQ',
        'venue' => 'Venue & travel',
        'contact' => 'Contact',
    ];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('content')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Hero & about')->icon(Heroicon::OutlinedSparkles)->columns(2)->schema([
                    TextInput::make('hero_heading')->maxLength(150)->helperText('Defaults to the symposium name.'),
                    TextInput::make('hero_subheading')->maxLength(250)->helperText('Defaults to the tagline.'),
                    FileUpload::make('hero_image')->label('Hero image')->image()->disk('public')->directory('content')->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(4096)
                        ->helperText('Optional large photo for the hero. Landscape, at least 1600px wide.'),
                    Toggle::make('show_countdown')->label('Show countdown')->inline(false),
                    TextInput::make('about_heading')->maxLength(150),
                    Textarea::make('about_text')->rows(5)->maxLength(5000)->columnSpanFull(),
                ]),
                Tab::make('Sections')->icon(Heroicon::OutlinedQueueList)->schema([
                    Repeater::make('sections')
                        ->hiddenLabel()
                        ->helperText('Drag to reorder. Sections without content (e.g. no sponsors yet) are hidden automatically.')
                        ->reorderable()
                        ->addable(false)
                        ->deletable(false)
                        ->columns(2)
                        ->itemLabel(fn (array $state): ?string => static::SECTIONS[$state['key'] ?? ''] ?? null)
                        ->schema([
                            Select::make('key')->label('Section')->options(static::SECTIONS)->required()->disabled()->dehydrated()->native(false),
                            Toggle::make('enabled')->label('Visible')->inline(false),
                        ]),
                ]),
                Tab::make('Announcement')->icon(Heroicon::OutlinedMegaphone)->columns(2)->schema([
                    TextInput::make('announcement_text')->label('Text')->maxLength(200)->columnSpanFull()
                        ->helperText('A slim bar at the top of every public page. Leave empty to hide.'),
                    TextInput::make('announcement_url')->label('Link')->url()->maxLength(500),
                    DateTimePicker::make('announcement_until')->label('Show until')->seconds(false)->native(false),
                ]),
                Tab::make('Highlights')->icon(Heroicon::OutlinedChartBar)->schema([
                    Toggle::make('show_live_stats')->label('Show live numbers')
                        ->helperText('Participants, colleges and events counted from the database.'),
                    Repeater::make('highlights')->label('Extra highlights')->columns(2)->reorderable()->defaultItems(0)->maxItems(8)
                        ->addActionLabel('Add highlight')
                        ->schema([
                            TextInput::make('value')->required()->maxLength(20)->placeholder('e.g. ₹50,000'),
                            TextInput::make('label')->required()->maxLength(60)->placeholder('e.g. Prize pool'),
                        ]),
                ]),
                Tab::make('Prizes & FAQ')->icon(Heroicon::OutlinedTrophy)->schema([
                    Repeater::make('prizes')->columns(3)->reorderable()->defaultItems(0)->maxItems(12)->addActionLabel('Add prize')
                        ->schema([
                            TextInput::make('title')->required()->maxLength(80),
                            TextInput::make('amount')->maxLength(40)->placeholder('e.g. ₹10,000'),
                            TextInput::make('description')->maxLength(200),
                        ]),
                    Repeater::make('faqs')->label('FAQ')->reorderable()->defaultItems(0)->maxItems(30)->addActionLabel('Add question')
                        ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                        ->collapsed()
                        ->schema([
                            TextInput::make('question')->required()->maxLength(200),
                            Textarea::make('answer')->required()->rows(3)->maxLength(2000),
                        ]),
                ]),
                Tab::make('Venue & travel')->icon(Heroicon::OutlinedMapPin)->schema([
                    Textarea::make('travel_info')->label('Travel & accommodation notes')->rows(6)->maxLength(5000),
                    Toggle::make('show_venue')->label('Show venue section'),
                    Toggle::make('show_contacts')->label('Show coordinators in the footer'),
                ]),
                Tab::make('SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->columns(2)->schema([
                    TextInput::make('seo_title')->label('Page title')->maxLength(70)
                        ->helperText('Shown in Google results and browser tabs. Defaults to the symposium name and tagline.'),
                    TextInput::make('seo_keywords')->label('Keywords')->maxLength(255)->placeholder('symposium, technical events, …'),
                    Textarea::make('seo_description')->label('Meta description')->rows(3)->maxLength(160)->columnSpanFull()
                        ->helperText('Up to 160 characters.'),
                    FileUpload::make('og_image')->label('Social share image')->image()->disk('public')->directory('content')->visibility('public')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)
                        ->helperText('1200 × 630 px. Used when the site is shared on WhatsApp, LinkedIn, etc.'),
                ]),
            ]),
        ]);
    }

    /**
     * Make sure every known section appears exactly once (new sections get appended).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $sections = [];

        foreach (FormData::from($data)->rows('sections') as $row) {
            $key = $row->string('key');

            if (isset(static::SECTIONS[$key]) && ! isset($sections[$key])) {
                $sections[$key] = ['key' => $key, 'enabled' => $row->bool('enabled', true)];
            }
        }

        foreach (array_keys(static::SECTIONS) as $key) {
            $sections[$key] ??= ['key' => $key, 'enabled' => true];
        }

        $data['sections'] = array_values($sections);

        return parent::mutateFormDataBeforeFill($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $input = FormData::from($data);
        $data['sections'] = array_values(array_filter(
            array_map(fn (FormData $s): array => ['key' => $s->string('key'), 'enabled' => $s->bool('enabled')], $input->rows('sections')),
            fn (array $s): bool => isset(static::SECTIONS[$s['key']]),
        ));

        foreach (['highlights', 'prizes', 'faqs'] as $list) {
            $data[$list] = array_values($input->section($list)->all());
        }

        return parent::mutateFormDataBeforeSave($data);
    }
}
