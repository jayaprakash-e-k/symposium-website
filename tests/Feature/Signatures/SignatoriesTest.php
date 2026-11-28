<?php

namespace Tests\Feature\Signatures;

use App\Enums\Role;
use App\Filament\Resources\Signatories\Pages\ManageSignatories;
use App\Filament\Resources\Signatories\SignatoryResource;
use App\Models\Signatory;
use App\Models\User;
use App\Services\Signatures\SignatureDrawing;
use App\Services\Signatures\SignatureImages;
use App\Settings\SignatureSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SignatoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function coordinator(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::Coordinator->value);

        return $user->refresh();
    }

    public function test_admin_adds_a_signatory_and_the_image_stays_private(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());
        $png = UploadedFile::fake()->createWithContent('signature.png', SignatureDrawing::png('Dr. Asha'));

        Livewire::test(ManageSignatories::class)
            ->callAction('create', ['name' => 'Dr. Asha Rao', 'designation' => 'Principal', 'is_active' => true, 'signature_path' => $png])
            ->assertHasNoActionErrors();

        $signatory = Signatory::query()->sole();
        $this->assertSame('Principal', $signatory->designation);
        $this->assertStringStartsWith(Signatory::DIRECTORY.'/', $signatory->signature_path);
        Storage::disk('local')->assertExists($signatory->signature_path);
        Storage::disk('public')->assertMissing($signatory->signature_path);
        $this->assertStringStartsWith('data:image/png;base64,', app(SignatureImages::class)->dataUri($signatory));
    }

    public function test_only_permitted_staff_see_signatures_and_their_images(): void
    {
        $signatory = Signatory::factory()->create();

        $this->get(route('signatures.image', $signatory))->assertRedirect(route('login'));

        $this->actingAs($this->coordinator())->get(SignatoryResource::getUrl())->assertForbidden();
        $this->get(route('signatures.image', $signatory))->assertForbidden();

        $participant = User::factory()->create();
        $this->actingAs($participant)->get(route('signatures.image', $signatory))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create()->refresh());
        $this->get(SignatoryResource::getUrl())->assertOk()->assertSee($signatory->name);
        $this->get(route('signatures.image', $signatory))->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_where_signatures_are_used_accepts_only_active_signatories_within_limits(): void
    {
        $this->actingAs(User::factory()->admin()->create()->refresh());
        [$a, $b, $c, $d, $e] = Signatory::factory()->count(5)->create()->all();
        $inactive = Signatory::factory()->inactive()->create();

        Livewire::test(ManageSignatories::class)
            ->callAction('usage', ['certificate_signatory_ids' => [['id' => $a->id], ['id' => $inactive->id]], 'letter_signatory_ids' => [], 'receipt_signatory_id' => null])
            ->assertHasActionErrors(['certificate_signatory_ids']);

        Livewire::test(ManageSignatories::class)
            ->callAction('usage', ['certificate_signatory_ids' => [['id' => $a->id], ['id' => $b->id], ['id' => $c->id], ['id' => $d->id], ['id' => $e->id]], 'letter_signatory_ids' => [['id' => $a->id], ['id' => $b->id], ['id' => $c->id]], 'receipt_signatory_id' => null])
            ->assertHasActionErrors(['certificate_signatory_ids', 'letter_signatory_ids']);

        Livewire::test(ManageSignatories::class)
            ->callAction('usage', ['certificate_signatory_ids' => [['id' => $b->id], ['id' => $a->id]], 'letter_signatory_ids' => [['id' => $c->id]], 'receipt_signatory_id' => $d->id])
            ->assertHasNoActionErrors();

        $settings = app(SignatureSettings::class)->refresh();
        $this->assertSame([$b->id, $a->id], $settings->certificate_signatory_ids);
        $this->assertSame([$c->id], $settings->letter_signatory_ids);
        $this->assertSame($d->id, $settings->receipt_signatory_id);
        $this->assertSame([$b->id, $a->id], app(SignatureImages::class)->configuredIds('certificate'));
    }

    public function test_removed_and_inactive_signatories_still_render_on_documents_issued_earlier(): void
    {
        $signatory = Signatory::factory()->create(['name' => 'Dr. Old Principal']);
        $this->settings(SignatureSettings::class, ['certificate_signatory_ids' => [['id' => $signatory->id]]]);

        $signatory->update(['is_active' => false]);
        $this->assertSame([], app(SignatureImages::class)->configuredIds('certificate'), 'inactive signatories are not used for new documents');

        $signatory->delete();
        $this->assertSoftDeleted($signatory);

        $resolved = app(SignatureImages::class)->forIds([$signatory->id]);
        $this->assertSame('Dr. Old Principal', $resolved[0]['name']);
        $this->assertNotNull($resolved[0]['image']);
        Storage::disk('local')->assertExists($signatory->signature_path);
    }

    public function test_files_that_are_not_images_are_never_embedded(): void
    {
        $signatory = Signatory::factory()->create();
        Storage::disk('local')->put($signatory->signature_path, '<svg onload="alert(1)"></svg>');

        $this->assertNull(app(SignatureImages::class)->dataUri($signatory->fresh()));
    }
}
