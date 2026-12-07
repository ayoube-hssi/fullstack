import { useMemo, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Search } from 'lucide-react'
import { EmptyState, ErrorState, EventCard, EventCardSkeleton } from '@/components/EventCard'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { eventsApi } from '@/lib/api/events'
import { textes } from '@/lib/textes'

export default function EventsPage() {
  const [query, setQuery] = useState('')
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)

  const { data, isLoading, isError, refetch, isFetching } = useQuery({
    queryKey: ['events', 'list', { search, page }],
    queryFn: () => eventsApi.list({ q: search || undefined, page, perPage: 9, sort: 'starts_at' }),
  })

  const events = data?.data ?? []
  const pagination = data?.meta?.pagination

  const pageInfo = useMemo(() => {
    if (!pagination) return null
    return `Page ${pagination.current_page} / ${pagination.last_page} — ${pagination.total} résultat(s)`
  }, [pagination])

  function submitSearch(e) {
    e.preventDefault()
    setPage(1)
    setSearch(query.trim())
  }

  return (
    <div className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-bold tracking-tight">{textes.evenements.titre}</h1>
        <p className="text-muted-foreground">Parcourez les événements publiés et trouvez celui qui vous correspond.</p>
      </div>

      <form onSubmit={submitSearch} className="flex flex-col gap-3 sm:flex-row">
        <div className="relative flex-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
          <Input value={query} onChange={(e) => setQuery(e.target.value)} placeholder={textes.evenements.recherche} className="pl-9" aria-label={textes.evenements.recherche} />
        </div>
        <Button type="submit">Rechercher</Button>
        {search && <Button type="button" variant="ghost" onClick={() => { setQuery(''); setSearch(''); setPage(1) }}>Effacer</Button>}
      </form>

      {pageInfo && <p className="text-sm text-muted-foreground">{pageInfo}{isFetching ? ' (mise à jour...)' : ''}</p>}

      {isLoading && <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{Array.from({ length: 6 }).map((_, i) => <EventCardSkeleton key={i} />)}</div>}
      {isError && <ErrorState message={textes.accueil.erreurChargement} onRetry={() => void refetch()} />}
      {!isLoading && !isError && events.length === 0 && <EmptyState message={textes.evenements.aucunResultat} />}
      {!isLoading && !isError && events.length > 0 && <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{events.map((event) => <EventCard key={event.id} event={event} />)}</div>}

      {pagination && pagination.last_page > 1 && (
        <div className="flex items-center justify-center gap-2">
          <Button variant="outline" disabled={page <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))}>Précédent</Button>
          <span className="text-sm text-muted-foreground">{pagination.current_page} / {pagination.last_page}</span>
          <Button variant="outline" disabled={page >= pagination.last_page} onClick={() => setPage((p) => Math.min(pagination.last_page, p + 1))}>Suivant</Button>
        </div>
      )}
    </div>
  )
}
