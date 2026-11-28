<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;

/**
 * Accounts used only to capture the documentation screenshots (docs/tools/capture-screenshots.cjs).
 *
 * Never run this on a live site. It refuses to run in production.
 *
 *   php artisan db:seed --class=DocsAccountsSeeder
 *
 * - docs-admin@example.com: super admin without two-factor (the capture server runs with
 *   REQUIRE_TWO_FACTOR_ROLES= so it is not forced to set it up).
 * - docs-2fa@example.com: administrator with an authenticator app, for the challenge screens. Its
 *   secret is printed once; pass it to the capture script as DOCS_TOTP_SECRET.
 */
class DocsAccountsSeeder extends Seeder
{
    public const PASSWORD = 'Docs@12345';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DocsAccountsSeeder must not run in production.');
        }

        $admin = User::query()->updateOrCreate(['email' => 'docs-admin@example.com'], [
            'name' => 'Docs Super Admin',
            'phone' => '9000000098',
            'password' => self::PASSWORD,
            'is_active' => true,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->syncRoles([Role::SuperAdmin->value]);

        $twoFactor = User::query()->updateOrCreate(['email' => 'docs-2fa@example.com'], [
            'name' => 'Docs Two-Factor Admin',
            'phone' => '9000000099',
            'password' => self::PASSWORD,
            'is_active' => true,
        ]);
        $twoFactor->forceFill(['email_verified_at' => now()])->save();
        $twoFactor->syncRoles([Role::Admin->value]);

        $secret = (new Google2FA)->generateSecretKey(32);
        $twoFactor->saveAppAuthenticationSecret($secret);

        $this->command?->info('Docs accounts ready (password '.self::PASSWORD.').');
        $this->command?->line('DOCS_TOTP_SECRET='.$secret);
    }
}
