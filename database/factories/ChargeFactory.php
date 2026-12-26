<?php

namespace Database\Factories;

use App\Models\Charge;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Charge> */
class ChargeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'amount_cents' => 1500,
            'description' => 'Pedido de teste',
        ];
    }
}
