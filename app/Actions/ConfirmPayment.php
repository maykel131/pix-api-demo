<?php

namespace App\Actions;

use App\Enums\ChargeStatus;
use App\Models\Charge;
use Illuminate\Database\UniqueConstraintViolationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ConfirmPayment
{
    /**
     * Retorna true se a cobrança foi paga agora e false se o aviso era repetido.
     */
    public function handle(Charge $charge, string $endToEndId, int $amountCents): bool
    {
        if ($amountCents !== $charge->amount_cents) {
            throw new UnprocessableEntityHttpException('Paid amount does not match the charge.');
        }

        try {
            // A condição e a atualização vão no mesmo comando SQL. Se dois avisos
            // chegarem juntos, só um deles encontra a cobrança ainda pendente.
            $updated = Charge::whereKey($charge->id)
                ->where('status', ChargeStatus::Pending)
                ->update([
                    'status' => ChargeStatus::Paid,
                    'end_to_end_id' => $endToEndId,
                    'paid_at' => now(),
                ]);
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException('This payment was already used for another charge.');
        }

        $charge->refresh();

        if ($updated === 0 && $charge->end_to_end_id !== $endToEndId) {
            throw new ConflictHttpException('This charge was already paid by another payment.');
        }

        return $updated === 1;
    }
}
