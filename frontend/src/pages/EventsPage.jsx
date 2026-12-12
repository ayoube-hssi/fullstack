import { useEffect, useMemo, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import { useSearchParams } from 'react-router-dom'
import { EmptyState, ErrorState, EventCard, EventCardSkeleton } from '@/components/EventCard'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { categoriesApi, eventsApi } from '@/lib/api/events'
import { textes } from '@/lib/textes'

const PER_PAGE = 9

function readFilters(searchParams) {
  return {
    q: searchParams.get('q') ?? '',
    category: searchParams.get('category') ?? '',
    period: searchParams.get('period') ?? '',
    status: searchParams.get('status') ?? '',
    available: searchParams.get('available') === '1',
    sort: searchParams.get('sort') || 'starts_at',
    page: Math.max(1, Number(searchParams.get('page') || '1') || 1),
  }
}

function toSearchParams(filters) {
  const params = {}
  if (filters.q.trim()) params.q = filters.q.trim()
  if (filters.category) params.category = filters.category
  if (filters.period) params.period = filters.period
  if (filters.status) params.status = filters.status
  if (filters.available) params.available = '1'
  if (filters.sort && filters.sort !== 'starts_at') params.sort = filters.sort
  if (filters.page > 1) params.page = String(filters.page)
  return params
}

function computeDateFilters(period) {
  const now = new Date().toISOString()
  if (period === 'upcoming') return { from: now }
  if (period === 'past') return { to: now }
  return {}
}

export default function EventsPage() {
  const [searchParams, setSearchParams] = useSearchParams()
  const filters = useMemo(() => readFilters(searchParams), [searchParams])
  const [searchInput, setSearchInput] = useState(filters.q)

  useEffect(() => {
    setSearchInput(filters.q)
  }, [filters.q])

  useEffect(() => {
    const handle = window.setTimeout(() => {
      const nextQ = searchInput.trim()
      if (nextQ === filters.q) return
      setSearchParams(toSearchParams({ ...filters, q: nextQ, page: 1 }), { replace: true })
    }, 300)
    return () => window.clearTimeout(handle)
  }, [searchInput, filters, setSearchParams])

  const dateFilters = computeDateFilters(filters.period)

  const categoriesQuery = useQuery({
    queryKey: ['categories'],
    queryFn: categoriesApi.list,
    staleTime: 5 * 60_000,
  })

  const eventsQuery = useQuery({
    queryKey: ['events', 'list', { ...filters, ...dateFilters, perPage: PER_PAGE }],
    queryFn: () =>
      eventsApi.list({
        q: filters.q || undefined,
        category: filters.category || undefined,
        status: filters.status || undefined,
        from: dateFilters.from,
        to: dateFilters.to,
        available: filters.available || undefined,
        sort: filters.sort,
        page: filters.page,
        perPage: PER_PAGE,
      }),
    placeholderData: (previous) => previous,
  })

  const categories = categoriesQuery.data?.data ?? []
  const events = eventsQuery.data?.data ?? []
  const pagination = eventsQuery.data?.meta?.pagination
  const isLoading = eventsQuery.isLoading
  const isError = eventsQuery.isError
  const isFetching = eventsQuery.isFetching

  function updateFilters(patch) {
    setSearchParams(toSearchParams({ ...filters, ...patch }), { replace: true })
  }

  function submitSearch(e) {
    e.preventDefault()
    updateFilters({ q: searchInput, page: 1 })
  }

  const pageNumbers = useMemo(() => {
    if (!pagination) return []
    const total = pagination.last_page
    const current = pagination.current_page
    const start = Math.max(1, current - 2)
    const end = Math.min(total, start + 4)
    const realStart = Math.max(1, end - 4)
    const pages = []
    for (let i = realStart; i <= end; i += 1) pages.push(i)
    return pages
  }, [pagination])

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-bold tracking-tight">{textes.evenements.titre}</h1>
        <p className="text-muted-foreground">{textes.accueil.sectionProchainsDescription}</p>
      </div>

      <form onSubmit={submitSearch} className="space-y-3 rounded-xl border bg-card p-4">
        <div className="flex flex-col gap-3 sm:flex-row">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={searchInput}
              onChange={(e) => setSearchInput(e.target.value)}
              placeholder={textes.evenements.recherchePlaceholder}
              aria-label={textes.evenements.recherche}
              className="pl-9"
            />
          </div>
          <Button type="submit">{textes.evenements.recherche.replace('.', '')}</Button>
        </div>

        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
          <label className="space-y-1 text-sm">
            <span className="font-medium">{textes.evenements.filtreCategorie}</span>
            <select
              className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
              value={filters.category}
              onChange={(e) => updateFilters({ category: e.target.value, page: 1 })}
            >
              <option value="">{textes.evenements.toutesCategories}</option>
              {categories.map((c) => (
                <option key={c.id} value={c.attributes.slug}>
                  {c.attributes.nom}
                </option>
              ))}
            </select>
          </label>

          <label className="space-y-1 text-sm">
            <span className="font-medium">{textes.evenements.filtrePeriode}</span>
            <select
              className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
              value={filters.period}
              onChange={(e) => updateFilters({ period: e.target.value, page: 1 })}
            >
              <option value="">{textes.evenements.toutesPeriodes}</option>
              <option value="upcoming">{textes.evenements.aVenir}</option>
              <option value="past">{textes.evenements.passes}</option>
            </select>
          </label>

          <label className="space-y-1 text-sm">
            <span className="font-medium">{textes.evenements.filtreStatut}</span>
            <select
              className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
              value={filters.status}
              onChange={(e) => updateFilters({ status: e.target.value, page: 1 })}
            >
              <option value="">{textes.evenements.tousStatuts}</option>
              <option value="published">{textes.statuts.published}</option>
            </select>
          </label>

          <label className="space-y-1 text-sm">
            <span className="font-medium">{textes.evenements.filtreDisponibilite}</span>
            <select
              className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
              value={filters.available ? '1' : ''}
              onChange={(e) => updateFilters({ available: e.target.value === '1', page: 1 })}
            >
              <option value="">{textes.evenements.toutesDisponibilites}</option>
              <option value="1">{textes.evenements.disponiblesSeulement}</option>
            </select>
          </label>

          <label className="space-y-1 text-sm">
            <span className="font-medium">{textes.evenements.tri}</span>
            <select
              className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
              value={filters.sort}
              onChange={(e) => updateFilters({ sort: e.target.value, page: 1 })}
            >
              <option value="starts_at">{textes.evenements.triDateAsc}</option>
              <option value="-starts_at">{textes.evenements.triDateDesc}</option>
              <option value="title">{textes.evenements.triTitre}</option>
            </select>
          </label>
        </div>
      </form>

      {isError ? <ErrorState message={textes.accueil.erreurChargement} onRetry={() => eventsQuery.refetch()} /> : null}

      {isLoading ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {Array.from({ length: 6 }).map((_, i) => <EventCardSkeleton key={i} />)}
        </div>
      ) : null}

      {!isLoading && !isError && events.length === 0 ? <EmptyState message={textes.evenements.aucunResultat} /> : null}

      {!isLoading && !isError && events.length > 0 ? (
        <div className="space-y-6">
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {events.map((event) => <EventCard key={event.id} event={event} />)}
          </div>

          {pagination ? (
            <div className="flex flex-col items-center justify-between gap-3 border-t pt-4 sm:flex-row">
              <p className="text-sm text-muted-foreground">
                Page {pagination.current_page} / {pagination.last_page} — {pagination.total} résultat(s)
              </p>
              <div className="flex flex-wrap items-center gap-2">
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => updateFilters({ page: pagination.current_page - 1 })}
                  disabled={pagination.current_page <= 1 || isFetching}
                >
                  Précédent
                </Button>
                {pageNumbers.map((n) => (
                  <Button
                    key={n}
                    variant={n === pagination.current_page ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => updateFilters({ page: n })}
                    disabled={isFetching}
                  >
                    {n}
                  </Button>
                ))}
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => updateFilters({ page: pagination.current_page + 1 })}
                  disabled={pagination.current_page >= pagination.last_page || isFetching}
                >
                  Suivant
                </Button>
              </div>
            </div>
          ) : null}
        </div>
      ) : null}
    </div>
  )
}
