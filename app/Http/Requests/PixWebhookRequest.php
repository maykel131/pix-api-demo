<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PixWebhookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'charge_id' => ['required', 'uuid'],
            'end_to_end_id' => ['required', 'string', 'max:64'],
            'amount_cents' => ['required', 'integer', 'min:1'],
        ];
    }
}
