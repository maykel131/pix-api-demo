<?php

namespace Tests\Feature;

use App\Enums\ChargeStatus;
use App\Models\Charge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PixWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirms_a_payment(): void
    {
        $charge = Charge::factory()->create();

        $this->notify($charge)->assertOk()->assertExactJson(['result' => 'confirmed']);

        $charge->refresh();
        $this->assertSame(ChargeStatus::Paid, $charge->status);
        $this->assertSame('E1', $charge->end_to_end_id);
        $this->assertNotNull($charge->paid_at);
    }

    public function test_repeated_notification_is_processed_only_once(): void
    {
        $charge = Charge::factory()->create();

        $this->notify($charge)->assertOk();
        $paidAt = $charge->refresh()->paid_at;

        $this->travel(5)->minutes();

        $this->notify($charge)->assertOk()->assertExactJson(['result' => 'already_processed']);
        $this->assertEquals($paidAt, $charge->refresh()->paid_at);
    }

    public function test_rejects_a_different_payment_for_a_paid_charge(): void
    {
        $charge = Charge::factory()->create();

        $this->notify($charge)->assertOk();
        $this->notify($charge, ['end_to_end_id' => 'E2'])->assertConflict();

        $this->assertSame('E1', $charge->refresh()->end_to_end_id);
    }

    public function test_one_payment_cannot_pay_two_charges(): void
    {
        [$first, $second] = Charge::factory()->count(2)->create();

        $this->notify($first)->assertOk();
        $this->notify($second)->assertConflict();

        $this->assertSame(ChargeStatus::Pending, $second->refresh()->status);
    }

    public function test_rejects_a_different_amount(): void
    {
        $charge = Charge::factory()->create();

        $this->notify($charge, ['amount_cents' => 1])->assertUnprocessable();

        $this->assertSame(ChargeStatus::Pending, $charge->refresh()->status);
    }

    public function test_rejects_an_invalid_signature(): void
    {
        $charge = Charge::factory()->create();

        $this->notify($charge, signature: 'invalid')->assertUnauthorized();
        $this->notify($charge, signature: '')->assertUnauthorized();

        $this->assertSame(ChargeStatus::Pending, $charge->refresh()->status);
    }

    public function test_refuses_notifications_when_the_secret_is_missing(): void
    {
        config(['pix.webhook_secret' => null]);
        $charge = Charge::factory()->create();

        $this->notify($charge)->assertInternalServerError();

        $this->assertSame(ChargeStatus::Pending, $charge->refresh()->status);
    }

    public function test_returns_404_for_unknown_charge(): void
    {
        $this->notify(Charge::factory()->make(), ['charge_id' => (string) Str::uuid()])
            ->assertNotFound();
    }

    private function notify(Charge $charge, array $overrides = [], ?string $signature = null): TestResponse
    {
        $payload = [
            'charge_id' => $charge->id,
            'end_to_end_id' => 'E1',
            'amount_cents' => $charge->amount_cents,
            ...$overrides,
        ];

        $signature ??= hash_hmac('sha256', json_encode($payload), (string) config('pix.webhook_secret'));

        return $this->postJson('/api/webhooks/pix', $payload, ['X-Pix-Signature' => $signature]);
    }
}
