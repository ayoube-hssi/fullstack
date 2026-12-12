import { useEffect, useMemo, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft, CalendarDays, Clock, MapPin, Users } from 'lucide-react'
import { Link, useLocation, useNavigate, useParams } from 'react-router-dom'
import { ErrorState } from '@/components/EventCard'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { useMe } from '@/lib/api/authHooks'
import { eventsApi } from '@/lib/api/events'
import { ApiError } from '@/lib/api/client'
import { registrationsApi } from '@/lib/api/registrations'
import { textes } from '@/lib/textes'

const statusVariant = { draft: 'secondary', published: 'success', cancelled: 'destructive', completed: 'warning' }
const dateFormat = new Intl.DateTimeFormat('fr-FR', { dateStyle: 'full', timeStyle: 'short' })

function formatDate(value) {
  if (!value) return '—'
  return dateFormat.format(new Date(value))
}

function findExistingRegistration(registrationsData, eventId) {
  const items = registrationsData?.data ?? []
  return items.find((r) => {
    const sameEvent = String(r.attributes?.event_id ?? r.relationships?.event?.data?.id) === String(eventId)
    return sameEvent && r.attributes?.status !== 'cancelled'
  }) ?? null
}

export default function EventDetailPage() {
  const { slug = '' } = useParams()
  const navigate = useNavigate()
  const location = useLocation()
  const queryClient = useQueryClient()
  const meQuery = useMe()
  const user = meQuery.data?.data ?? null
  const [justConfirmed, setJustConfirmed] = useState(false)

  const eventQuery = useQuery({
    queryKey: ['events', 'detail', slug],
    queryFn: () => eventsApi.getBySlug(slug),
    enabled: Boolean(slug),
  })

  const event = eventQuery.data?.data
  const eventId = event?.id

  const myRegsQuery = useQuery({
    queryKey: ['registrations', 'me'],
    queryFn: () => registrationsApi.mine({ perPage: 100 }),
    enabled: Boolean(user),
  })

  const existingRegistration = useMemo(() => findExistingRegistration(myRegsQuery.data, eventId), [myRegsQuery.data, eventId])

  const registerMutation = useMutation({
    mutationFn: () => registrationsApi.register(eventId),
    onMutate: async () => {
      await queryClient.cancelQueries({ queryKey: ['events', 'detail', slug] })
      const previous = queryClient.getQueryData(['events', 'detail', slug])
      queryClient.setQueryData(['events', 'detail', slug], (old) => {
        if (!old?.data?.attributes) return old
        const attrs = old.data.attributes
        if (attrs.remaining_places <= 0) return old
        return {
          ...old,
          data: {
            ...old.data,
            attributes: { ...attrs, remaining_places: attrs.remaining_places - 1 },
          },
        }
      })
      return { previous }
    },
    onError: (_err, _vars, ctx) => {
      if (ctx?.previous) queryClient.setQueryData(['events', 'detail', slug], ctx.previous)
      setJustConfirmed(false)
    },
    onSuccess: (data) => {
      const reg = data?.data
      setJustConfirmed(true)
      if (!reg) return
      queryClient.setQueryData(['registrations', 'me'], (old) => {
        const current = old?.data ?? []
        const exists = current.some((r) => String(r.id) === String(reg.id))
        if (exists) return old
        return { ...(old ?? {}), data: [reg, ...current] }
      })
    },
    onSettled: () => {
      queryClient.invalidateQueries({ queryKey: ['events', 'detail', slug] })
      queryClient.invalidateQueries({ queryKey: ['events', 'list'] })
      queryClient.invalidateQueries({ queryKey: ['registrations', 'me'] })
    },
  })

  const activeRegistration = existingRegistration || (registerMutation.data?.data?.attributes?.status !== 'cancelled' ? registerMutation.data?.data : null)
  const isRegistered = Boolean(activeRegistration) || justConfirmed

  const cancelMutation = useMutation({
    mutationFn: () => registrationsApi.cancel(activeRegistration.id),
    onMutate: async () => {
      await queryClient.cancelQueries({ queryKey: ['events', 'detail', slug] })
      const previous = queryClient.getQueryData(['events', 'detail', slug])
      queryClient.setQueryData(['events', 'detail', slug], (old) => {
        if (!old?.data?.attributes) return old
        const attrs = old.data.attributes
        return {
          ...old,
          data: {
            ...old.data,
            attributes: { ...attrs, remaining_places: Math.min(attrs.capacity, (attrs.remaining_places ?? 0) + 1) },
          },
        }
      })
      return { previous }
    },
    onError: (_err, _vars, ctx) => {
      if (ctx?.previous) queryClient.setQueryData(['events', 'detail', slug], ctx.previous)
    },
    onSuccess: () => {
      registerMutation.reset()
      setJustConfirmed(false)
      queryClient.setQueryData(['registrations', 'me'], (old) => {
        const current = old?.data ?? []
        return { ...(old ?? {}), data: current.filter((r) => String(r.id) !== String(activeRegistration?.id)) }
      })
    },
    onSettled: () => {
      queryClient.invalidateQueries({ queryKey: ['events', 'detail', slug] })
      queryClient.invalidateQueries({ queryKey: ['events', 'list'] })
      queryClient.invalidateQueries({ queryKey: ['registrations', 'me'] })
    },
  })

  useEffect(() => {
    if (event?.attributes?.title) {
      document.title = `${event.attributes.title} | ${textes.app.nom}`
    }
    return () => { document.title = textes.app.nom }
  }, [event?.attributes?.title])

  if (eventQuery.isLoading) {
    return (
      <div className="space-y-4">
        <Skeleton className="h-8 w-64" />
        <Skeleton className="h-64 w-full" />
      </div>
    )
  }

  if (eventQuery.isError || !event) {
    return <ErrorState message={textes.evenements.erreurDetail} onRetry={() => eventQuery.refetch()} />
  }

  const a = event.attributes
  const isFull = a.remaining_places <= 0
  const deadlinePassed = a.registration_deadline ? new Date(a.registration_deadline).getTime() < Date.now() : false
  const canRegister = a.status === 'published' && !isFull && !deadlinePassed
  const isAuthenticated = Boolean(user)
  const mutationError = registerMutation.error || cancelMutation.error
  const mutationMessage = mutationError instanceof ApiError ? mutationError.message : mutationError ? textes.erreurs.generique : null

  function handleRegister() {
    if (!isAuthenticated) {
      navigate('/connexion', { state: { from: location, message: textes.auth.connexionRequise } })
      return
    }
    registerMutation.mutate()
  }

  return (
    <div className="space-y-6">
      <Button asChild variant="ghost" className="-ml-3 w-fit">
        <Link to="/evenements"><ArrowLeft className="size-4" />{textes.evenements.retourListe}</Link>
      </Button>

      <div className="grid gap-6 lg:grid-cols-[2fr_1fr]">
        <div className="space-y-6">
          {a.cover_url ? (
            <img src={a.cover_url} alt={a.title} className="aspect-[16/9] w-full rounded-xl border object-cover" loading="lazy" />
          ) : null}

          <Card>
            <CardHeader className="space-y-3">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="space-y-2">
                  <p className="text-sm text-muted-foreground">{a.category?.name ?? '—'}</p>
                  <CardTitle className="text-2xl leading-tight sm:text-3xl">{a.title}</CardTitle>
                </div>
                <Badge variant={statusVariant[a.status] ?? 'secondary'}>{a.status_label}</Badge>
              </div>
            </CardHeader>
            <CardContent className="space-y-6">
              <div className="grid gap-3 text-sm sm:grid-cols-2">
                <p className="flex items-center gap-2"><CalendarDays className="size-4 text-muted-foreground" /><span><span className="text-muted-foreground">{textes.evenements.date} : </span>{formatDate(a.starts_at)}</span></p>
                <p className="flex items-center gap-2"><Clock className="size-4 text-muted-foreground" /><span><span className="text-muted-foreground">{textes.evenements.dateFin} : </span>{formatDate(a.ends_at)}</span></p>
                <p className="flex items-center gap-2"><MapPin className="size-4 text-muted-foreground" /><span><span className="text-muted-foreground">{textes.evenements.lieu} : </span>{a.location}</span></p>
                <p className="flex items-center gap-2"><Users className="size-4 text-muted-foreground" /><span><span className="text-muted-foreground">{textes.evenements.capacite} : </span>{a.capacity} ({a.remaining_places} {textes.evenements.placesRestantes.toLowerCase()})</span></p>
                <p className="flex items-center gap-2 sm:col-span-2"><Clock className="size-4 text-muted-foreground" /><span><span className="text-muted-foreground">{textes.evenements.dateLimiteInscription} : </span>{formatDate(a.registration_deadline)}</span></p>
              </div>

              <div className="space-y-2">
                <h2 className="text-base font-semibold">{textes.evenements.description}</h2>
                <p className="whitespace-pre-line text-sm leading-6 text-muted-foreground">{a.description}</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <Card className="h-fit">
          <CardHeader>
            <CardTitle className="text-lg">Inscription</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="rounded-md border bg-muted/30 p-3 text-sm">
              <p className="font-medium">{isFull ? textes.evenements.complet : `${a.remaining_places} ${textes.evenements.placesRestantes.toLowerCase()}`}</p>
              <p className="mt-1 text-muted-foreground">{textes.evenements.dateLimiteInscription} : {formatDate(a.registration_deadline)}</p>
            </div>

            {mutationMessage ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{mutationMessage}</p> : null}
            {justConfirmed ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{textes.evenements.inscriptionConfirmee}</p> : null}

            {!isAuthenticated ? (
              <div className="space-y-3">
                <p className="text-sm text-muted-foreground">{textes.evenements.connexionPourInscrire}</p>
                <Button className="w-full" onClick={handleRegister}>{textes.navigation.connexion}</Button>
              </div>
            ) : isRegistered ? (
              <div className="space-y-3">
                {!justConfirmed ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{textes.evenements.dejaInscrit}</p> : null}
                {activeRegistration ? (
                  <Button variant="outline" className="w-full" onClick={() => cancelMutation.mutate()} disabled={cancelMutation.isPending}>
                    {cancelMutation.isPending ? textes.app.chargement : textes.evenements.annulerInscription}
                  </Button>
                ) : (
                  <p className="text-sm text-muted-foreground">{textes.evenements.dejaInscrit}</p>
                )}
              </div>
            ) : canRegister ? (
              <Button className="w-full" onClick={handleRegister} disabled={registerMutation.isPending}>
                {registerMutation.isPending ? textes.evenements.inscriptionEnCours : textes.evenements.inscription}
              </Button>
            ) : (
              <div className="space-y-2">
                <Button className="w-full" disabled>{textes.evenements.inscription}</Button>
                <p className="text-sm text-muted-foreground">
                  {isFull ? textes.evenements.complet : deadlinePassed ? textes.evenements.deadlineDepassee : textes.evenements.evenementNonDisponible}
                </p>
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
