<?php

namespace Tests\Feature\Settings;

use App\Enums\PhoneFormat;
use App\Enums\Role;
use App\Filament\Pages\Settings\ManageRegional;
use App\Filament\Pages\Settings\ManageRegistration;
use App\Filament\Pages\Settings\ManageSymposium;
use App\Models\User;
use App\Settings\RegionalSettings;
use App\Settings\RegistrationSettings;
use App\Settings\SymposiumSettings;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class RegionalAndFormOptionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Asha Kumar',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'college' => 'Sunrise Institute of Technology',
            'department' => 'CSE',
            'degree' => 'BE',
            'year_of_study' => 'III',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => '1',
            ...$overrides,
        ];
    }

    private function openRegistration(array $values = []): void
    {
        $this->settings(RegistrationSettings::class, ['registration_enabled' => true, 'mode' => 'online', ...$values]);
    }

    public function test_money_uses_the_configured_currency_and_locale(): void
    {
        $this->assertSame('₹250', Money::format(25000));

        $this->settings(RegionalSettings::class, ['currency' => 'USD', 'locale' => 'en_US']);

        $this->assertSame('$250', Money::format(25000));
        $this->assertSame('$12.50', Money::format(1250));
        $this->assertSame('$', Money::symbol());
        $this->assertSame('USD', Money::currency());
    }

    public function test_phone_validation_follows_the_configured_format(): void
    {
        Mail::fake();
        $this->openRegistration();
        $this->settings(RegionalSettings::class, ['phone_format' => PhoneFormat::International->value]);

        $this->post('/register', $this->payload(['phone' => 'not-a-phone']))->assertSessionHasErrors('phone');
        $this->post('/register', $this->payload(['phone' => '+447911123456']))->assertSessionHasNoErrors();

        $this->assertSame('+447911123456', User::query()->where('email', 'asha@example.com')->value('phone'));
    }

    public function test_registration_form_uses_configured_degrees_years_and_terms(): void
    {
        Mail::fake();
        $this->openRegistration([
            'degree_options' => ['B.Sc', 'M.Sc'],
            'year_options' => ['First', 'Second'],
            'terms_text' => 'I accept the Quantum code of conduct.',
        ]);

        $this->get('/register')
            ->assertOk()
            ->assertSee('B.Sc')
            ->assertSee('Second')
            ->assertSee('I accept the Quantum code of conduct.')
            ->assertDontSee('MTECH');

        $this->post('/register', $this->payload())->assertSessionHasErrors(['degree', 'year_of_study']);
        $this->post('/register', $this->payload(['degree' => 'B.Sc', 'year_of_study' => 'Second']))->assertSessionHasNoErrors();
    }

    public function test_participant_ids_use_the_configured_number_of_digits(): void
    {
        Mail::fake();
        $this->openRegistration();
        $this->settings(SymposiumSettings::class, ['participant_code_prefix' => 'QNT', 'participant_code_digits' => 6]);

        $this->post('/register', $this->payload())->assertSessionHasNoErrors();

        $this->assertMatchesRegularExpression('/^QNT\d{6}$/', User::query()->where('email', 'asha@example.com')->firstOrFail()->participant->code);
    }

    public function test_admin_can_update_regional_registration_and_certificate_settings(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ManageRegional::class)
            ->fillForm(['currency' => 'USD', 'locale' => 'en_US', 'phone_format' => PhoneFormat::Any->value])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(ManageRegional::class)
            ->fillForm(['currency' => 'XYZ'])
            ->call('save')
            ->assertHasFormErrors(['currency']);

        Livewire::test(ManageRegistration::class)
            ->fillForm(['degree_options' => [' BE ', 'BE', 'B.Arch'], 'year_options' => ['I', 'II'], 'terms_text' => 'I agree.'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(ManageSymposium::class)
            ->fillForm(['participant_code_digits' => 5, 'certificate_signatories' => ['Convener', 'Dean', 'Principal', 'Chairman', 'Extra']])
            ->call('save')
            ->assertHasNoFormErrors();

        $regional = app(RegionalSettings::class)->refresh();
        $this->assertSame('USD', $regional->currency);
        $this->assertSame(PhoneFormat::Any, $regional->phoneFormat());
        $this->assertSame(['BE', 'B.Arch'], app(RegistrationSettings::class)->refresh()->degree_options);

        $symposium = app(SymposiumSettings::class)->refresh();
        $this->assertSame(5, $symposium->participant_code_digits);
        $this->assertSame(['Convener', 'Dean', 'Principal', 'Chairman'], $symposium->certificate_signatories);
    }

    public function test_regional_settings_require_their_permission(): void
    {
        $coordinator = User::factory()->create();
        $coordinator->assignRole(Role::Coordinator->value);
        $this->actingAs($coordinator);

        $this->assertFalse(ManageRegional::canAccess());
    }
}
