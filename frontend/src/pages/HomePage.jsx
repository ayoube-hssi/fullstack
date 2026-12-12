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
            <Button asChild size="lg">
              <Link to="/evenements">{textes.accueil.voirEvenements} <ArrowRight className="size-4" /></Link>
            </Button>
            <Button asChild variant="outline" size="lg">
              <Link to="/inscription">{textes.navigation.inscription}</Link>
            </Button>
          </div>
        </div>
      </section>

      <section className="grid gap-4 md:grid-cols-3">
        <Feature icon={Search} title="Recherche simple" text="Trouvez rapidement un événement par mot-clé, catégorie ou période." />
        <Feature icon={CalendarCheck} title="Inscription en ligne" text="Inscrivez-vous en quelques clics et suivez vos places." />
        <Feature icon={ShieldCheck} title="Accès sécurisé" text="Connexion sécurisée et rôles adaptés à chaque profil." />
      </section>

      <section className="space-y-4">
        <div className="flex items-end justify-between gap-4">
          <div>
            <h2 className="text-2xl font-semibold tracking-tight">{textes.accueil.sectionProchains}</h2>
            <p className="text-sm text-muted-foreground">{textes.accueil.sectionProchainsDescription}</p>
          </div>
          <Button asChild variant="ghost"><Link to="/evenements">{textes.navigation.evenements}</Link></Button>
        </div>

        {isError ? <ErrorState message={textes.accueil.erreurChargement} onRetry={() => refetch()} /> : null}

        {isLoading ? (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {Array.from({ length: 3 }).map((_, i) => <EventCardSkeleton key={i} />)}
          </div>
        ) : null}

        {!isLoading && !isError && events.length === 0 ? <EmptyState message={textes.accueil.aucunEvenement} /> : null}

        {!isLoading && !isError && events.length > 0 ? (
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {events.map((event) => <EventCard key={event.id} event={event} />)}
          </div>
        ) : null}
      </section>
    </div>
  )
}

function Feature({ icon, title, text }) { const Icon = icon
  return (
    <Card>
      <CardHeader className="space-y-3">
        <div className="inline-flex size-10 items-center justify-center rounded-md bg-muted">
          <Icon className="size-5" />
        </div>
        <CardTitle className="text-base">{title}</CardTitle>
      </CardHeader>
      <CardContent className="pt-0 text-sm text-muted-foreground">{text}</CardContent>
    </Card>
  )
}
