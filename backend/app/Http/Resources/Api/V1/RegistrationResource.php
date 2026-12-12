<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Registration
 */
class RegistrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status;

        $relationships = [];

        if ($this->relationLoaded('event')) {
            $relationships['event'] = [
                'data' => $this->event ? [
                    'type' => 'events',
                    'id' => (string) $this->event->id,
                ] : null,
            ];
        }

        if ($this->relationLoaded('user')) {
            $relationships['user'] = [
                'data' => $this->user ? [
                    'type' => 'users',
                    'id' => (string) $this->user->id,
                ] : null,
            ];
        }

        $attributes = [
            'status' => $status->value,
            'status_label' => $status->label(),
            'event_id' => $this->event_id,
            'user_id' => $this->user_id,
            'registered_at' => $this->registered_at->toAtomString(),
            'cancelled_at' => $this->cancelled_at?->toAtomString(),
            'cancellation_reason' => $this->cancellation_reason,
            'checked_in_at' => $this->checked_in_at?->toAtomString(),
            'created_at' => $this->created_at?->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];

        $attributes = $this->applySparseFieldset($request, $attributes);

        return [
            'type' => 'registrations',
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

        if ($this->relationLoaded('event') && $this->event !== null) {
            $included[] = (new EventResource($this->event))->resolve($request);
        }

        if ($this->relationLoaded('user') && $this->user !== null) {
            $included[] = (new UserResource($this->user))->resolve($request);
        }

        return $included === [] ? [] : ['included' => $included];
    }

    /**
     * Apply the JSON:API sparse fieldset "fields[registrations]" parameter.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function applySparseFieldset(Request $request, array $attributes): array
    {
        $fields = $request->query('fields');

        if (! is_array($fields) || ! isset($fields['registrations']) || ! is_string($fields['registrations'])) {
            return $attributes;
        }

        $requested = array_values(array_filter(array_map(trim(...), explode(',', $fields['registrations']))));

        if ($requested === []) {
            return $attributes;
        }

        return array_intersect_key($attributes, array_flip($requested));
    }
}
