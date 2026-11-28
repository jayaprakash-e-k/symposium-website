<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\FormData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin {email : Admin email address} {--name=Administrator : Display name}')]
#[Description('Create (or promote) a super admin account; the password is asked interactively')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(FormData::textOf($this->argument('email')));
        $password = FormData::textOf($this->secret('Password (min 12 characters)'));

        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email:rfc'],
            'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $user->name ?? (string) $this->option('name'), 'password' => $password, 'is_active' => true]);
        $user->email_verified_at ??= now();
        $user->save();
        $user->syncRoles([Role::SuperAdmin->value]);

        $this->info("Administrator {$email} is ready. Log in at ".url('/admin'));

        return self::SUCCESS;
    }
}
