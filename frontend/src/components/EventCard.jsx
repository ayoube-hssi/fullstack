import { AlertCircle, CalendarDays, MapPin, Users } from 'lucide-react'
import { Link } from 'react-router-dom'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card'
import { textes } from '@/lib/textes'

const statusVariant = {
  draft: 'secondary',
  published: 'success',
  cancelled: 'destructive',
  completed: 'warning',
}

function formatDate(value) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'long', timeStyle: 'short' }).format(new Date(value))
}

export function EventCard({ event }) {
  const a = event.attributes
  const isFull = a.remaining_places <= 0

  return (
    <Card className="h-full">
      <CardHeader>
        <div className="flex items-start justify-between gap-3">
          <div className="space-y-1">
            <CardTitle className="text-lg leading-snug">{a.title}</CardTitle>
            <CardDescription className="line-clamp-2">{a.description}</CardDescription>
          </div>
          <Badge variant={statusVariant[a.status] ?? 'secondary'}>{a.status_label}</Badge>
        </div>
      </CardHeader>
      <CardContent className="space-y-2 text-sm text-muted-foreground">
        <p className="flex items-center gap-2"><CalendarDays className="size-4" /><span>{formatDate(a.starts_at)}</span></p>
        <p className="flex items-center gap-2"><MapPin className="size-4" /><span>{a.location}</span></p>
        <p className="flex items-center gap-2"><Users className="size-4" /><span>{isFull ? textes.evenements.complet : `${a.remaining_places} ${textes.evenements.placesRestantes.toLowerCase()}`}</span></p>
        {a.category?.name ? <p className="text-xs">{textes.evenements.categorie} : {a.category.name}</p> : null}
      </CardContent>
      <CardFooter className="mt-auto">
        <Button asChild className="w-full">
          <Link to={`/evenements/${encodeURIComponent(a.slug)}`}>{textes.evenements.voirDetail}</Link>
        </Button>
      </CardFooter>
    </Card>
  )
}

export function EventCardSkeleton() {
  return (
    <Card className="h-full">
      <CardHeader className="space-y-2">
        <div className="h-5 w-3/4 animate-pulse rounded bg-muted" />
        <div className="h-4 w-full animate-pulse rounded bg-muted" />
      </CardHeader>
      <CardContent className="space-y-2">
        <div className="h-4 w-2/3 animate-pulse rounded bg-muted" />
        <div className="h-4 w-1/2 animate-pulse rounded bg-muted" />
        <div className="h-4 w-1/3 animate-pulse rounded bg-muted" />
      </CardContent>
      <CardFooter>
        <div className="h-9 w-full animate-pulse rounded bg-muted" />
      </CardFooter>
    </Card>
  )
}

export function EmptyState({ message }) {
  return (
    <div className="rounded-xl border border-dashed bg-muted/20 px-6 py-10 text-center text-sm text-muted-foreground">
      {message}
    </div>
  )
}

export function ErrorState({ message, onRetry }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-xl border border-destructive/20 bg-destructive/5 px-6 py-8 text-center">
      <AlertCircle className="size-5 text-destructive" />
      <p className="text-sm text-muted-foreground">{message}</p>
      {onRetry ? <Button variant="outline" onClick={onRetry}>{textes.app.reessayer}</Button> : null}
    </div>
  )
}
