<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\EventIndexRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    /**
     * Display a paginated list of published events.
     */
    public function index(EventIndexRequest $request): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $events = Event::query()
            ->published()
            ->with('categories')
            ->when(
                ! empty($validated['categories']),
                fn (Builder $query): Builder => $query->inCategories($validated['categories'])
            )
            ->when(
                ! empty($validated['date_from']),
                fn (Builder $query): Builder => $query->activeFrom($validated['date_from'])
            )
            ->when(
                ! empty($validated['date_to']),
                fn (Builder $query): Builder => $query->activeUntil($validated['date_to'])
            )
            ->orderBy('starts_at')
            ->orderBy('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return EventResource::collection($events);
    }

    /**
     * Display the specified published event.
     */
    public function show(Event $event): EventResource
    {
        abort_unless($event->is_published, 404);

        $event->load('categories');

        return new EventResource($event);
    }
}
