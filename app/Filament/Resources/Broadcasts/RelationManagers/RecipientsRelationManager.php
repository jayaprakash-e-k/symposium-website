<?php

namespace App\Filament\Resources\Broadcasts\RelationManagers;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Per-recipient delivery log of a sent announcement.
 */
class RecipientsRelationManager extends RelationManager
{
    protected static string $relationship = 'recipients';

    protected static ?string $title = 'Delivery log';

    protected static string|\BackedEnum|null $icon = Heroicon::OutlinedInboxStack;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var Broadcast $ownerRecord */
        return $ownerRecord->status !== 'draft' && Gate::allows('view', $ownerRecord);
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        /** @var Broadcast $ownerRecord */
        return $ownerRecord->failed_count > 0 ? number_format($ownerRecord->failed_count).' failed' : null;
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('email')
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')->searchable()->placeholder('—')->weight('medium'),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        BroadcastRecipient::SENT => 'success',
                        BroadcastRecipient::FAILED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('error')->placeholder('—')->limit(80)->wrap()->color('danger')
                    ->tooltip(fn (BroadcastRecipient $record): ?string => $record->error),
                TextColumn::make('attempts')->numeric()->alignEnd()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sent_at')->label('Delivered')->dateTime('d M Y, h:i A')->placeholder('—')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    BroadcastRecipient::SENT => 'Sent',
                    BroadcastRecipient::FAILED => 'Failed',
                    BroadcastRecipient::QUEUED => 'Queued',
                ]),
            ])
            ->headerActions([
                BroadcastResource::retryFailedAction(fn (): Broadcast => $this->getOwnerRecord()->refresh()),
            ])
            ->emptyStateHeading('No deliveries logged')
            ->emptyStateDescription('Recipients appear here as the announcement is sent.');
    }
}
