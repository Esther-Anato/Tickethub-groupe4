<?php

namespace App\Actions;

use App\Enums\EventStatus;
use App\Models\Event;

class ShowPublishedEvent
{
    public function handle(int $id): Event
    {
        return Event::query()
            ->where('status', EventStatus::Published)
            ->with([
                'venue',
                'ticketCategories' => fn ($query) => $query->withCount('tickets as sold_count'),
            ])
            ->findOrFail($id);
    }
}
