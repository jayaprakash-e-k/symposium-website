<?php

namespace App\Providers;

use App\Listeners\Audit\ModelAuditObserver;
use App\Listeners\Audit\RecordAccessChange;
use App\Listeners\Audit\RecordAssignmentChange;
use App\Listeners\Audit\RecordAuthenticationEvent;
use App\Listeners\Audit\RecordSettingsChange;
use App\Listeners\Audit\UserSecurityObserver;
use App\Models\Broadcast;
use App\Models\Coordinator;
use App\Models\CoordinatorEvent;
use App\Models\Department;
use App\Models\DepartmentUser;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventResult;
use App\Models\GalleryImage;
use App\Models\PaperSubmission;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Speaker;
use App\Models\Sponsor;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event as Events;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\Permission\Models\Role;

/**
 * Wires the audit log: model observers, settings, sign-in and access events. Kept in one place so
 * models carry no audit code and the list of audited things is easy to review.
 */
class AuditServiceProvider extends ServiceProvider
{
    /**
     * Model => [events, ignored attributes].
     *
     * @return array<class-string<Model>, array{0: list<string>, 1: list<string>}>
     */
    public static function auditedModels(): array
    {
        $all = ['created', 'updated', 'deleted'];
        $createdDeleted = ['created', 'deleted'];

        return [
            Event::class => [$all, []],
            EventRegistration::class => [$all, []],
            EventResult::class => [$all, []],
            Participant::class => [$all, []],
            Payment::class => [$all, []],
            PaperSubmission::class => [$all, []],
            Department::class => [$all, []],
            Coordinator::class => [$all, []],
            EmailTemplate::class => [$all, []],
            // Sending updates the counters many times; "sent_at" being set is the event worth keeping.
            Broadcast::class => [$all, ['recipients_count', 'sent_count', 'failed_count']],
            Role::class => [$all, ['guard_name']],
            // Credentials and two-factor columns are covered by UserSecurityObserver (without values).
            User::class => [$all, ['password', 'remember_token', 'last_login_at', 'app_authentication_secret', 'app_authentication_recovery_codes', 'has_email_authentication']],
            GalleryImage::class => [$createdDeleted, []],
            Speaker::class => [$createdDeleted, []],
            Sponsor::class => [$createdDeleted, []],
            TeamMember::class => [$createdDeleted, []],
        ];
    }

    public function register(): void
    {
        $this->app->singleton(RecordAccessChange::class);

        // Role assignments and role permissions are recorded through spatie/laravel-permission's events.
        config(['permission.events_enabled' => true]);
    }

    public function boot(): void
    {
        // Listeners are bound to a configured observer instance (Model::observe() would resolve a fresh
        // instance by class name and lose the per-model settings).
        foreach (self::auditedModels() as $model => [$events, $ignore]) {
            $observer = new ModelAuditObserver($events, $ignore);

            foreach ($events as $event) {
                Events::listen("eloquent.{$event}: {$model}", fn (Model $record) => $observer->{$event}($record));
            }
        }

        User::observe(UserSecurityObserver::class);

        // Assignments go through pivot models, so attach, detach and sync (incl. Filament fields) fire these.
        $assignments = $this->app->make(RecordAssignmentChange::class);
        CoordinatorEvent::created(fn (CoordinatorEvent $pivot) => $assignments->coordinatorEvent($pivot, assigned: true));
        CoordinatorEvent::deleted(fn (CoordinatorEvent $pivot) => $assignments->coordinatorEvent($pivot, assigned: false));
        DepartmentUser::created(fn (DepartmentUser $pivot) => $assignments->departmentUser($pivot, assigned: true));
        DepartmentUser::deleted(fn (DepartmentUser $pivot) => $assignments->departmentUser($pivot, assigned: false));

        // Deleting an event, coordinator, department or staff member removes its assignments by database
        // cascade (no pivot events), so record them just before the delete.
        $logCoordinatorAssignments = fn (string $column, Model $record) => CoordinatorEvent::query()
            ->where($column, $record->getKey())->get()
            ->each(fn (CoordinatorEvent $pivot) => $assignments->coordinatorEvent($pivot, assigned: false));
        $logDepartmentAssignments = fn (string $column, Model $record) => DepartmentUser::query()
            ->where($column, $record->getKey())->get()
            ->each(fn (DepartmentUser $pivot) => $assignments->departmentUser($pivot, assigned: false));

        Event::deleting(fn (Event $event) => $logCoordinatorAssignments('event_id', $event));
        Coordinator::deleting(fn (Coordinator $coordinator) => $logCoordinatorAssignments('coordinator_id', $coordinator));
        Department::deleting(fn (Department $department) => $logDepartmentAssignments('department_id', $department));
        User::deleting(fn (User $user) => $logDepartmentAssignments('user_id', $user));

        Events::listen(SavingSettings::class, RecordSettingsChange::class);
        Events::subscribe(RecordAuthenticationEvent::class);
        Events::subscribe(RecordAccessChange::class);
    }
}
