<?php

namespace App\Actions;

use App\Enums\CoordinatorPosition;
use App\Enums\Role;
use App\Exceptions\DomainRuleException;
use App\Mail\CoordinatorInvitationMail;
use App\Models\Coordinator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Creates a coordinator account and e-mails a set-password link (never a plaintext password).
 */
class InviteCoordinator
{
    /**
     * The typed input for handle() from already-validated form data.
     *
     * @param  array<string, mixed>  $validated
     * @return array{name: string, email: string, phone: string|null, identifier: string|null, department: string|null, position: CoordinatorPosition|string, role: string|null, events: list<int>}
     */
    public static function input(array $validated): array
    {
        $optional = fn (string $key): ?string => filled($validated[$key] ?? null) ? (string) $validated[$key] : null;
        $position = $validated['position'] ?? '';

        return [
            'name' => (string) ($validated['name'] ?? ''),
            'email' => (string) ($validated['email'] ?? ''),
            'phone' => $optional('phone'),
            'identifier' => $optional('identifier'),
            'department' => $optional('department'),
            'position' => $position instanceof CoordinatorPosition ? $position : (string) $position,
            'role' => $optional('role'),
            'events' => array_values(array_map('intval', (array) ($validated['events'] ?? []))),
        ];
    }

    /**
     * @param  array{name: string, email: string, phone?: string|null, identifier?: string|null, department?: string|null, position: CoordinatorPosition|string, role?: string|null, events?: array<int, int>}  $data
     */
    public function handle(array $data): Coordinator
    {
        $role = $data['role'] ?? Role::Coordinator->value;
        $this->assertStaffRole($role);

        $coordinator = DB::transaction(function () use ($data, $role): Coordinator {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'] ?? null,
                'password' => Str::password(32),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($role);

            $coordinator = $user->coordinator()->create([
                'identifier' => $data['identifier'] ?? null,
                'department' => $data['department'] ?? null,
                'position' => $data['position'],
            ]);

            $coordinator->events()->sync($data['events'] ?? []);

            return $coordinator;
        });

        $this->sendInvitation($coordinator->user);

        return $coordinator;
    }

    public function sendInvitation(User $user): void
    {
        $token = Password::broker()->createToken($user);

        Mail::to($user)->send(new CoordinatorInvitationMail($user, $token));
    }

    /**
     * Coordinators may only receive roles that grant admin panel access (never super admin).
     */
    private function assertStaffRole(string $role): void
    {
        $model = RoleModel::findByName($role, 'web');

        if ($role === config('permissions.super_admin_role') || ! $model->hasPermissionTo('panel.access')) {
            throw new DomainRuleException("The role [{$role}] cannot be given to a coordinator.");
        }
    }
}
