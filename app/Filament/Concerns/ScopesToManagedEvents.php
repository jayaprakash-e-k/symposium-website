<?php

namespace App\Filament\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Restricts resource queries to the events the signed-in staff member manages.
 */
trait ScopesToManagedEvents
{
    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected static function scopeToManagedEvents(Builder $query, string $column = 'event_id'): Builder
    {
        /** @var User|null $user */
        $user = auth()->user();

        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        $ids = $user->managedEventIds();

        return $ids === null ? $query : $query->whereIn($column, $ids->all());
    }
}
