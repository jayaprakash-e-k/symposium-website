<?php

namespace App\Listeners\Audit;

use App\Support\AuditLogger;
use App\Support\AuditSubjects;
use App\Support\FormData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Collection;
use Spatie\Permission\Events\PermissionAttachedEvent;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleAttachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Role assignments and role permission changes (spatie/laravel-permission events).
 *
 * syncRoles() / syncPermissions() detach everything and then attach the new set, so a detach is
 * held back until the matching attach arrives and the pair is written as one entry with the net
 * change. A detach with no attach after it (a plain removal) is written when the request ends.
 */
class RecordAccessChange
{
    /** @var array<string, array{model: Model, kind: string, removed: list<string>}> */
    private array $pending = [];

    private bool $flushScheduled = false;

    public function roleAttached(RoleAttachedEvent $event): void
    {
        $this->attached($event->model, 'roles', $this->names($event->rolesOrIds, Role::class));
    }

    public function roleDetached(RoleDetachedEvent $event): void
    {
        $this->detached($event->model, 'roles', $this->names($event->rolesOrIds, Role::class));
    }

    public function permissionAttached(PermissionAttachedEvent $event): void
    {
        $this->attached($event->model, 'permissions', $this->names($event->permissionsOrIds, Permission::class));
    }

    public function permissionDetached(PermissionDetachedEvent $event): void
    {
        $this->detached($event->model, 'permissions', $this->names($event->permissionsOrIds, Permission::class));
    }

    /**
     * Write removals that were never followed by an attach.
     */
    public function flush(): void
    {
        foreach ($this->pending as $key => $change) {
            unset($this->pending[$key]);
            $this->write($change['model'], $change['kind'], [], $change['removed']);
        }
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            RoleAttachedEvent::class => 'roleAttached',
            RoleDetachedEvent::class => 'roleDetached',
            PermissionAttachedEvent::class => 'permissionAttached',
            PermissionDetachedEvent::class => 'permissionDetached',
        ];
    }

    /**
     * @param  list<string>  $names
     */
    private function attached(Model $model, string $kind, array $names): void
    {
        $key = $this->key($model, $kind);
        $removed = $this->pending[$key]['removed'] ?? [];
        unset($this->pending[$key]);

        $this->write($model, $kind, array_values(array_diff($names, $removed)), array_values(array_diff($removed, $names)));
    }

    /**
     * @param  list<string>  $names
     */
    private function detached(Model $model, string $kind, array $names): void
    {
        $key = $this->key($model, $kind);
        $this->pending[$key] = [
            'model' => $model,
            'kind' => $kind,
            'removed' => array_values(array_unique([...($this->pending[$key]['removed'] ?? []), ...$names])),
        ];

        if (! $this->flushScheduled) {
            $this->flushScheduled = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    /**
     * @param  list<string>  $added
     * @param  list<string>  $removed
     */
    private function write(Model $model, string $kind, array $added, array $removed): void
    {
        if ($added === [] && $removed === []) {
            return;
        }

        $what = $model instanceof Role ? 'Role permissions changed' : AuditSubjects::typeLabel($model::class).' '.$kind.' changed';

        AuditLogger::log(AuditLogger::LOG_ACCESS, $kind.'_changed', $what, $model, [
            'label' => AuditSubjects::label($model),
            'added' => $added,
            'removed' => $removed,
        ]);
    }

    private function key(Model $model, string $kind): string
    {
        return $model::class.'#'.FormData::textOf($model->getKey()).'#'.$kind;
    }

    /**
     * @param  class-string<Model>  $class
     * @return list<string>
     */
    private function names(mixed $items, string $class): array
    {
        $items = $items instanceof Collection ? $items->all() : (is_iterable($items) ? collect($items)->all() : [$items]);
        $names = [];
        $ids = [];

        foreach ($items as $item) {
            if ($item instanceof Model) {
                $names[] = FormData::textOf($item->getAttribute('name'));
            } elseif (is_int($item) || (is_string($item) && ctype_digit($item))) {
                $ids[] = (int) $item;
            } elseif (is_string($item)) {
                $names[] = $item;
            }
        }

        if ($ids !== []) {
            $names = [...$names, ...array_filter($class::query()->whereKey($ids)->pluck('name')->all(), is_string(...))];
        }

        sort($names);

        return array_values(array_unique($names));
    }
}
