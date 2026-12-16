<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EventRequest;
use App\Http\Requests\PosterUploadRequest;
use App\Http\Requests\UpcomingEventsRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\EventService;
use App\Services\EventWaitlistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class EventController extends Controller
{
    public function __construct(
        private EventService $service,
        private EventWaitlistService $waitlistService) {}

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
        $this->service->update($event, $request->toData());

        return response()->json([
            'message' => 'Event updated',
        ]);
    }

    public function index(Request $request)
    {
        return EventResource::collection(
            $this->service->indexForUser($request->user()));
    }

    public function stats(Event $event)
    {
        Gate::authorize('viewStats', $event);

        return Cache::get('event:'.$event->id.':stats');
    }

    public function waitlist(Request $request, Event $event)
    {
        Gate::authorize('waitlist', $event);
        $this->waitlistService->add($request->user(), $event);

        return response()->json([
            'message' => 'Event waitlisted',
        ]);
    }

    public function uploadPoster(Event $event, PosterUploadRequest $request)
    {
        Gate::authorize('update', $event);
        $this->service->uploadPoster($event, $request->file('file'));

        return response()->json([
            'message' => 'File uploaded successfully',
        ]);
    }

    public function publish(Event $event): JsonResponse
    {
        Gate::authorize('update', $event);
        $this->service->publish($event);

        return response()->json([
            'message' => 'Event published successfully',
        ]);
    }

    public function upcoming(UpcomingEventsRequest $request): ResourceCollection
    {
        $page = $request->integer('page', 1);
        $venue = $request->filled('venue') ? request()->string('venue')->value() : null;
        $from = $request->date('from')?->toImmutable();
        $to = $request->date('to')?->toImmutable();

        return EventResource::collection($this->service->upcoming(
            $page,
            $venue,
            $from,
            $to
        ));
    }
}
