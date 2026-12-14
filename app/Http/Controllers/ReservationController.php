<?php

namespace App\Http\Controllers;

use App\Http\Services\ReservationService;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ReservationController extends Controller
{

    public function index()
    {
        return Reservation::all();
    }

    public function store(
        Request $request, 
        string $eventId,
        ReservationService $service)
    {
        $reservation = $service->reserve($request->user(), $eventId);
        return response()->json([
            'reservation' => $reservation
        ]);
    }

}
