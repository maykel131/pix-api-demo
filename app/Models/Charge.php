<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use Database\Factories\ChargeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Charge extends Model
{
    /** @use HasFactory<ChargeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['amount_cents', 'description'];

    protected $attributes = ['status' => ChargeStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'status' => ChargeStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /** Código fictício: não é um BR Code válido e nenhum banco consegue pagá-lo. */
    public function pixCode(): string
    {
        return "PIX-DEMO-{$this->id}";
    }
}
