<?php

namespace App\Http\Controllers;

use App\Services\ReservationService;
use App\Models\Reservation;
use Illuminate\Http\Request;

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
        $ref = $service->reserve($request->user(), $eventId);
        return response()->json([
            'payment_link' => 'http://localhost:3001/pay?ref='.$ref,
        ]);
    }

}
