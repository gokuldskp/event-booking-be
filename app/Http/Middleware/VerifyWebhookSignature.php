<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $signature = $request->header('X-Webhook-Sign');
        $secret = (string) config('services.payment.webhook_secret'); // TODO: move to env

        if (! $signature || !$secret) {
            abort(403, 'Forbidden');
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            abort(403, 'Invalid signature');
        }

        return $next($request);
    }
}
