<?php

namespace Tests\Feature\Auth;

use App\Models\Coordinator;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UnifiedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_for_every_role(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Participants, coordinators and organisers all sign in here.')
            ->assertSee('name="password"', false);
    }

    public function test_each_role_is_routed_to_the_right_place_after_signing_in(): void
    {
        $cases = [
            [User::factory()->superAdmin()->create(['password' => 'secret123']), '/admin'],
            [User::factory()->admin()->create(['password' => 'secret123']), '/admin'],
            [Coordinator::factory()->create()->user, '/admin'],
            [Participant::factory()->create()->user, route('dashboard')],
        ];

        foreach ($cases as [$user, $expected]) {
            $user->forceFill(['password' => 'secret123'])->save();
            $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect($expected);
            $this->post('/logout');
        }
    }

    public function test_staff_with_a_custom_role_without_panel_access_do_not_reach_the_admin_panel(): void
    {
        $role = Role::create(['name' => 'guest-judge', 'guard_name' => 'web']);
        $user = User::factory()->create(['password' => 'secret123']);
        $user->assignRole($role);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_failed_login_shows_a_generic_message(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        // Same message whether or not the account exists (no account enumeration).
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'nope'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }
}
