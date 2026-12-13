import { useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarDays, MapPin } from 'lucide-react'
import { Link } from 'react-router-dom'
import { EmptyState, ErrorState } from '@/components/EventCard'
import { Pagination } from '@/components/Pagination'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Dialog, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { useToast } from '@/components/ui/toast'
import { getErrorMessage } from '@/lib/api/errors'
import { registrationsApi } from '@/lib/api/registrations'
import { formatDate, formatDateShort } from '@/lib/format'
import { textes } from '@/lib/textes'

const statusVariant = { confirmed: 'success', cancelled: 'destructive', waitlisted: 'warning' }

function includedByKey(data) {
  const map = new Map()
  for (const document of data?.included ?? []) {
    map.set(`${document.type}:${document.id}`, document)
  }
  return map
}

export default function MesInscriptionsPage() {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [page, setPage] = useState(1)
  const [cancelTarget, setCancelTarget] = useState(null)

  const query = useQuery({
    queryKey: ['registrations', 'me', { page }],
    queryFn: () => registrationsApi.mine({ page, perPage: 15 }),
  })

  const registrations = query.data?.data ?? []
  const included = useMemo(() => includedByKey(query.data), [query.data])

  const cancelMutation = useMutation({
    mutationFn: (registration) => registrationsApi.cancel(registration.id),
    onSuccess: async () => {
      setCancelTarget(null)
      toast.success(textes.mesInscriptions.annulationReussie)
      await queryClient.invalidateQueries({ queryKey: ['registrations', 'me'] })
      await queryClient.invalidateQueries({ queryKey: ['events'] })
    },
    onError: (error) => {
      toast.error(getErrorMessage(error, textes.erreurs.generique))
    },
  })

  if (query.isLoading) {
    return (
      <div className="space-y-4">
        <div className="h-9 w-56 animate-pulse rounded bg-muted" />
        {Array.from({ length: 3 }).map((_, index) => (
          <Card key={index}>
            <CardHeader><div className="h-5 w-1/2 animate-pulse rounded bg-muted" /></CardHeader>
            <CardContent><div className="h-16 w-full animate-pulse rounded bg-muted" /></CardContent>
          </Card>
        ))}
      </div>
    )
  }

  if (query.isError) {
    return <ErrorState message={textes.mesInscriptions.erreurChargement} onRetry={() => query.refetch()} />
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-bold tracking-tight">{textes.mesInscriptions.titre}</h1>
        <p className="text-muted-foreground">{textes.mesInscriptions.description}</p>
      </div>

      {registrations.length === 0 ? <EmptyState message={textes.mesInscriptions.aucune} /> : null}

      <div className="space-y-4">
        {registrations.map((registration) => {
          const attributes = registration.attributes
          const eventId = String(attributes.event_id ?? registration.relationships?.event?.data?.id)
          const event = included.get(`events:${eventId}`)
          const eventAttributes = event?.attributes
          const canCancel = attributes.status === 'confirmed' && eventAttributes?.status !== 'completed'

          return (
            <Card key={registration.id}>
              <CardHeader className="gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div className="space-y-1">
                  <CardTitle className="text-lg">
                    {eventAttributes?.slug ? (
                      <Link className="hover:underline" to={`/evenements/${encodeURIComponent(eventAttributes.slug)}`}>
                        {eventAttributes.title}
                      </Link>
                    ) : (
                      eventAttributes?.title ?? textes.mesInscriptions.evenement
                    )}
                  </CardTitle>
                  <p className="text-sm text-muted-foreground">
                    {textes.mesInscriptions.dateInscription} : {formatDateShort(attributes.registered_at)}
                  </p>
                </div>
                <Badge variant={statusVariant[attributes.status] ?? 'secondary'}>{attributes.status_label}</Badge>
              </CardHeader>
              <CardContent className="space-y-4">
                {eventAttributes ? (
                  <div className="grid gap-2 text-sm text-muted-foreground sm:grid-cols-2">
                    <p className="flex items-center gap-2"><CalendarDays className="size-4" />{formatDate(eventAttributes.starts_at)}</p>
                    <p className="flex items-center gap-2"><MapPin className="size-4" />{eventAttributes.location}</p>
                  </div>
                ) : null}

                {attributes.status === 'cancelled' ? (
                  <p className="rounded-md border bg-muted/30 p-3 text-sm text-muted-foreground">
                    {textes.mesInscriptions.dejaAnnulee}
                    {attributes.cancelled_at ? ` (${formatDateShort(attributes.cancelled_at)})` : ''}
                  </p>
                ) : null}

                <div className="flex flex-col gap-2 sm:flex-row">
                  {eventAttributes?.slug ? (
                    <Button asChild variant="outline">
                      <Link to={`/evenements/${encodeURIComponent(eventAttributes.slug)}`}>{textes.evenements.voirDetail}</Link>
                    </Button>
                  ) : null}
                  {canCancel ? (
                    <Button variant="destructive" onClick={() => setCancelTarget(registration)}>
                      {textes.actions.annulerInscription}
                    </Button>
                  ) : null}
                </div>
              </CardContent>
            </Card>
          )
        })}
      </div>

      <Pagination pagination={query.data?.meta?.pagination} onPageChange={setPage} disabled={query.isFetching} />

      <Dialog open={Boolean(cancelTarget)} onOpenChange={(open) => { if (!open) setCancelTarget(null) }}>
        <DialogHeader>
          <DialogTitle>{textes.mesInscriptions.annulerTitre}</DialogTitle>
          <DialogDescription>{textes.mesInscriptions.annulerConfirmation}</DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <Button variant="outline" onClick={() => setCancelTarget(null)} disabled={cancelMutation.isPending}>
            {textes.actions.retour}
          </Button>
          <Button
            variant="destructive"
            onClick={() => cancelTarget && cancelMutation.mutate(cancelTarget)}
            disabled={cancelMutation.isPending}
          >
            {cancelMutation.isPending ? textes.app.chargement : textes.actions.confirmer}
          </Button>
        </DialogFooter>
      </Dialog>
    </div>
  )
}
