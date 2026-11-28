<?php

namespace App\Listeners\Audit;

use App\Models\Coordinator;
use App\Models\CoordinatorEvent;
use App\Models\Department;
use App\Models\DepartmentUser;
use App\Models\Event;
use App\Models\User;
use App\Support\AuditLogger;

/**
 * Records coordinators being assigned to / removed from events, and staff to / from departments.
 * The subject is the event or department; the person is in the properties.
 */
class RecordAssignmentChange
{
    public function coordinatorEvent(CoordinatorEvent $pivot, bool $assigned): void
    {
        $event = Event::query()->find($pivot->event_id);
        $coordinator = Coordinator::query()->with('user')->find($pivot->coordinator_id);
        $name = $coordinator?->user->name ?? '#'.$pivot->coordinator_id;

        AuditLogger::log(
            AuditLogger::LOG_ACCESS,
            $assigned ? 'assigned' : 'unassigned',
            $assigned
                ? "Coordinator {$name} assigned to ".($event->name ?? 'event #'.$pivot->event_id)
                : "Coordinator {$name} removed from ".($event->name ?? 'event #'.$pivot->event_id),
            $event,
            [
                'coordinator_id' => $pivot->coordinator_id,
                'coordinator' => $name,
                'user_id' => $coordinator?->user_id,
                'event_id' => $pivot->event_id,
            ],
        );
    }

    public function departmentUser(DepartmentUser $pivot, bool $assigned): void
    {
        $department = Department::query()->find($pivot->department_id);
        $user = User::query()->find($pivot->user_id);
        $name = $user->name ?? '#'.$pivot->user_id;

        AuditLogger::log(
            AuditLogger::LOG_ACCESS,
            $assigned ? 'assigned' : 'unassigned',
            $assigned
                ? "{$name} assigned to department ".($department->name ?? '#'.$pivot->department_id)
                : "{$name} removed from department ".($department->name ?? '#'.$pivot->department_id),
            $department,
            [
                'user_id' => $pivot->user_id,
                'user' => $name,
                'department_id' => $pivot->department_id,
            ],
        );
    }
}
