<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Settings\RegistrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Spatie\Honeypot\EncryptedTime;
use Spatie\Honeypot\Events\SpamDetectedEvent;
use Tests\TestCase;

class HoneypotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['honeypot.enabled' => true, 'honeypot.amount_of_seconds' => 2]);
        Mail::fake();
        $this->settings(RegistrationSettings::class, ['registration_enabled' => true, 'mode' => 'online', 'onspot_self_registration' => true]);
    }

    /**
     * Honeypot fields as a human's browser submits them: empty trap field, form loaded a while ago.
     *
     * @return array<string, string>
     */
    private function human(): array
    {
        return ['my_name_x1y2' => '', 'valid_from' => (string) EncryptedTime::create(now()->subSeconds(30))];
    }

    /**
     * @return array<string, string>
     */
    private function registration(array $overrides = []): array
    {
        return [
            'name' => 'Asha Kumar', 'email' => 'asha@example.com', 'phone' => '9876543210', 'college' => 'Sunrise Institute',
            'department' => 'CSE', 'degree' => 'BE', 'year_of_study' => 'III', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'terms' => '1', ...$overrides,
        ];
    }

    public function test_public_forms_render_the_honeypot_fields(): void
    {
        foreach (['/register', '/login', '/forgot-password', '/contact', route('onspot.create')] as $url) {
            $this->get($url)->assertOk()->assertSee('name="my_name_', false)->assertSee('name="valid_from"', false);
        }
    }

    public function test_a_human_can_register(): void
    {
        $this->post('/register', [...$this->registration(), ...$this->human()])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'asha@example.com']);
    }

    public function test_bots_that_fill_the_trap_skip_the_fields_or_submit_too_fast_are_rejected(): void
    {
        Event::fake([SpamDetectedEvent::class]);

        $filled = [...$this->human(), 'my_name_x1y2' => 'http://spam.test'];
        $tooFast = [...$this->human(), 'valid_from' => (string) EncryptedTime::create(now()->addSeconds(2))];
        $forged = [...$this->human(), 'valid_from' => 'not-encrypted'];

        foreach ([$filled, [], $tooFast, $forged] as $honeypot) {
            $this->from('/register')
                ->post('/register', [...$this->registration(), ...$honeypot])
                ->assertRedirect('/register')
                ->assertSessionHasErrors('email')
                ->assertSessionHasInput('name', 'Asha Kumar')
                ->assertSessionMissing('_old_input.password');
        }

        $this->assertDatabaseCount('users', 0);
        Event::assertDispatchedTimes(SpamDetectedEvent::class, 4);
    }

    public function test_contact_and_onspot_forms_are_protected(): void
    {
        $message = ['name' => 'Eve', 'email' => 'eve@example.com', 'subject' => 'Hi', 'message' => 'Hello there, a question.'];

        $this->post('/contact', [...$message, 'my_name_a' => 'bot', 'valid_from' => 'x'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('contact_messages', 0);

        $this->post('/contact', [...$message, ...$this->human()])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 1);

        $this->post(route('onspot.store'), [...$this->registration(['email' => 'walkin@example.com'])])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'walkin@example.com']);
    }

    public function test_sign_in_checks_the_trap_field_but_not_the_timer(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $fresh = ['my_name_q' => '', 'valid_from' => (string) EncryptedTime::create(now()->addSeconds(2))];

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'password', 'my_name_q' => 'bot', 'valid_from' => 'x'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'password', ...$fresh]);
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(config('honeypot.valid_from_timestamp'), 'The timer setting is restored after the sign-in check.');
    }

    public function test_other_posts_are_not_affected(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }
}
