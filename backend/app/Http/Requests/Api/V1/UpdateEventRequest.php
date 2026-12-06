<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    /**
     * Fields actually sent by the client, captured before the missing dates are
     * merged from the existing event for cross-field validation.
     *
     * @var array<int, string>
     */
    private array $providedFields = [];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $event = $this->route('event');

        return $event instanceof Event
            && ($this->user()?->can('update', $event) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * A PATCH payload only carries a subset of the attributes. Missing dates
     * are merged from the event so the "after:starts_at" and
     * "before_or_equal:starts_at" rules keep working, while "after:now" is
     * only enforced on a date the client actually changed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $startsProvided = $this->wasProvided('starts_at');
        $endsProvided = $this->wasProvided('ends_at');
        $deadlineProvided = $this->wasProvided('registration_deadline');
        $dateChanged = $startsProvided || $endsProvided || $deadlineProvided;

        $deadlineRules = ['required', 'date', 'before_or_equal:starts_at'];

        if ($deadlineProvided) {
            $deadlineRules[] = 'after:now';
        }

        return [
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'required', 'string'],
            'starts_at' => $startsProvided
                ? ['required', 'date', 'after:now']
                : ['sometimes', 'date'],
            'ends_at' => $dateChanged
                ? ['required', 'date', 'after:starts_at']
                : ['sometimes', 'date'],
            'registration_deadline' => $dateChanged
                ? $deadlineRules
                : ['sometimes', 'date'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'cover' => ['sometimes', 'nullable', 'file', 'mimes:jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * Keep the cross-field date rules working on a partial PATCH payload.
     */
    protected function prepareForValidation(): void
    {
        $this->providedFields = array_keys($this->all());

        $event = $this->route('event');

        if (! $event instanceof Event) {
            return;
        }

        $existing = [
            'starts_at' => $event->starts_at->toIso8601String(),
            'ends_at' => $event->ends_at->toIso8601String(),
            'registration_deadline' => $event->registration_deadline->toIso8601String(),
        ];

        foreach ($existing as $field => $value) {
            if (! $this->has($field)) {
                $this->merge([$field => $value]);
            }
        }
    }

    /**
     * Determine whether the client sent the given field.
     */
    private function wasProvided(string $field): bool
    {
        return in_array($field, $this->providedFields, true);
    }
}
