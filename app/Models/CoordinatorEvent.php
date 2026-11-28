<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A coordinator's assignment to an event. A pivot model so that attach, detach and sync fire
 * model events, which the audit log records.
 *
 * @property int $coordinator_id
 * @property int $event_id
 */
class CoordinatorEvent extends Pivot
{
    protected $table = 'coordinator_event';

    public $incrementing = true;
}
