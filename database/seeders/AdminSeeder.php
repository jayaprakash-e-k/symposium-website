<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Creates the first super admin from ADMIN_NAME / ADMIN_EMAIL / ADMIN_PASSWORD in .env.
 * Everything else (college, symposium, dates…) is entered in the setup wizard after first login.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config()->array('symposium.admin');

        if (User::role(Role::SuperAdmin->value)->exists()) {
            $this->command?->info('A super admin already exists; skipping.');

            return;
        }

        $validator = Validator::make($config, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc'],
            'password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()],
        ], [
            'email.required' => 'Set ADMIN_EMAIL in .env.',
            'password.required' => 'Set ADMIN_PASSWORD in .env.',
        ]);

        if ($validator->fails()) {
            throw new RuntimeException('Cannot create the first admin: '.implode(' ', $validator->errors()->all()));
        }

        $admin = $validator->safe();

        $user = User::query()->create([
            'name' => $admin->string('name')->toString(),
            'email' => $admin->string('email')->lower()->toString(),
            'password' => $admin->string('password')->toString(),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(Role::SuperAdmin->value);

        $this->command?->info("Super admin {$user->email} created. Remove ADMIN_PASSWORD from .env now, then sign in to finish setup.");
    }
}
