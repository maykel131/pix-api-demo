<?php

namespace App\Console\Commands;

use App\Models\Charge;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SimulatePixPayment extends Command
{
    protected $signature = 'pix:pay {charge : ID da cobrança} {--times=1 : Quantas vezes enviar o mesmo aviso}';

    protected $description = 'Faz o papel do banco e envia o aviso de pagamento assinado';

    public function handle(): int
    {
        $charge = Charge::find($this->argument('charge'));

        if (! $charge) {
            $this->error('Cobrança não encontrada.');

            return self::FAILURE;
        }

        $body = json_encode([
            'charge_id' => $charge->id,
            'end_to_end_id' => 'E'.Str::random(31),
            'amount_cents' => $charge->amount_cents,
        ], JSON_THROW_ON_ERROR);

        $signature = hash_hmac('sha256', $body, (string) config('pix.webhook_secret'));

        for ($i = 1; $i <= (int) $this->option('times'); $i++) {
            $response = Http::withHeader('X-Pix-Signature', $signature)
                ->acceptJson()
                ->withBody($body, 'application/json')
                ->post(config('app.url').'/api/webhooks/pix');

            $this->line("Aviso {$i}: HTTP {$response->status()} {$response->body()}");
        }

        return self::SUCCESS;
    }
}
