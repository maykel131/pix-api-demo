<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPixSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('pix.webhook_secret');

        // Sem segredo configurado, nenhum aviso é aceito.
        abort_if($secret === '', 500, 'Webhook secret is not configured.');

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        abort_unless(
            hash_equals($expected, (string) $request->header('X-Pix-Signature')),
            401,
            'Invalid signature.',
        );

        return $next($request);
    }
}
