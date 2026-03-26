<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;

class EventController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Event list retrieved successfully.');
    }

    public function store(StoreEventRequest $request)
    {
        return $this->success(null, 'Event created successfully.', 201);
    }

    public function show(Event $event)
    {
        return $this->success($event, 'Event retrieved successfully.');
    }

    public function update(UpdateEventRequest $request, Event $event)
    {
        return $this->success($event, 'Event updated successfully.');
    }

    public function destroy(Event $event)
    {
        return $this->success(null, 'Event deleted successfully.');
    }
}
