<?php

use Spatie\Activitylog\Models\Activity;

return [

    /*
     * Audit log (spatie/laravel-activitylog). Entries are written by App\Providers\AuditServiceProvider.
     */
    'enabled' => env('ACTIVITY_LOGGER_ENABLED', true),

    /*
     * Fallback retention for `activitylog:clean`; the scheduled clean-up uses
     * Settings → Security → "Keep audit log for" instead.
     */
    'delete_records_older_than_days' => 365,

    'default_log_name' => 'model',

    'default_auth_driver' => null,

    'subject_returns_soft_deleted_models' => false,

    'activity_model' => Activity::class,

    'table_name' => env('ACTIVITY_LOGGER_TABLE_NAME', 'activity_log'),

    'database_connection' => env('ACTIVITY_LOGGER_DB_CONNECTION'),
];
