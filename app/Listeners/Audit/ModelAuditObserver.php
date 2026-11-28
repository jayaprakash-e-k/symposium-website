<?php

namespace App\Listeners\Audit;

use App\Support\AuditLogger;
use App\Support\AuditSubjects;
use Illuminate\Database\Eloquent\Model;

/**
 * Records created / updated / deleted for one model class (attached by AuditServiceProvider, so
 * models themselves stay free of audit code). Updates store only the attributes that changed, as
 * old → new pairs; ignored attributes (timestamps, counters, bookkeeping) never produce an entry.
 */
class ModelAuditObserver
{
    /** Attributes ignored for every model. */
    private const ALWAYS_IGNORED = ['created_at', 'updated_at', 'remember_token'];

    /**
     * @param  list<string>  $events  Which of created / updated / deleted to record.
     * @param  list<string>  $ignore  Attributes whose changes are not recorded.
     */
    public function __construct(
        private array $events = ['created', 'updated', 'deleted'],
        private array $ignore = [],
    ) {}

    public function created(Model $model): void
    {
        if (! in_array('created', $this->events, true)) {
            return;
        }

        $this->record($model, 'created', ['attributes' => $this->attributes($model->getAttributes())]);
    }

    public function updated(Model $model): void
    {
        if (! in_array('updated', $this->events, true)) {
            return;
        }

        $changed = array_keys($this->attributes($model->getChanges()));

        if ($changed === []) {
            return;
        }

        $current = $model->getAttributes();

        $this->record($model, 'updated', [
            'old' => collect($changed)->mapWithKeys(fn (string $key): array => [$key => $model->getRawOriginal($key)])->all(),
            'attributes' => collect($changed)->mapWithKeys(fn (string $key): array => [$key => $current[$key] ?? null])->all(),
        ]);
    }

    public function deleted(Model $model): void
    {
        if (! in_array('deleted', $this->events, true)) {
            return;
        }

        $this->record($model, 'deleted', ['old' => $this->attributes($model->getAttributes())]);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function record(Model $model, string $event, array $properties): void
    {
        AuditLogger::log(
            AuditLogger::LOG_MODEL,
            $event,
            AuditSubjects::typeLabel($model::class).' '.$event,
            $model,
            [...$properties, 'label' => AuditSubjects::label($model)],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function attributes(array $attributes): array
    {
        return collect($attributes)
            ->except([...self::ALWAYS_IGNORED, ...$this->ignore])
            ->all();
    }
}
