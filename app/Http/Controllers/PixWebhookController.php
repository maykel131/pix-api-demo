<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmPayment;
use App\Http\Requests\PixWebhookRequest;
use App\Models\Charge;
use Illuminate\Http\JsonResponse;

class PixWebhookController extends Controller
{
    public function __invoke(PixWebhookRequest $request, ConfirmPayment $confirmPayment): JsonResponse
    {
        $charge = Charge::findOrFail($request->validated('charge_id'));

        $confirmed = $confirmPayment->handle(
            $charge,
            $request->validated('end_to_end_id'),
            $request->integer('amount_cents'),
        );

        // O aviso repetido também recebe 200, para o banco parar de reenviar.
        return response()->json(['result' => $confirmed ? 'confirmed' : 'already_processed']);
    }
}
