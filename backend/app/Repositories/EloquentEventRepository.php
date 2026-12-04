<?php

namespace App\Repositories;

use App\Contracts\EventRepositoryInterface;
use App\Data\EventFilterData;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class EloquentEventRepository implements EventRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function paginate(EventFilterData $filters): LengthAwarePaginator
    {
        $query = Event::query();

        $allowedIncludes = array_values(array_intersect($filters->include, ['organizer', 'category']));
        if ($allowedIncludes !== []) {
            $query->with($allowedIncludes);
        }

        $this->applyFilters($query, $filters);

        return $query
            ->latest('starts_at')
            ->paginate($filters->perPage)
            ->withQueryString();
    }

    public function findById(int $id): ?Event
    {
        return Event::query()->find($id);
    }

    public function findBySlug(string $slug): ?Event
    {
        return Event::query()->where('slug', $slug)->first();
    }

    /**
     * @param  Builder<Event>  $query
     */
    private function applyFilters(Builder $query, EventFilterData $filters): void
    {
        if ($filters->search !== null) {
            $query->where(function (Builder $builder) use ($filters): void {
                $builder
                    ->where('title', 'like', '%'.$filters->search.'%')
                    ->orWhere('description', 'like', '%'.$filters->search.'%')
                    ->orWhere('location', 'like', '%'.$filters->search.'%');
            });
        }

        if ($filters->status !== null) {
            $query->where('status', $filters->status->value);
        }

        if ($filters->categoryId !== null) {
            $query->where('category_id', $filters->categoryId);
        }

        if ($filters->organizerId !== null) {
            $query->where('organizer_id', $filters->organizerId);
        }

        if ($filters->startsAfter !== null) {
            $query->where('starts_at', '>=', $filters->startsAfter);
        }

        if ($filters->startsBefore !== null) {
            $query->where('starts_at', '<=', $filters->startsBefore);
        }

        if ($filters->onlyAvailable) {
            $query->whereColumn('reserved_count', '<', 'capacity');
        }
    }
}
