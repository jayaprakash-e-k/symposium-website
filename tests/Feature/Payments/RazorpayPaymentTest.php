<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use App\Settings\PaymentSettings;
use App\Settings\RegistrationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\FakeRazorpayGateway;
use Tests\TestCase;

class RazorpayPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test_key_secret';

    private const WEBHOOK_SECRET = 'test_webhook_secret';

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->settings(PaymentSettings::class, [
            'online_payments_enabled' => true,
            'razorpay_key_id' => 'rzp_test_key',
            'razorpay_key_secret' => self::SECRET,
            'razorpay_webhook_secret' => self::WEBHOOK_SECRET,
        ]);
        $this->settings(RegistrationSettings::class, ['registration_enabled' => true, 'mode' => 'online', 'registration_fee' => 20000]);
        $this->app->bind(PaymentGateway::class, FakeRazorpayGateway::class);
    }

    private function startRegistrationFee(Participant $participant): Payment
    {
        $this->actingAs($participant->user)->post(route('payments.registration-fee'))->assertRedirect();

        return Payment::query()->latest('id')->firstOrFail();
    }

    public function test_registration_fee_order_is_created_with_the_server_side_amount(): void
    {
        $participant = Participant::factory()->create();

        $payment = $this->startRegistrationFee($participant);

        $this->assertSame(20000, $payment->amount);
        $this->assertSame(PaymentStatus::Created, $payment->status);
        $this->assertNotNull($payment->gateway_order_id);
        $this->actingAs($participant->user)->get(route('payments.checkout', $payment))->assertOk()->assertSee('checkout.razorpay.com', false);
    }

    public function test_forged_signature_is_rejected_and_valid_signature_marks_paid(): void
    {
        $participant = Participant::factory()->create();
        $payment = $this->startRegistrationFee($participant);

        $this->actingAs($participant->user)->post(route('payments.callback'), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => 'pay_forged',
            'razorpay_signature' => 'deadbeef',
        ])->assertSessionHasErrors('general');
        $this->assertSame(PaymentStatus::Created, $payment->fresh()->status);

        $signature = hash_hmac('sha256', $payment->gateway_order_id.'|pay_real', self::SECRET);
        $this->actingAs($participant->user)->post(route('payments.callback'), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => 'pay_real',
            'razorpay_signature' => $signature,
        ])->assertRedirect(route('payments.index'));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertNotNull($participant->fresh()->fee_paid_at);
    }

    public function test_a_participant_cannot_complete_or_view_someone_elses_order(): void
    {
        $owner = Participant::factory()->create();
        $payment = $this->startRegistrationFee($owner);
        $attacker = Participant::factory()->create();

        $this->actingAs($attacker->user)->get(route('payments.checkout', $payment))->assertNotFound();

        $signature = hash_hmac('sha256', $payment->gateway_order_id.'|pay_x', self::SECRET);
        $this->actingAs($attacker->user)->post(route('payments.callback'), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => 'pay_x',
            'razorpay_signature' => $signature,
        ])->assertSessionHasErrors('general');

        $this->assertNull($attacker->fresh()->fee_paid_at);
    }

    public function test_paid_event_registration_waits_for_payment_then_confirms(): void
    {
        $event = Event::factory()->paid(15000)->create();
        $participant = Participant::factory()->create();

        $this->actingAs($participant->user)->post(route('events.register', $event))->assertSessionHasNoErrors();
        $registration = EventRegistration::query()->firstOrFail();
        $this->assertSame(RegistrationStatus::PendingPayment, $registration->status);

        $this->actingAs($participant->user)->post(route('payments.event-fee', $registration))->assertRedirect();
        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->assertSame(15000, $payment->amount);

        $this->actingAs($participant->user)->post(route('payments.callback'), [
            'razorpay_order_id' => $payment->gateway_order_id,
            'razorpay_payment_id' => 'pay_evt',
            'razorpay_signature' => hash_hmac('sha256', $payment->gateway_order_id.'|pay_evt', self::SECRET),
        ]);

        $this->assertSame(RegistrationStatus::Confirmed, $registration->fresh()->status);
    }

    public function test_webhook_requires_a_valid_signature_checks_amount_and_is_idempotent(): void
    {
        $participant = Participant::factory()->create();
        $payment = $this->startRegistrationFee($participant);

        $body = fn (int $amount) => json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_wh', 'order_id' => $payment->gateway_order_id, 'amount' => $amount]]]]);
        $send = fn (string $json, string $signature) => $this->call('POST', route('webhooks.razorpay'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => $signature], $json);

        $send($body(20000), 'invalid')->assertStatus(400);
        $this->assertSame(PaymentStatus::Created, $payment->fresh()->status);

        $tampered = $body(100);
        $send($tampered, hash_hmac('sha256', $tampered, self::WEBHOOK_SECRET))->assertOk();
        $this->assertSame(PaymentStatus::Created, $payment->fresh()->status, 'amount mismatch must not mark paid');

        $valid = $body(20000);
        $send($valid, hash_hmac('sha256', $valid, self::WEBHOOK_SECRET))->assertOk();
        $send($valid, hash_hmac('sha256', $valid, self::WEBHOOK_SECRET))->assertOk();

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(1, Payment::query()->where('status', PaymentStatus::Paid)->count());
    }

    public function test_online_payment_is_unavailable_when_disabled(): void
    {
        $this->settings(PaymentSettings::class, ['online_payments_enabled' => false]);
        $participant = Participant::factory()->create();

        $this->actingAs($participant->user)->post(route('payments.registration-fee'))->assertSessionHasErrors('general');
        $this->assertDatabaseCount('payments', 0);
    }
}
