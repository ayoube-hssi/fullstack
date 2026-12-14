import { useQuery } from '@tanstack/react-query'
import { createElement } from 'react'
import { ArrowRight, CalendarCheck2, CalendarClock, Percent, Ticket } from 'lucide-react'
import { Link } from 'react-router-dom'
import { ErrorState } from '@/components/EventCard'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Progress } from '@/components/ui/progress'
import { useMe } from '@/lib/api/authHooks'
import { statsApi } from '@/lib/api/events'
import { textes } from '@/lib/textes'

function StatCard({ title, value, description, icon, progress }) {
  return (
    <Card>
      <CardHeader className="flex flex-row items-start justify-between gap-3">
        <div className="space-y-1">
          <CardDescription>{title}</CardDescription>
          <CardTitle className="text-3xl">{value}</CardTitle>
        </div>
        <span className="rounded-md bg-muted p-2 text-muted-foreground">{createElement(icon, { className: 'size-5' })}</span>
      </CardHeader>
      <CardContent className="space-y-3">
        {typeof progress === 'number' ? <Progress value={progress} label={`${title} : ${progress} %`} /> : null}
        <p className="text-sm text-muted-foreground">{description}</p>
      </CardContent>
    </Card>
  )
}

export default function DashboardPage() {
  const meQuery = useMe()
  const user = meQuery.data?.data
  const permissions = user?.attributes?.permissions ?? []
  const isOrganizer = permissions.includes('events.create')

  const statsQuery = useQuery({
    queryKey: ['me', 'stats'],
    queryFn: statsApi.get,
    enabled: Boolean(user),
  })

  const stats = statsQuery.data?.data?.attributes

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-3xl font-bold tracking-tight">{textes.tableauDeBord.titre}</h1>
        <p className="text-muted-foreground">
          {isOrganizer ? textes.tableauDeBord.description : textes.tableauDeBord.participantDescription}
        </p>
      </div>

      {statsQuery.isError ? (
        <ErrorState message={textes.tableauDeBord.erreurChargement} onRetry={() => statsQuery.refetch()} />
      ) : null}

      {!statsQuery.isError ? (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {isOrganizer ? (
            <>
              <StatCard
                title={textes.tableauDeBord.statsUpcoming}
                value={stats?.upcoming_events ?? '—'}
                description={textes.tableauDeBord.statsUpcomingDescription}
                icon={CalendarClock}
              />
              <StatCard
                title={textes.tableauDeBord.statsRegistrations}
                value={stats?.registrations_this_month ?? '—'}
                description={textes.tableauDeBord.statsRegistrationsDescription}
                icon={Ticket}
              />
              <StatCard
                title={textes.tableauDeBord.statsFillRate}
                value={stats ? `${stats.average_fill_rate} %` : '—'}
                description={textes.tableauDeBord.statsFillRateDescription}
                icon={Percent}
                progress={stats?.average_fill_rate}
              />
            </>
          ) : null}
          <StatCard
            title={textes.tableauDeBord.statsMyRegistrations}
            value={stats?.my_upcoming_registrations ?? '—'}
            description={textes.tableauDeBord.statsMyRegistrationsDescription}
            icon={CalendarCheck2}
          />
        </div>
      ) : null}

      <Card>
        <CardHeader>
          <CardTitle>{textes.tableauDeBord.liensTitre}</CardTitle>
        </CardHeader>
        <CardContent className="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
          <Button asChild variant="outline">
            <Link to="/mes-inscriptions">{textes.tableauDeBord.lienMesInscriptions}<ArrowRight className="size-4" /></Link>
          </Button>
          {isOrganizer ? (
            <>
              <Button asChild variant="outline">
                <Link to="/mes-evenements">{textes.tableauDeBord.lienMesEvenements}<ArrowRight className="size-4" /></Link>
              </Button>
              <Button asChild>
                <Link to="/mes-evenements/nouveau">{textes.tableauDeBord.lienCreerEvenement}<ArrowRight className="size-4" /></Link>
              </Button>
            </>
          ) : (
            <Button asChild>
              <Link to="/evenements">{textes.evenements.titre}<ArrowRight className="size-4" /></Link>
            </Button>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
