<?php

namespace App\Filament\Resources\TeamMembers\Pages;

use App\Enums\CoordinatorPosition;
use App\Enums\TeamGroup;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\FormData;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManageTeamMembers extends ManageRecords
{
    protected static string $resource = TeamMemberResource::class;

    public function getSubheading(): ?string
    {
        return 'People listed on the public Team page, grouped into sections. Drag to reorder.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importCoordinators')
                ->label('Import coordinators')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize(fn (): bool => Gate::allows('create', TeamMember::class))
                ->modalHeading('Import staff and coordinators')
                ->modalDescription('Creates a team card for each selected person, linked to their account. People already on the Team page are not listed.')
                ->modalSubmitActionLabel('Import')
                ->schema([
                    CheckboxList::make('users')
                        ->label('People')
                        ->options(fn (): array => static::importCandidates()->mapWithKeys(fn (User $user): array => [$user->id => $user->name.' — '.static::roleLabel($user)])->all())
                        ->searchable()
                        ->bulkToggleable()
                        ->columns(2)
                        ->required(),
                    Select::make('group')
                        ->label('Team page section')
                        ->placeholder('Automatic: faculty coordinators → Faculty advisors, others → Student coordinators / Organising committee')
                        ->options(TeamGroup::class)
                        ->native(false),
                ])
                ->action(function (array $data): void {
                    $count = static::import(array_values(array_map('intval', (array) ($data['users'] ?? []))), filled($data['group'] ?? null) ? ($data['group'] instanceof TeamGroup ? $data['group'] : TeamGroup::from($data['group'])) : null);

                    Notification::make()
                        ->title($count === 0 ? 'Nobody new to import' : "Imported {$count} ".str('person')->plural($count))
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Add member'),
        ];
    }

    /**
     * Staff with admin panel access who are not on the Team page yet.
     *
     * @return Collection<int, User>
     */
    public static function importCandidates(): Collection
    {
        return User::query()
            ->whereDoesntHave('participant')
            ->whereNotIn('id', TeamMember::query()->whereNotNull('user_id')->select('user_id'))
            ->with(['coordinator.events', 'roles'])
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => $user->is_active && $user->can('panel.access'))
            ->values();
    }

    /**
     * Create linked team cards; already-linked users are skipped (idempotent).
     *
     * @param  list<int>  $userIds
     */
    public static function import(array $userIds, ?TeamGroup $group = null): int
    {
        $allowed = static::importCandidates()->keyBy('id');
        $nextOrder = FormData::from(['v' => TeamMember::query()->max('sort_order')])->int('v');

        return DB::transaction(function () use ($userIds, $group, $allowed, &$nextOrder): int {
            $created = 0;

            foreach ($userIds as $id) {
                $user = $allowed->get($id);

                if ($user === null) {
                    continue;
                }

                TeamMember::query()->create([
                    'user_id' => $user->id,
                    'department_id' => $user->departments()->value('departments.id'),
                    'name' => $user->name,
                    'role' => static::roleLabel($user),
                    'group' => $group ?? static::defaultGroup($user),
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'sort_order' => ++$nextOrder,
                    'is_published' => true,
                ]);
                $created++;
            }

            return $created;
        });
    }

    public static function defaultGroup(User $user): TeamGroup
    {
        return match ($user->coordinator?->position) {
            CoordinatorPosition::Faculty => TeamGroup::FacultyAdvisors,
            CoordinatorPosition::Student => TeamGroup::StudentCoordinators,
            default => TeamGroup::Organising,
        };
    }

    public static function roleLabel(User $user): string
    {
        $events = $user->coordinator?->events->pluck('name')->take(2)->implode(', ');
        $role = $user->roles->pluck('name')
            ->map(fn (mixed $name): string => FormData::textOf(config('permissions.roles.'.FormData::textOf($name).'.label'), str(FormData::textOf($name))->headline()->toString()))
            ->first() ?? 'Organiser';

        return filled($events) ? "Coordinator · {$events}" : $role;
    }
}
