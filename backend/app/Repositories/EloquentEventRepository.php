<?php

namespace App\Repositories;

use App\Contracts\EventRepositoryInterface;
use App\Data\EventFilterData;
use App\Enums\EventStatus;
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

        if (in_array('organizer', $allowedIncludes, true)) {
            // Eager load the relations used by UserResource so serializing the
            // organizer never triggers an N+1 query per event.
            $query->with(['organizer.roles.permissions', 'organizer.permissions']);
        }

        if (in_array('category', $allowedIncludes, true)) {
            $query->with('category');
        }

        $this->applyFilters($query, $filters);

        [$column, $direction] = $this->resolveSort($filters->sort);

        return $query
            ->orderBy($column, $direction)
            ->orderBy('id')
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

        if ($filters->publicOnly) {
            // Drafts are never exposed by the public listing. Requesting the
            // draft status explicitly yields an empty page instead of leaking
            // private events or silently swapping the filter.
            if ($filters->status === EventStatus::Draft) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('status', ($filters->status ?? EventStatus::Published)->value);
            }
        } elseif ($filters->status !== null) {
            $query->where('status', $filters->status->value);
        }

        if ($filters->categoryId !== null) {
            $query->where('category_id', $filters->categoryId);
        }

        if ($filters->categorySlug !== null) {
            $query->whereHas('category', function (Builder $builder) use ($filters): void {
                $builder->where('slug', $filters->categorySlug);
            });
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

    /**
     * Resolve a whitelisted sort expression such as "title" or "-starts_at".
     *
     * @return array{0: string, 1: string}
     */
    private function resolveSort(string $sort): array
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, ['starts_at', 'created_at', 'title'], true)) {
            return ['starts_at', 'desc'];
        }

        return [$column, $direction];
    }
}
