<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Models\EventWaitlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use User;

class EventController extends Controller
{
    public function store(EventRequest $request): JsonResponse
    {
        Event::create($request->validated());
        return response()->json([
            'message' => 'Event created'
        ]);
    }

    public function index()
    {
        return Event::all();
    }

    public function waitlist(Request $request, Event $event) {
        EventWaitlist::create([
            'user_id' => $request->user()->id,
            'event_id' => $event->id,
        ]);
        return response()->json([
            'message' => 'Event waitlisted',
        ]);
    }

    public function waitlistIndex() {
        return EventWaitlist::all();
    }
}