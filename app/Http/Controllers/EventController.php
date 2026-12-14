<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{

    public function store(EventRequest $request): JsonResponse
    {
        $event = Event::create($request->validated());
        return response()->json([
            'message' => 'Event created'
        ]);
    }

    public function index()
    {
        return Event::all();
    }

}