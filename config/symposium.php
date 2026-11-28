<?php

return [

    /*
     * First administrator, created by `php artisan db:seed` on a fresh install.
     * The password must be strong; the seeder refuses weak or missing values.
     */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
     * Lifetime of signed links encoded in QR codes (participant pass check-in), in days.
     */
    'checkin_link_days' => (int) env('CHECKIN_LINK_DAYS', 120),

    /*
     * Release checks for the System page: GitHub "owner/repo" of the open-source project.
     */
    'update_repository' => env('UPDATE_REPOSITORY'),

    /*
     * Installed version (from the VERSION file at the project root).
     */
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: 'dev',
];
