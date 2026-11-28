<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentMethod;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\Payment;
use App\Models\User;
use App\Services\PdfService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Finance';

    public static function getEloquentQuery(): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->with(['participant.user', 'recorder'])
            ->when($user === null, fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($user !== null, fn (Builder $q) => $q->scopes(['managedBy' => [$user]]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('participant.code')->label('ID')->searchable(),
                TextColumn::make('participant.user.name')->label('Participant')->searchable(),
                TextColumn::make('purpose')->badge(),
                TextColumn::make('amount')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->summarize(Sum::make()->label('Total')->formatStateUsing(fn ($state): string => Money::format((int) $state)))
                    ->sortable(),
                TextColumn::make('method')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('gateway_payment_id')->label('Gateway ID')->copyable()->toggleable(isToggledHiddenByDefault: true)->searchable(),
                TextColumn::make('reference')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('recorder.name')->label('Recorded by')->placeholder('Online')->toggleable(),
                TextColumn::make('paid_at')->dateTime('d M Y, h:i A')->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')->options(PaymentStatus::class)->default(PaymentStatus::Paid->value),
                SelectFilter::make('purpose')->options(PaymentPurpose::class),
                SelectFilter::make('method')->options(PaymentMethod::class),
                Filter::make('paid_between')
                    ->schema([DatePicker::make('from'), DatePicker::make('until')])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '<=', $date))),
            ])
            ->recordActions([static::receiptAction()]);
    }

    public static function receiptAction(): Action
    {
        return Action::make('receipt')
            ->label('Receipt')
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->color('gray')
            ->visible(fn (Payment $record): bool => $record->isPaid() && Gate::allows('receipt', $record))
            ->action(function (Payment $record, PdfService $pdf): StreamedResponse {
                Gate::authorize('receipt', $record);

                return response()->streamDownload(fn () => print ($pdf->paymentReceipt($record)->output()), PdfService::receiptFilename($record), ['Content-Type' => 'application/pdf']);
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
        ];
    }
}
