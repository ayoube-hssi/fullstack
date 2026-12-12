<?php

namespace App\Data;

use App\Enums\EventStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

final readonly class EventFilterData
{
    /**
     * @param  array<int, string>  $include
     */
    public function __construct(
        public ?string $search = null,
        public ?EventStatus $status = null,
        public ?int $categoryId = null,
        public ?string $categorySlug = null,
        public ?int $organizerId = null,
        public ?CarbonImmutable $startsAfter = null,
        public ?CarbonImmutable $startsBefore = null,
        public bool $onlyAvailable = false,
        public int $perPage = 15,
        public array $include = [],
        public string $sort = '-starts_at',
        public bool $publicOnly = false,
    ) {}

    public static function fromRequest(Request $request, bool $publicOnly = false): self
    {
        $status = $request->query('filter.status', $request->query('status'));
        $category = $request->query('filter.category', $request->query('category'));
        $categoryId = $request->query('filter.category_id', $request->query('category_id', is_numeric($category) ? $category : null));
        $organizerId = $request->query('filter.organizer_id', $request->query('organizer_id'));
        $search = $request->query('filter.search', $request->query('filter.q', $request->query('q', $request->query('search'))));
        if (! is_string($search) || $search === '') {
            $filter = $request->query('filter');
            if (is_array($filter)) {
                $candidate = $filter['q'] ?? $filter['search'] ?? null;
                $search = is_string($candidate) ? $candidate : $search;
            }
        }
        $startsAfter = $request->query('filter.starts_after', $request->query('from', $request->query('starts_after')));
        $startsBefore = $request->query('filter.starts_before', $request->query('to', $request->query('starts_before')));
        $available = $request->query('filter.available', $request->query('available'));
        $include = $request->query('include', '');
        $perPage = (int) $request->query('page.size', $request->query('per_page', 15));
        $sort = $request->query('sort', '-starts_at');

        return new self(
            search: is_string($search) && $search !== '' ? $search : null,
            status: is_string($status) && $status !== '' ? EventStatus::tryFrom($status) : null,
            categoryId: is_numeric($categoryId) ? (int) $categoryId : null,
            categorySlug: is_string($category) && ! is_numeric($category) && $category !== '' ? $category : null,
            organizerId: is_numeric($organizerId) ? (int) $organizerId : null,
            startsAfter: is_string($startsAfter) && $startsAfter !== '' ? CarbonImmutable::parse($startsAfter) : null,
            startsBefore: is_string($startsBefore) && $startsBefore !== '' ? CarbonImmutable::parse($startsBefore) : null,
            onlyAvailable: filter_var($available, FILTER_VALIDATE_BOOL),
            perPage: max(1, min($perPage, 50)),
            include: is_string($include) && $include !== ''
                ? array_values(array_filter(array_map(trim(...), explode(',', $include))))
                : [],
            sort: is_string($sort) && $sort !== '' ? $sort : '-starts_at',
            publicOnly: $publicOnly,
        );
    }
}
