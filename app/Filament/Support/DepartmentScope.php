<?php

namespace App\Filament\Support;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Models\Department;
use App\Models\User;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Department options and table filters for multi-department mode.
 */
class DepartmentScope
{
    /**
     * Departments the signed-in staff member may pick (all for unscoped staff, otherwise their own).
     *
     * @return array<int, string>
     */
    public static function options(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return Department::query()
            ->when($user !== null && ! $user->canManageAllEvents() ? $user : null, fn (Builder $q, User $user) => $q->whereIn('id', $user->departments()->select('departments.id')))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->mapWithKeys(fn (Department $department): array => [$department->id => $department->name])
            ->all();
    }

    /**
     * Filter records by the department of their event.
     *
     * @param  string|null  $eventRelation  relation path to the event (null when filtering events themselves)
     */
    public static function filter(?string $eventRelation = 'event'): SelectFilter
    {
        return SelectFilter::make('department')
            ->label('Department')
            ->options(fn (): array => static::options())
            ->visible(fn (): bool => DepartmentResource::isMultiDepartment())
            ->query(function (Builder $query, array $data) use ($eventRelation): Builder {
                if (blank($data['value'] ?? null)) {
                    return $query;
                }

                return $eventRelation === null
                    ? $query->where('department_id', $data['value'])
                    : $query->whereHas($eventRelation, fn (Builder $q) => $q->where('department_id', $data['value']));
            });
    }
}
