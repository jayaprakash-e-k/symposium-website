<?php

namespace Tests\Feature\Auth;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Mail\TwoFactorResetMail;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class TwoFactorResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
    }

    private function staffWithTwoFactor(): User
    {
        $user = User::factory()->admin()->create(['remember_token' => 'old-token']);
        $provider = AppAuthentication::make();
        $provider->saveSecret($user, (new Google2FA)->generateSecretKey(16));
        $provider->saveRecoveryCodes($user, ['aaaaaaaaaa-bbbbbbbbbb']);
        $user->forceFill(['has_email_authentication' => true])->save();

        return $user->refresh();
    }

    public function test_a_super_admin_can_reset_someone_elses_two_factor(): void
    {
        Mail::fake();
        $target = $this->staffWithTwoFactor();
        $rememberToken = $target->getRememberToken();
        $admin = User::factory()->superAdmin()->create(['name' => 'Chief Admin']);
        $this->actingAs($admin);

        Livewire::test(ListUsers::class)
            ->assertActionVisible(TestAction::make('resetTwoFactor')->table($target))
            ->callAction(TestAction::make('resetTwoFactor')->table($target));

        $target->refresh();
        $this->assertFalse($target->hasTwoFactorEnabled());
        $this->assertNull($target->getAppAuthenticationSecret());
        $this->assertSame([], $target->getAppAuthenticationRecoveryCodes() ?? []);
        $this->assertFalse($target->hasEmailAuthentication());
        $this->assertNotSame($rememberToken, $target->getRememberToken());

        Mail::assertQueued(TwoFactorResetMail::class, fn (TwoFactorResetMail $mail): bool => $mail->hasTo($target->email) && $mail->resetBy === 'Chief Admin');

        $entry = Activity::query()->where('event', 'two_factor_reset')->sole();
        $this->assertTrue($entry->subject->is($target));
        $this->assertTrue($entry->causer->is($admin));
    }

    public function test_nobody_can_reset_their_own_two_factor_and_the_permission_is_required(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $provider = AppAuthentication::make();
        $provider->saveSecret($admin, (new Google2FA)->generateSecretKey(16));
        $this->actingAs($admin->refresh());

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->assertActionHidden('resetTwoFactor');

        // Administrators manage staff but do not hold users.reset_two_factor by default.
        $target = $this->staffWithTwoFactor();
        $administrator = User::factory()->admin()->create();
        $administrator->givePermissionTo('users.view');
        $this->actingAs($administrator);

        $this->assertFalse($administrator->can('users.reset_two_factor'));
        $this->assertFalse(UserResource::canResetTwoFactor($target));
        $this->assertTrue($target->refresh()->hasTwoFactorEnabled());
    }

    public function test_the_action_is_hidden_when_two_factor_is_not_set_up(): void
    {
        $target = User::factory()->admin()->create();
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListUsers::class)->assertActionHidden(TestAction::make('resetTwoFactor')->table($target));
    }
}
