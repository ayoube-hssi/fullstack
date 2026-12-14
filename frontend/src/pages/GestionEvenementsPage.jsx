import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, Search, Send, Users, XCircle } from 'lucide-react'
import { Link } from 'react-router-dom'
import { EmptyState, ErrorState } from '@/components/EventCard'
import { Pagination } from '@/components/Pagination'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Progress } from '@/components/ui/progress'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useToast } from '@/components/ui/toast'
import { getErrorMessage } from '@/lib/api/errors'
import { eventsApi } from '@/lib/api/events'
import { fillRate, formatDateShort } from '@/lib/format'
import { textes } from '@/lib/textes'

const statusVariant = { draft: 'secondary', published: 'success', cancelled: 'destructive', completed: 'warning' }

export default function GestionEvenementsPage() {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [search, setSearch] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [actionTarget, setActionTarget] = useState(null)

  useEffect(() => {
    const handle = window.setTimeout(() => {
      setDebouncedSearch(search.trim())
      setPage(1)
    }, 300)
    return () => window.clearTimeout(handle)
  }, [search])

  const query = useQuery({
    queryKey: ['events', 'mine', { q: debouncedSearch, status, page }],
    queryFn: () => eventsApi.mine({ q: debouncedSearch || undefined, status: status || undefined, page, perPage: 10 }),
  })

  const events = query.data?.data ?? []

  async function refresh() {
    await queryClient.invalidateQueries({ queryKey: ['events', 'mine'] })
    await queryClient.invalidateQueries({ queryKey: ['me', 'stats'] })
    await queryClient.invalidateQueries({ queryKey: ['events', 'list'] })
  }

  const publishMutation = useMutation({
    mutationFn: (event) => eventsApi.publish(event.id),
    onSuccess: async () => {
      toast.success(textes.gestionEvenements.publicationReussie)
      setActionTarget(null)
      await refresh()
    },
    onError: (error) => toast.error(getErrorMessage(error, textes.gestionEvenements.actionErreur)),
  })

  const cancelMutation = useMutation({
    mutationFn: (event) => eventsApi.cancel(event.id),
    onSuccess: async () => {
      toast.success(textes.gestionEvenements.annulationReussie)
      setActionTarget(null)
      await refresh()
    },
    onError: (error) => toast.error(getErrorMessage(error, textes.gestionEvenements.actionErreur)),
  })

  const pendingAction = actionTarget?.action
  const isPending = publishMutation.isPending || cancelMutation.isPending

  function confirmAction() {
    if (!actionTarget) return
    if (actionTarget.action === 'publish') publishMutation.mutate(actionTarget.event)
    if (actionTarget.action === 'cancel') cancelMutation.mutate(actionTarget.event)
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-3xl font-bold tracking-tight">{textes.gestionEvenements.titre}</h1>
          <p className="text-muted-foreground">{textes.gestionEvenements.description}</p>
        </div>
        <Button asChild>
          <Link to="/mes-evenements/nouveau"><Plus className="size-4" />{textes.gestionEvenements.nouveau}</Link>
        </Button>
      </div>

      <div className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row">
        <div className="relative flex-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            className="pl-9"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder={textes.gestionEvenements.recherche}
            aria-label={textes.actions.rechercher}
          />
        </div>
        <Select
          className="sm:w-56"
          value={status}
          onChange={(event) => { setStatus(event.target.value); setPage(1) }}
          aria-label={textes.evenements.filtreStatut}
        >
          <option value="">{textes.gestionEvenements.toutesStatuts}</option>
          <option value="draft">{textes.statuts.draft}</option>
          <option value="published">{textes.statuts.published}</option>
          <option value="cancelled">{textes.statuts.cancelled}</option>
          <option value="completed">{textes.statuts.completed}</option>
        </Select>
      </div>

      {query.isError ? <ErrorState message={textes.gestionEvenements.erreurChargement} onRetry={() => query.refetch()} /> : null}

      {query.isLoading ? <Card><CardContent className="py-6"><div className="h-32 animate-pulse rounded bg-muted" /></CardContent></Card> : null}

      {!query.isLoading && !query.isError && events.length === 0 ? <EmptyState message={textes.gestionEvenements.aucun} /> : null}

      {!query.isLoading && !query.isError && events.length > 0 ? (
        <Card>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{textes.evenements.titre}</TableHead>
                  <TableHead>{textes.evenements.date}</TableHead>
                  <TableHead>{textes.evenements.filtreStatut}</TableHead>
                  <TableHead>{textes.gestionEvenements.remplissage}</TableHead>
                  <TableHead className="text-right">{textes.gestionEvenements.actions}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {events.map((event) => {
                  const attributes = event.attributes
                  const rate = fillRate(attributes)
                  const isDraft = attributes.status === 'draft'
                  const canCancel = ['draft', 'published'].includes(attributes.status)

                  return (
                    <TableRow key={event.id}>
                      <TableCell className="min-w-56 whitespace-normal">
                        <p className="font-medium">{attributes.title}</p>
                        <p className="text-xs text-muted-foreground">/{attributes.slug}</p>
                      </TableCell>
                      <TableCell>{formatDateShort(attributes.starts_at)}</TableCell>
                      <TableCell>
                        <Badge variant={statusVariant[attributes.status] ?? 'secondary'}>{attributes.status_label}</Badge>
                      </TableCell>
                      <TableCell className="min-w-44">
                        <div className="flex items-center gap-2">
                          <Progress value={rate} className="w-24" label={`Taux de remplissage : ${rate} %`} />
                          <span className="text-xs text-muted-foreground">
                            {attributes.reserved_count}/{attributes.capacity} ({rate} %)
                          </span>
                        </div>
                      </TableCell>
                      <TableCell>
                        <div className="flex flex-wrap items-center justify-end gap-1">
                          {isDraft ? (
                            <Button asChild variant="ghost" size="sm">
                              <Link to={`/mes-evenements/${event.id}/modifier`}><Pencil className="size-4" />{textes.actions.modifier}</Link>
                            </Button>
                          ) : null}
                          {isDraft ? (
                            <Button variant="ghost" size="sm" onClick={() => setActionTarget({ event, action: 'publish' })}>
                              <Send className="size-4" />{textes.actions.publier}
                            </Button>
                          ) : null}
                          <Button asChild variant="ghost" size="sm">
                            <Link to={`/mes-evenements/${event.id}/participants`}><Users className="size-4" />{textes.actions.voirInscriptions}</Link>
                          </Button>
                          {canCancel ? (
                            <Button variant="ghost" size="sm" className="text-destructive" onClick={() => setActionTarget({ event, action: 'cancel' })}>
                              <XCircle className="size-4" />{textes.actions.annulerEvenement}
                            </Button>
                          ) : null}
                        </div>
                      </TableCell>
                    </TableRow>
                  )
                })}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      ) : null}

      <Pagination pagination={query.data?.meta?.pagination} onPageChange={setPage} disabled={query.isFetching} />

      <Dialog open={Boolean(actionTarget)} onOpenChange={(open) => { if (!open) setActionTarget(null) }}>
        <DialogHeader>
          <DialogTitle>
            {pendingAction === 'publish' ? textes.gestionEvenements.publierTitre : textes.gestionEvenements.annulerTitre}
          </DialogTitle>
          <DialogDescription>
            {pendingAction === 'publish'
              ? textes.gestionEvenements.publierConfirmation
              : textes.gestionEvenements.annulerConfirmation}
          </DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" onClick={() => setActionTarget(null)} disabled={isPending}>{textes.actions.retour}</Button>
          <Button
            variant={pendingAction === 'cancel' ? 'destructive' : 'default'}
            onClick={confirmAction}
            disabled={isPending}
          >
            {isPending ? textes.app.chargement : textes.actions.confirmer}
          </Button>
        </DialogFooter>
      </Dialog>
    </div>
  )
}
