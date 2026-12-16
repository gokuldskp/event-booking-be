<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ReservationController extends Controller
{
    public function index(string $eventId)
    {
        return Reservation::where('event_id', $eventId)
            ->get();
    }

    public function store(
        Request $request,
        string $eventId,
        ReservationService $service)
    {
        $this->rejectIfDuplicate($request);
        $ref = $service->reserve($request->user(), $eventId);

        return response()->json([
            'payment_link' => 'http://localhost:3001/pay?ref='.$ref,
        ]);
    }

    public function update(
        Reservation $reservation,
        ReservationRequest $request,
        ReservationService $service)
    {
        $service->update($reservation, $request);
    }

    private function rejectIfDuplicate(Request $request)
    {
        $key = $request->header('Idempotency-Key');
        if (! Cache::add($key, true, now()->addMinutes(30))) {
            abort(409, 'Request already processing');
        }
    }
}
