<?php

namespace App\Filament\Pages\Settings;

use App\Services\Payments\PaymentGateway;
use App\Settings\PaymentSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ManagePayments extends AdminSettingsPage
{
    protected static string $settings = PaymentSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?int $navigationSort = 6;

    protected static string $permission = 'settings.payments';

    protected static ?string $slug = 'settings/payments';

    protected static ?string $title = 'Payments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Online payments (Razorpay)')
                ->description('Leave the key fields empty to fall back to RAZORPAY_* values in .env. Secrets are stored encrypted and never shown again.')
                ->columns(2)->columnSpanFull()->schema([
                    Toggle::make('online_payments_enabled')->columnSpanFull(),
                    TextInput::make('razorpay_key_id')->label('Key ID')->maxLength(100)->regex('/^rzp_(test|live)_[A-Za-z0-9]+$/'),
                    TextInput::make('razorpay_key_secret')->label('Key secret')->password()->revealable()->maxLength(200)
                        ->placeholder(fn (): string => filled(app(PaymentSettings::class)->razorpay_key_secret) ? '•••••••• (saved – leave blank to keep)' : 'Not set'),
                    TextInput::make('razorpay_webhook_secret')->label('Webhook secret')->password()->revealable()->maxLength(200)
                        ->placeholder(fn (): string => filled(app(PaymentSettings::class)->razorpay_webhook_secret) ? '•••••••• (saved – leave blank to keep)' : 'Not set')
                        ->helperText('Webhook URL: '.route('webhooks.razorpay').' (events: payment.captured, order.paid)'),
                ]),
        ]);
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Never send stored secrets to the browser.
        $data['razorpay_key_secret'] = null;
        $data['razorpay_webhook_secret'] = null;

        return parent::mutateFormDataBeforeFill($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(PaymentSettings::class);

        foreach (['razorpay_key_secret', 'razorpay_webhook_secret'] as $secret) {
            if (blank($data[$secret] ?? null)) {
                $data[$secret] = $current->{$secret};
            }
        }

        $data['razorpay_key_id'] = filled($data['razorpay_key_id'] ?? null) ? $data['razorpay_key_id'] : null;

        return parent::mutateFormDataBeforeSave($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('testConnection')
                ->label('Test connection')
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action(function (PaymentGateway $gateway): void {
                    if (! $gateway->isAvailable()) {
                        Notification::make()->warning()->title('Online payments are disabled or keys are missing. Save the settings first.')->send();

                        return;
                    }

                    try {
                        $order = $gateway->createOrder(100, 'connection-test', ['purpose' => 'connection-test']);
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->danger()->title('Connection failed')->body('Razorpay rejected the request. Check the key ID and secret.')->send();

                        return;
                    }

                    Notification::make()->success()->title('Connected to Razorpay')->body('Test order '.$order['id'].' created.')->send();
                }),
        ];
    }
}
