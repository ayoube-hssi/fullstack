<?php

namespace App\Actions;

use App\Data\EventData;
use App\Models\Event;
use Illuminate\Support\Str;

class CreateEvent
{
    public function __invoke(EventData $data, int $organizerId): Event
    {
        $attributes = $data->toAttributes();
        $attributes['organizer_id'] = $organizerId;
        $attributes['slug'] = $this->uniqueSlug($attributes['title']);
        $attributes['reserved_count'] = 0;

        return Event::query()->create($attributes);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base !== '' ? $base : 'evenement';
        $counter = 2;

        while (Event::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
