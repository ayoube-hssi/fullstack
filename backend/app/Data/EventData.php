<?php

namespace App\Data;

use App\Enums\EventStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final readonly class EventData
{
    public function __construct(
        public string $title,
        public string $description,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public CarbonImmutable $registrationDeadline,
        public string $location,
        public int $capacity,
        public ?int $categoryId,
        public EventStatus $status = EventStatus::Draft,
        public ?string $coverPath = null,
    ) {}

    public static function fromRequest(Request $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = method_exists($request, 'validated') ? $request->validated() : $request->all();

        return self::fromArray($validated);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: (string) $data['title'],
            description: (string) $data['description'],
            startsAt: CarbonImmutable::parse((string) $data['starts_at']),
            endsAt: CarbonImmutable::parse((string) $data['ends_at']),
            registrationDeadline: CarbonImmutable::parse((string) $data['registration_deadline']),
            location: (string) $data['location'],
            capacity: (int) $data['capacity'],
            categoryId: isset($data['category_id']) ? (int) $data['category_id'] : null,
            status: isset($data['status']) ? EventStatus::from((string) $data['status']) : EventStatus::Draft,
            coverPath: isset($data['cover_path']) ? (string) $data['cover_path'] : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'registration_deadline' => $this->registrationDeadline,
            'location' => $this->location,
            'capacity' => $this->capacity,
            'category_id' => $this->categoryId,
            'status' => $this->status->value,
            'cover_path' => $this->coverPath,
        ];
    }
}
