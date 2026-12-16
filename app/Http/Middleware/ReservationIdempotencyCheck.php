<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ReservationIdempotencyCheck
{
    public function handle(Request $request, Closure $next)
    {
        $key = $request->header('Idempotency-Key');
        if (!$key) {
            abort(400, 'Idempotency header missing');
        }
        if (! Cache::add($key, true, now()->addMinutes(30))) {
            abort(409, 'Request already processing');
        }
        return $next($request);
    }
}