<?php

namespace App\Actions;

use App\Data\EventData;
use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UpdateEvent
{
    public function __invoke(Event $event, EventData $data): Event
    {
        if ($event->status !== EventStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => 'Seul un événement en brouillon peut être modifié par cette action.',
            ]);
        }

        $attributes = $data->toAttributes();
        unset($attributes['status']);

        if ($event->title !== $data->title) {
            $attributes['slug'] = $this->uniqueSlug($data->title, $event->id);
        }

        $event->fill($attributes);
        $event->save();

        return $event->fresh() ?? $event;
    }

    private function uniqueSlug(string $title, int $ignoreId): string
    {
        $base = Str::slug($title);
        $slug = $base !== '' ? $base : 'evenement';
        $counter = 2;

        while (Event::withTrashed()->where('slug', $slug)->whereKeyNot($ignoreId)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
