<?php

namespace App\Filament\Pages\Settings;

use App\Settings\ScheduleSettings;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSchedule extends AdminSettingsPage
{
    protected static string $settings = ScheduleSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = 3;

    protected static string $permission = 'settings.schedule';

    protected static ?string $slug = 'settings/schedule';

    protected static ?string $title = 'Important dates';

    protected array $dateFields = ['registration_opens_at', 'registration_closes_at', 'paper_submission_deadline', 'feedback_opens_at', 'results_announced_at'];

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Deadlines')->description('These are enforced by the application.')->columns(2)->columnSpanFull()->schema([
                DateTimePicker::make('registration_opens_at')->seconds(false),
                DateTimePicker::make('registration_closes_at')->seconds(false)->afterOrEqual('registration_opens_at'),
                DateTimePicker::make('paper_submission_deadline')->seconds(false),
                DateTimePicker::make('feedback_opens_at')->seconds(false),
                DateTimePicker::make('results_announced_at')->seconds(false),
            ]),
            Section::make('Timeline shown on the website')->columnSpanFull()->schema([
                Repeater::make('milestones')->hiddenLabel()->columns(3)->reorderable()->defaultItems(0)->maxItems(20)
                    ->schema([
                        TextInput::make('label')->required()->maxLength(80),
                        DatePicker::make('date')->required(),
                        TextInput::make('description')->maxLength(200),
                    ]),
            ]),
        ]);
    }
}
