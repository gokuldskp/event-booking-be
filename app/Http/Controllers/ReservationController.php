<?php

namespace App\Http\Controllers;

use App\Enums\ReservationStatus;
use App\Http\Requests\ReservationRequest;
use App\Models\Event;
use App\Models\Reservation;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{

    public function index()
    {
        return Reservation::all();
    }

    public function store(Request $request, Event $event)
    {
        $reservation = DB::transaction(function () use($request, $event) {
            $event = Event::whereKey($event->id)->lockForUpdate()->first();
            if (!$event || $event->total_seats <= 0) {
                throw new Exception();
            }
            $event->decrement('total_seats', 1);
            return Reservation::create([
                'user_id' => $request->user()->id,
                'event_id' => $event->id,
                'status' => ReservationStatus::PaymentPending,
            ]);
        });
        return response()->json([
            'reservation' => $reservation
        ]);
    }

}
