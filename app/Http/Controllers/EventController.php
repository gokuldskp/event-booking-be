<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Http\Requests\PosterUploadRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\EventWaitlist;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function __construct(private EventService $service) {}

    public function store(EventRequest $request): JsonResponse
    {
        Gate::authorize('create', Event::class);
        $this->service->create($request->user(), $request->toData());

        return response()->json([
            'message' => 'Event created',
        ]);
    }

    public function update(Event $event, EventRequest $request): JsonResponse
    {
        Gate::authorize('update', $event);
        $event->update($request->validated());

        return response()->json([
            'message' => 'Event updated',
        ]);
    }

    public function index()
    {
        return EventResource::collection(Event::all());
    }

    public function stats(Event $event)
    {
        return Cache::get('event:'.$event->id.':stats');
    }

    public function waitlist(Request $request, Event $event)
    {
        EventWaitlist::create([
            'user_id' => $request->user()->id,
            'event_id' => $event->id,
        ]);

        return response()->json([
            'message' => 'Event waitlisted',
        ]);
    }

    public function waitlistIndex()
    {
        return EventWaitlist::all();
    }

    public function uploadPoster(Event $event, PosterUploadRequest $request)
    {
        $path = $request->file('file')->store('uploads', 'local');
        $event->poster_key = $path;
        $event->save();

        return response()->json([
            'message' => 'File uploaded successfully',
        ]);
    }
}
