<?php

namespace Tests;

use App\Settings\SetupSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Roles are seeded for every test that uses RefreshDatabase.
     */
    protected bool $seed = true;

    protected string $seeder = RoleSeeder::class;

    /**
     * Most tests run against a configured site; set false to test the first-run state.
     */
    protected bool $setupComplete = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Form tests post instantly; tests/Feature/Security/HoneypotTest.php covers the honeypot itself.
        config(['honeypot.enabled' => false]);

        // (The RefreshDatabase trait owns afterRefreshingDatabase(), so this lives in setUp.)
        if ($this->setupComplete && Schema::hasTable('settings')) {
            $this->settings(SetupSettings::class, ['completed_at' => CarbonImmutable::now()]);
        }
    }

    /**
     * Update typed settings for the current test.
     *
     * @template T of \Spatie\LaravelSettings\Settings
     *
     * @param  class-string<T>  $class
     * @param  array<string, mixed>  $values
     */
    protected function settings(string $class, array $values): void
    {
        $settings = app($class);

        foreach ($values as $key => $value) {
            $settings->{$key} = $value;
        }

        $settings->save();
    }
}
