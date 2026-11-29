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
     * Override for "Roles that must use two-factor authentication" (Settings → Security).
     * Unset (the default) = use the setting. When REQUIRE_TWO_FACTOR_ROLES is present in .env it
     * wins: a comma-separated list of role names, or an empty value to turn enforcement off.
     */
    'require_two_factor_roles' => env('REQUIRE_TWO_FACTOR_ROLES') === null
        ? null
        : array_values(array_filter(array_map('trim', explode(',', (string) env('REQUIRE_TWO_FACTOR_ROLES'))))),

    /*
     * Secret for the detailed /health output (uptime monitors). Without it /health only reports
     * ok / degraded / down.
     */
    'health_token' => env('HEALTH_CHECK_TOKEN'),

    /*
     * Chromium / Chrome binary used to render the generated poster (php artisan poster:generate).
     * Leave empty to auto-detect chromium, google-chrome or chrome-headless-shell on the PATH.
     */
    'poster_browser' => env('POSTER_BROWSER'),

    /*
     * Installed version (from the VERSION file at the project root).
     */
    'version' => trim((string) @file_get_contents(base_path('VERSION'))) ?: 'dev',
];
