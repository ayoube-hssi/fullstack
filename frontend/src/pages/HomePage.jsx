import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { ArrowRight, CalendarCheck, Search, ShieldCheck } from 'lucide-react'
import { EmptyState, ErrorState, EventCard, EventCardSkeleton } from '@/components/EventCard'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { eventsApi } from '@/lib/api/events'
import { textes } from '@/lib/textes'

export default function HomePage() {
  const { data, isLoading, isError, refetch } = useQuery({
    queryKey: ['events', 'home'],
    queryFn: () => eventsApi.list({ perPage: 6, sort: 'starts_at' }),
  })

  const events = data?.data ?? []

  return (
    <div className="space-y-12">
      <section className="rounded-2xl border bg-gradient-to-br from-background to-muted/40 px-6 py-12 md:px-10">
        <div className="max-w-2xl space-y-4">
          <p className="inline-flex rounded-full border bg-background px-3 py-1 text-xs font-medium text-muted-foreground">Plateforme en français</p>
          <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">{textes.accueil.heroTitre}</h1>
          <p className="text-base text-muted-foreground sm:text-lg">{textes.accueil.heroSousTitre}</p>
          <div className="flex flex-wrap gap-3 pt-2">
            <Button asChild><Link to="/evenements">{textes.accueil.voirEvenements}<ArrowRight className="size-4" /></Link></Button>
            <Button asChild variant="outline"><Link to="/inscription">{textes.navigation.inscription}</Link></Button>
          </div>
        </div>

        <div className="mt-10 grid gap-4 sm:grid-cols-3">
          <Card><CardHeader className="pb-2"><CardTitle className="flex items-center gap-2 text-base"><Search className="size-4" /> Découvrir</CardTitle></CardHeader><CardContent className="text-sm text-muted-foreground">Trouvez des événements par date, catégorie ou mot-clé.</CardContent></Card>
          <Card><CardHeader className="pb-2"><CardTitle className="flex items-center gap-2 text-base"><CalendarCheck className="size-4" /> S'inscrire</CardTitle></CardHeader><CardContent className="text-sm text-muted-foreground">Réservez votre place en toute sécurité, sans surréservation.</CardContent></Card>
          <Card><CardHeader className="pb-2"><CardTitle className="flex items-center gap-2 text-base"><ShieldCheck className="size-4" /> Gérer</CardTitle></CardHeader><CardContent className="text-sm text-muted-foreground">Suivez vos inscriptions et recevez des rappels par e-mail.</CardContent></Card>
        </div>
      </section>

      <section className="space-y-4">
        <div className="flex items-end justify-between gap-4">
          <div>
            <h2 className="text-2xl font-semibold tracking-tight">{textes.accueil.sectionProchains}</h2>
            <p className="text-sm text-muted-foreground">{textes.accueil.sectionProchainsDescription}</p>
          </div>
          <Button asChild variant="ghost"><Link to="/evenements">Tout voir</Link></Button>
        </div>

        {isLoading && <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{Array.from({ length: 3 }).map((_, i) => <EventCardSkeleton key={i} />)}</div>}
        {isError && <ErrorState message={textes.accueil.erreurChargement} onRetry={() => void refetch()} />}
        {!isLoading && !isError && events.length === 0 && <EmptyState message={textes.accueil.aucunEvenement} />}
        {!isLoading && !isError && events.length > 0 && <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">{events.map((event) => <EventCard key={event.id} event={event} />)}</div>}
      </section>
    </div>
  )
}
