<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        $relationships = [];

        if ($this->relationLoaded('organizer')) {
            $relationships['organizer'] = [
                'data' => $this->organizer ? [
                    'type' => 'users',
                    'id' => (string) $this->organizer->id,
                ] : null,
            ];
        }

        if ($this->relationLoaded('category')) {
            $relationships['category'] = [
                'data' => $this->category ? [
                    'type' => 'categories',
                    'id' => (string) $this->category->id,
                ] : null,
            ];
        }

        return [
            'type' => 'events',
            'id' => (string) $this->id,
            'attributes' => [
                'slug' => $this->slug,
                'title' => $this->title,
                'description' => $this->description,
                'starts_at' => $this->starts_at->toAtomString(),
                'ends_at' => $this->ends_at->toAtomString(),
                'registration_deadline' => $this->registration_deadline->toAtomString(),
                'location' => $this->location,
                'capacity' => $this->capacity,
                'reserved_count' => $this->reserved_count,
                'remaining_places' => max(0, (int) $this->capacity - (int) $this->reserved_count),
                'status' => $status->value,
                'status_label' => $status->label(),
                'cover_path' => $this->cover_path,
                'created_at' => $this->created_at?->toAtomString(),
                'updated_at' => $this->updated_at?->toAtomString(),
                'deleted_at' => $this->deleted_at?->toAtomString(),
            ],
            'relationships' => $relationships === [] ? new \stdClass : $relationships,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        $included = [];

        if ($this->relationLoaded('organizer') && $this->organizer !== null) {
            $included[] = (new UserResource($this->organizer))->resolve($request);
        }

        if ($this->relationLoaded('category') && $this->category !== null) {
            $included[] = [
                'type' => 'categories',
                'id' => (string) $this->category->id,
                'attributes' => [
                    'nom' => $this->category->nom,
                    'slug' => $this->category->slug,
                    'description' => $this->category->description,
                ],
            ];
        }

        return $included === [] ? [] : ['included' => $included];
    }
}
