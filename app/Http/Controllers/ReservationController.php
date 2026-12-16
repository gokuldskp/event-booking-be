<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Event;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    public function index(Event $event)
    {
        Gate::authorize('index', [Reservation::class, $event]);
        return Reservation::where('event_id', $event->id)
            ->get();
    }

    public function store(
        Request $request,
        Event $event,
        ReservationService $service)
    {
        Gate::authorize('store', [Reservation::class, $event]);
        $ref = $service->reserve($request->user(), $event);

        return response()->json([
            'payment_link' => 'http://localhost:3001/pay?ref='.$ref,
        ]);
    }

    public function update(
        Event $event, // Do not remove, kept for laravel bindings
        Reservation $reservation,
        ReservationRequest $request,
        ReservationService $service)
    {
        Gate::authorize('update', $reservation);
        $service->update($reservation, $request);
    }
}
