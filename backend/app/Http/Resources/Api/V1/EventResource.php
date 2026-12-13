<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Throwable;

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

        $attributes = [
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
            'category_id' => $this->category_id,
            'organizer_id' => $this->organizer_id,
            'status' => $status->value,
            'status_label' => $status->label(),
            'cover_path' => $this->cover_path,
            'cover_url' => $this->coverUrl(),
            'created_at' => $this->created_at?->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
            'deleted_at' => $this->deleted_at?->toAtomString(),
        ];

        $attributes = $this->applySparseFieldset($request, $attributes);

        return [
            'type' => 'events',
            'id' => (string) $this->id,
            'attributes' => $attributes,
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

    /**
     * Build a short-lived signed URL for the private cover file.
     */
    private function coverUrl(): ?string
    {
        if ($this->cover_path === null) {
            return null;
        }

        try {
            return Storage::disk('private')->temporaryUrl(
                $this->cover_path,
                now()->addMinutes(30),
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Apply the JSON:API sparse fieldset "fields[events]" parameter.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function applySparseFieldset(Request $request, array $attributes): array
    {
        $fields = $request->query('fields');

        if (! is_array($fields) || ! isset($fields['events']) || ! is_string($fields['events'])) {
            return $attributes;
        }

        $requested = array_values(array_filter(array_map(trim(...), explode(',', $fields['events']))));

        if ($requested === []) {
            return $attributes;
        }

        return array_intersect_key($attributes, array_flip($requested));
    }
}
