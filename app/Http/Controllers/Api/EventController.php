<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Event\EventCreateRequest;
use App\Http\Requests\Event\EventUpdateRequest;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EventController extends Controller
{
    protected EventService $eventService;

    public function __construct(EventService $eventService)
    {
        $this->eventService = $eventService;
    }

    public function index(Request $request): JsonResponse
    {
        $events = $this->eventService->getEvents($request->user());

        return response()->json([
            'success' => true,
            'message' => 'Events retrieved successfully.',
            'data' => $events,
        ], Response::HTTP_OK);
    }

    public function store(EventCreateRequest $request): JsonResponse
    {
        $event = $this->eventService->createEvent(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Event created successfully.',
            'data' => $event,
        ], Response::HTTP_CREATED);
    }

    public function show(Event $event, Request $request): JsonResponse
    {
        $event = $this->eventService->getEventById($event->id, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Event details retrieved successfully.',
            'data' => $event,
        ], Response::HTTP_OK);
    }

    public function update(
        EventUpdateRequest $request,
        Event $event
    ): JsonResponse {
        $event = $this->eventService->updateEvent(
            $event,
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Event updated successfully.',
            'data' => $event,
        ], Response::HTTP_OK);
    }

    public function destroy(Event $event): JsonResponse
    {
        $this->eventService->deleteEvent($event);

        return response()->json([
            'success' => true,
            'message' => 'Event deleted successfully.',
        ], Response::HTTP_OK);
    }
}
