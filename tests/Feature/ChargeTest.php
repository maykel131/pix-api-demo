<?php

namespace Tests\Feature;

use App\Models\Charge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChargeTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_pending_charge(): void
    {
        $response = $this->postJson('/api/charges', [
            'amount_cents' => 2590,
            'description' => 'Pedido 42',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.amount_cents', 2590)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.paid_at', null)
            ->assertJsonPath('data.pix_code', 'PIX-DEMO-'.$response->json('data.id'));

        $this->assertDatabaseCount('charges', 1);
    }

    #[DataProvider('invalidAmounts')]
    public function test_rejects_invalid_amounts(mixed $amount): void
    {
        $this->postJson('/api/charges', ['amount_cents' => $amount])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount_cents');

        $this->assertDatabaseEmpty('charges');
    }

    public static function invalidAmounts(): array
    {
        return [
            'missing' => [null],
            'zero' => [0],
            'negative' => [-100],
            'decimal' => [10.5],
            'text' => ['abc'],
        ];
    }

    public function test_client_cannot_create_an_already_paid_charge(): void
    {
        $this->postJson('/api/charges', ['amount_cents' => 100, 'status' => 'paid'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
    }

    public function test_shows_a_charge(): void
    {
        $charge = Charge::factory()->create();

        $this->getJson("/api/charges/{$charge->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $charge->id);
    }

    public function test_returns_404_for_unknown_charge(): void
    {
        $this->getJson('/api/charges/'.Str::uuid())->assertNotFound();
    }
}
