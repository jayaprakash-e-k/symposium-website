<?php

namespace App\Filament\Pages;

use App\Enums\RegistrationMode;
use App\Filament\Pages\Settings\ManageBranding;
use App\Models\Department;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\PaymentSettings;
use App\Settings\RegistrationSettings;
use App\Settings\ScheduleSettings;
use App\Settings\SetupSettings;
use App\Settings\SymposiumSettings;
use App\Support\FormData;
use App\Support\Money;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * First-run setup wizard. Until it is completed, staff with `settings.setup` are sent here
 * from every other panel page (see EnsureSetupComplete). It can be re-run at any time.
 *
 * @property-read Schema $form
 */
class Setup extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static ?string $slug = 'setup';

    protected static ?string $title = 'Set up your symposium';

    protected static bool $shouldRegisterNavigation = false;

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('settings.setup');
    }

    public function getSubheading(): ?string
    {
        return app(SetupSettings::class)->isComplete()
            ? 'Update the basics in one place. Everything can also be changed later under Settings.'
            : 'Welcome! Answer a few questions to get the website ready. You can change everything later under Settings.';
    }

    public function mount(): void
    {
        $this->form->fill($this->currentState());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('setup-form')
                ->livewireSubmitHandler('complete'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $hex = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return $schema->statePath('data')->components([
            Wizard::make([
                Step::make('College')
                    ->description('Name, logos & colours')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(2)
                    ->schema([
                        TextInput::make('branding.college_name')->label('College name')->required()->maxLength(200)
                            ->placeholder('e.g. Erode Sengunthar Engineering College'),
                        TextInput::make('branding.college_short_name')->label('Short name')->required()->maxLength(30)->placeholder('e.g. ESEC'),
                        TextInput::make('branding.college_tagline')->label('Tagline')->maxLength(150)->placeholder('e.g. An Autonomous Institution'),
                        TextInput::make('branding.college_website')->label('Website')->url()->maxLength(255)->placeholder('https://'),
                        Textarea::make('branding.college_address')->label('Address')->rows(3)->maxLength(500)->columnSpanFull(),
                        ManageBranding::logoUpload('branding.college_logo', 'College logo'),
                        ManageBranding::logoUpload('branding.accreditation_logo', 'Accreditation logo (e.g. NAAC)'),
                        ManageBranding::logoUpload('branding.symposium_logo', 'Symposium logo'),
                        ManageBranding::logoUpload('branding.favicon', 'Favicon')->maxSize(512),
                        Grid::make(3)->columnSpanFull()->schema([
                            ColorPicker::make('branding.primary_color')->label('Primary colour')->hex()->rules($hex)->required(),
                            ColorPicker::make('branding.secondary_color')->label('Secondary colour')->hex()->rules($hex)->required(),
                            ColorPicker::make('branding.accent_color')->label('Accent colour')->hex()->rules($hex)->required(),
                        ]),
                    ]),

                Step::make('Symposium')
                    ->description('Identity, venue & dates')
                    ->icon(Heroicon::OutlinedSparkles)
                    ->columns(2)
                    ->schema([
                        TextInput::make('symposium.name')->label('Symposium name')->required()->maxLength(80)->placeholder('e.g. TECHNOVA'),
                        TextInput::make('symposium.edition')->label('Edition')->required()->maxLength(20)->placeholder('e.g. 2K26'),
                        TextInput::make('symposium.tagline')->label('Tagline')->maxLength(150)->placeholder('A National Level Technical Symposium'),
                        TextInput::make('symposium.organizing_departments')->label('Organised by')->maxLength(200)->placeholder('e.g. Department of CSE & AI&DS'),
                        Textarea::make('symposium.description')->label('Short description')->rows(3)->maxLength(5000)->columnSpanFull(),
                        DateTimePicker::make('symposium.starts_at')->label('Starts at')->seconds(false)->native(false)->required(),
                        DateTimePicker::make('symposium.ends_at')->label('Ends at')->seconds(false)->native(false)->afterOrEqual('symposium.starts_at'),
                        TextInput::make('symposium.venue')->label('Venue')->maxLength(200),
                        TextInput::make('symposium.map_embed_url')->label('Google Maps embed URL')->url()->maxLength(1000)
                            ->rule('starts_with:https://www.google.com/maps/embed,https://maps.google.com/')
                            ->helperText('Google Maps → Share → Embed a map → copy the src URL.'),
                        TextInput::make('symposium.participant_code_prefix')->label('Participant ID prefix')->required()
                            ->regex('/^[A-Za-z]{2,6}$/')->maxLength(6)
                            ->helperText('2–6 letters, e.g. TNV → TNV0001.'),
                        Toggle::make('symposium.multi_department')->label('Several departments take part')->live()->inline(false)
                            ->helperText('Turn on if each department runs its own events under this website.'),
                    ]),

                Step::make('Departments')
                    ->description('Who is taking part')
                    ->icon(Heroicon::OutlinedRectangleGroup)
                    ->visible(fn (Get $get): bool => (bool) $get('symposium.multi_department'))
                    ->schema([
                        Repeater::make('departments')
                            ->hiddenLabel()
                            ->columns(3)
                            ->minItems(1)
                            ->maxItems(30)
                            ->reorderable()
                            ->addActionLabel('Add department')
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->helperText('Removing a department here does not delete it; use Symposium → Departments for that.')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('name')->required()->maxLength(150)->columnSpan(2),
                                TextInput::make('short_name')->label('Short name')->required()->maxLength(20)->placeholder('e.g. CSE'),
                                ColorPicker::make('color')->hex()->rule('regex:/^#[0-9a-fA-F]{6}$/'),
                                TextInput::make('head_name')->label('Head of department')->maxLength(150),
                                TextInput::make('contact_email')->email()->maxLength(150),
                                TextInput::make('contact_phone')->tel()->maxLength(20),
                            ]),
                    ]),

                Step::make('Dates')
                    ->description('Deadlines the site enforces')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('schedule.registration_opens_at')->label('Registration opens')->seconds(false)->native(false),
                        DateTimePicker::make('schedule.registration_closes_at')->label('Registration closes')->seconds(false)->native(false)
                            ->afterOrEqual('schedule.registration_opens_at'),
                        DateTimePicker::make('schedule.paper_submission_deadline')->label('Paper submission deadline')->seconds(false)->native(false),
                        DateTimePicker::make('schedule.feedback_opens_at')->label('Feedback opens')->seconds(false)->native(false),
                        DateTimePicker::make('schedule.results_announced_at')->label('Results announced')->seconds(false)->native(false),
                    ]),

                Step::make('Registration')
                    ->description('Fees & payments')
                    ->icon(Heroicon::OutlinedTicket)
                    ->columns(2)
                    ->schema([
                        Toggle::make('registration.registration_enabled')->label('Online registration enabled')->inline(false),
                        Select::make('registration.mode')->label('Registration mode')->options(RegistrationMode::class)->required()->native(false),
                        TextInput::make('registration.registration_fee')->label('Symposium registration fee')->prefix(fn (): string => Money::symbol())
                            ->numeric()->minValue(0)->maxValue(100000)->required()->helperText('0 = free'),
                        Toggle::make('registration.require_fee_before_event_registration')->label('Require the fee before event registration')->inline(false),
                        Toggle::make('registration.onspot_self_registration')->label('Allow on-spot self-registration (QR at the venue)')->inline(false),
                        Section::make('Online payments (optional)')
                            ->description('Skip this to collect fees at the desk. You can add Razorpay keys later under Settings → Payments.')
                            ->columnSpanFull()->columns(2)->collapsible()
                            ->schema([
                                Toggle::make('payments.online_payments_enabled')->label('Accept online payments')->live()->columnSpanFull(),
                                TextInput::make('payments.razorpay_key_id')->label('Razorpay key ID')->maxLength(100)
                                    ->regex('/^rzp_(test|live)_[A-Za-z0-9]+$/')
                                    ->visible(fn (Get $get): bool => (bool) $get('payments.online_payments_enabled')),
                                TextInput::make('payments.razorpay_key_secret')->label('Razorpay key secret')->password()->revealable()->maxLength(200)
                                    ->placeholder(fn (): string => filled(app(PaymentSettings::class)->razorpay_key_secret) ? '•••••••• (saved – leave blank to keep)' : 'Not set')
                                    ->visible(fn (Get $get): bool => (bool) $get('payments.online_payments_enabled')),
                            ]),
                    ]),

                Step::make('Contacts')
                    ->description('Shown on the website & e-mails')
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(2)
                    ->schema([
                        TextInput::make('contact.email')->label('Contact e-mail')->email()->maxLength(150),
                        TextInput::make('contact.phone')->label('Contact phone')->tel()->maxLength(20),
                        self::people('contact.faculty_coordinators', 'Faculty coordinators'),
                        self::people('contact.student_coordinators', 'Student coordinators'),
                        Repeater::make('contact.social_links')->label('Social links')->columns(2)->defaultItems(0)->maxItems(10)
                            ->columnSpanFull()->addActionLabel('Add link')
                            ->schema([
                                Select::make('platform')->required()->native(false)->options([
                                    'instagram' => 'Instagram', 'whatsapp' => 'WhatsApp', 'telegram' => 'Telegram', 'facebook' => 'Facebook',
                                    'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'website' => 'Website',
                                ]),
                                TextInput::make('url')->required()->url()->maxLength(500)->rule('starts_with:https://'),
                            ]),
                    ]),

                Step::make('Review')
                    ->description('Check & finish')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('review_college')->label('College')
                            ->state(fn (Get $get): string => trim(FormData::textOf($get('branding.college_name'), '—').' ('.FormData::textOf($get('branding.college_short_name')).')')),
                        TextEntry::make('review_symposium')->label('Symposium')
                            ->state(fn (Get $get): string => trim(FormData::textOf($get('symposium.name'), '—').' '.FormData::textOf($get('symposium.edition')))),
                        TextEntry::make('review_when')->label('When')
                            ->state(fn (Get $get): string => FormData::dateOf($get('symposium.starts_at'))?->format('l, j F Y · g:i A') ?? 'Not set'),
                        TextEntry::make('review_venue')->label('Venue')->state(fn (Get $get): string => FormData::textOf($get('symposium.venue')) ?: 'Not set'),
                        TextEntry::make('review_departments')->label('Departments')
                            ->state(fn (Get $get): string => FormData::boolOf($get('symposium.multi_department'))
                                ? (collect(FormData::from(['departments' => $get('departments')])->rows('departments'))
                                    ->map(fn (FormData $department): string => $department->string('short_name'))->filter()->implode(', ') ?: 'None yet')
                                : 'Single department'),
                        TextEntry::make('review_fee')->label('Registration fee')
                            ->state(fn (Get $get): string => FormData::numberOf($get('registration.registration_fee')) > 0
                                ? Money::format(Money::toPaise(FormData::numberOf($get('registration.registration_fee')))).(FormData::boolOf($get('payments.online_payments_enabled')) ? ' · online + desk' : ' · at the desk')
                                : 'Free'),
                        TextEntry::make('review_registration')->label('Registration')
                            ->state(fn (Get $get): string => FormData::boolOf($get('registration.registration_enabled')) ? 'Open online' : 'Closed online'),
                        TextEntry::make('review_note')->hiddenLabel()->columnSpanFull()
                            ->state('Next: add events, invite coordinators and fill in the website content. The dashboard will guide you.'),
                    ]),
            ])
                ->skippable(fn (): bool => app(SetupSettings::class)->isComplete())
                ->persistStepInQueryString()
                ->submitAction(new HtmlString(Blade::render(
                    '<x-filament::button type="submit" size="lg" icon="heroicon-o-check">'.e(__('Finish setup')).'</x-filament::button>'
                ))),
        ]);
    }

    private static function people(string $name, string $label): Repeater
    {
        return Repeater::make($name)->label($label)->columns(3)->reorderable()->defaultItems(0)->maxItems(10)
            ->columnSpanFull()->addActionLabel('Add person')
            ->schema([
                TextInput::make('name')->required()->maxLength(100),
                TextInput::make('phone')->tel()->maxLength(20),
                TextInput::make('role')->maxLength(100),
            ]);
    }

    public function complete(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = FormData::from($this->form->getState());

        DB::transaction(function () use ($data): void {
            $this->saveBranding($data->section('branding'));
            $this->saveSymposium($data->section('symposium'));

            if ($data->bool('symposium.multi_department')) {
                $this->saveDepartments($data->rows('departments'));
            }

            $this->saveSchedule($data->section('schedule'));
            $this->saveRegistration($data->section('registration'), $data->section('payments'));
            $this->saveContacts($data->section('contact'));

            $setup = app(SetupSettings::class);
            $setup->completed_at = CarbonImmutable::now();
            $setup->completed_by = auth()->user()?->id;
            $setup->save();
        });

        Notification::make()
            ->success()
            ->title('Your symposium is set up')
            ->body('Next, add events and invite coordinators.')
            ->send();

        $this->redirect(Dashboard::getUrl());
    }

    /**
     * @return array<string, mixed>
     */
    private function currentState(): array
    {
        $date = fn (?CarbonImmutable $value): ?string => $value?->format('Y-m-d H:i:s');
        $symposium = app(SymposiumSettings::class);
        $schedule = app(ScheduleSettings::class);
        $registration = app(RegistrationSettings::class);
        $payments = app(PaymentSettings::class);

        return [
            'branding' => app(BrandingSettings::class)->toArray(),
            'symposium' => [
                ...$symposium->toArray(),
                'starts_at' => $date($symposium->starts_at),
                'ends_at' => $date($symposium->ends_at),
            ],
            'departments' => Department::query()->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Department $d): array => $d->only(['id', 'name', 'short_name', 'color', 'head_name', 'contact_email', 'contact_phone']))
                ->all(),
            'schedule' => collect(['registration_opens_at', 'registration_closes_at', 'paper_submission_deadline', 'feedback_opens_at', 'results_announced_at'])
                ->mapWithKeys(fn (string $key): array => [$key => $date($schedule->{$key})])
                ->all(),
            'registration' => [
                'registration_enabled' => $registration->registration_enabled,
                'mode' => $registration->mode,
                'registration_fee' => $registration->registration_fee / 100,
                'require_fee_before_event_registration' => $registration->require_fee_before_event_registration,
                'onspot_self_registration' => $registration->onspot_self_registration,
            ],
            'payments' => [
                'online_payments_enabled' => $payments->online_payments_enabled,
                'razorpay_key_id' => $payments->razorpay_key_id,
                'razorpay_key_secret' => null,
            ],
            'contact' => app(ContactSettings::class)->toArray(),
        ];
    }

    private function saveBranding(FormData $data): void
    {
        $settings = app(BrandingSettings::class);

        foreach (['college_name', 'college_short_name', 'primary_color', 'secondary_color', 'accent_color'] as $key) {
            if ($data->has($key)) {
                $settings->{$key} = $data->string($key);
            }
        }

        foreach (['college_tagline', 'college_website', 'college_address', 'college_logo', 'accreditation_logo', 'symposium_logo', 'favicon'] as $key) {
            if ($data->has($key)) {
                $settings->{$key} = $data->nullableString($key);
            }
        }

        $settings->save();
    }

    private function saveSymposium(FormData $data): void
    {
        $settings = app(SymposiumSettings::class);

        foreach (['name', 'edition'] as $key) {
            if ($data->has($key)) {
                $settings->{$key} = $data->string($key);
            }
        }

        foreach (['tagline', 'organizing_departments', 'description', 'venue', 'map_embed_url'] as $key) {
            if ($data->has($key)) {
                $settings->{$key} = $data->nullableString($key);
            }
        }

        $settings->participant_code_prefix = strtoupper($data->string('participant_code_prefix'));
        $settings->starts_at = $data->date('starts_at');
        $settings->ends_at = $data->date('ends_at');
        $settings->multi_department = $data->bool('multi_department');
        $settings->save();
    }

    /**
     * Create or update departments (never deletes: events may belong to them).
     *
     * @param  list<FormData>  $rows
     */
    private function saveDepartments(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $attributes = [
                'name' => $row->string('name'),
                'short_name' => strtoupper($row->string('short_name')),
                'color' => $row->nullableString('color'),
                'head_name' => $row->nullableString('head_name'),
                'contact_email' => $row->nullableString('contact_email'),
                'contact_phone' => $row->nullableString('contact_phone'),
                'sort_order' => $index,
            ];

            $id = $row->nullableInt('id');
            $department = $id !== null ? Department::query()->whereKey($id)->first() : null;

            if ($department !== null) {
                $department->update($attributes);
            } else {
                Department::query()->create([...$attributes, 'is_active' => true]);
            }
        }
    }

    private function saveSchedule(FormData $data): void
    {
        $settings = app(ScheduleSettings::class);

        foreach (['registration_opens_at', 'registration_closes_at', 'paper_submission_deadline', 'feedback_opens_at', 'results_announced_at'] as $key) {
            if ($data->has($key)) {
                $settings->{$key} = $data->date($key);
            }
        }

        $settings->save();
    }

    private function saveRegistration(FormData $data, FormData $payments): void
    {
        $settings = app(RegistrationSettings::class);
        $settings->registration_enabled = $data->bool('registration_enabled');
        $settings->mode = $data->string('mode', RegistrationMode::Online->value);
        $settings->registration_fee = Money::toPaise($data->number('registration_fee'));
        $settings->require_fee_before_event_registration = $data->bool('require_fee_before_event_registration');
        $settings->onspot_self_registration = $data->bool('onspot_self_registration');
        $settings->save();

        $paymentSettings = app(PaymentSettings::class);
        $paymentSettings->online_payments_enabled = $payments->bool('online_payments_enabled');

        if ($paymentSettings->online_payments_enabled) {
            $paymentSettings->razorpay_key_id = $payments->nullableString('razorpay_key_id') ?? $paymentSettings->razorpay_key_id;

            $secret = $payments->nullableString('razorpay_key_secret');

            if ($secret !== null) {
                $paymentSettings->razorpay_key_secret = $secret;
            }
        }

        $paymentSettings->save();
    }

    private function saveContacts(FormData $data): void
    {
        $settings = app(ContactSettings::class);
        $settings->email = $data->nullableString('email');
        $settings->phone = $data->nullableString('phone');
        $settings->faculty_coordinators = self::contactRows($data->rows('faculty_coordinators'));
        $settings->student_coordinators = self::contactRows($data->rows('student_coordinators'));
        $settings->social_links = array_map(fn (FormData $link): array => [
            'platform' => $link->string('platform'),
            'url' => $link->string('url'),
        ], $data->rows('social_links'));
        $settings->save();
    }

    /**
     * @param  list<FormData>  $rows
     * @return list<array{name: string, phone: ?string, role: ?string}>
     */
    private static function contactRows(array $rows): array
    {
        return array_map(fn (FormData $person): array => [
            'name' => $person->string('name'),
            'phone' => $person->nullableString('phone'),
            'role' => $person->nullableString('role'),
        ], $rows);
    }
}
