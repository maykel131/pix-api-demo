<?php

namespace App\Http\Resources;

use App\Models\Charge;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Charge */
class ChargeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount_cents' => $this->amount_cents,
            'description' => $this->description,
            'status' => $this->status,
            'pix_code' => $this->pixCode(),
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
        ];
    }
}
