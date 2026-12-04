<?php

namespace App\Contracts;

use App\Data\EventFilterData;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EventRepositoryInterface
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function paginate(EventFilterData $filters): LengthAwarePaginator;

    public function findById(int $id): ?Event;

    public function findBySlug(string $slug): ?Event;
}
