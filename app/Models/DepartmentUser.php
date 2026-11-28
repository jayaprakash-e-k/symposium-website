<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A staff member's assignment to a department (department admins). A pivot model so that attach,
 * detach and sync fire model events, which the audit log records.
 *
 * @property int $department_id
 * @property int $user_id
 */
class DepartmentUser extends Pivot
{
    protected $table = 'department_user';

    public $incrementing = true;
}
