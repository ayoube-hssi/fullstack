import { useEffect, useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { ArrowLeft, Download, Search } from 'lucide-react'
import { Link, useParams } from 'react-router-dom'
import { EmptyState, ErrorState } from '@/components/EventCard'
import { Pagination } from '@/components/Pagination'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Select } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { useToast } from '@/components/ui/toast'
import { getErrorMessage } from '@/lib/api/errors'
import { eventsApi } from '@/lib/api/events'
import { registrationsApi } from '@/lib/api/registrations'
import { formatDateShort } from '@/lib/format'
import { textes } from '@/lib/textes'

const statusVariant = { confirmed: 'success', cancelled: 'destructive', waitlisted: 'warning' }

export default function ParticipantsPage() {
  const { id } = useParams()
  const toast = useToast()
  const [search, setSearch] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [exporting, setExporting] = useState(false)

  useEffect(() => {
    const handle = window.setTimeout(() => {
      setDebouncedSearch(search.trim())
      setPage(1)
    }, 300)
    return () => window.clearTimeout(handle)
  }, [search])

  const eventQuery = useQuery({
    queryKey: ['events', 'mine', 'detail', id],
    queryFn: () => eventsApi.getMine(id),
  })

  const registrationsQuery = useQuery({
    queryKey: ['registrations', 'event', id, { q: debouncedSearch, status, page }],
    queryFn: () => registrationsApi.forEvent(id, {
      q: debouncedSearch || undefined,
      status: status || undefined,
      page,
      perPage: 15,
    }),
    enabled: Boolean(id),
  })

  const registrations = registrationsQuery.data?.data ?? []
  const eventAttributes = eventQuery.data?.data?.attributes

  async function handleExport() {
    setExporting(true)
    try {
      const { blob, filename } = await registrationsApi.exportCsv(
        id,
        `inscriptions-${eventAttributes?.slug ?? id}.csv`,
      )
      const url = URL.createObjectURL(blob)
      const anchor = document.createElement('a')
      anchor.href = url
      anchor.download = filename
      document.body.appendChild(anchor)
      anchor.click()
      anchor.remove()
      URL.revokeObjectURL(url)
      toast.success(textes.participants.exportReussi)
    } catch (error) {
      toast.error(getErrorMessage(error, textes.participants.exportErreur))
    } finally {
      setExporting(false)
    }
  }

  if (eventQuery.isError) {
    return <ErrorState message={textes.participants.eventIntrouvable} onRetry={() => eventQuery.refetch()} />
  }

  return (
    <div className="space-y-6">
      <Button asChild variant="ghost" className="-ml-3 w-fit">
        <Link to="/mes-evenements"><ArrowLeft className="size-4" />{textes.participants.retour}</Link>
      </Button>

      <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-3xl font-bold tracking-tight">
            {textes.participants.titre}{eventAttributes ? ` — ${eventAttributes.title}` : ''}
          </h1>
          <p className="text-muted-foreground">{textes.participants.description}</p>
        </div>
        <Button variant="outline" onClick={handleExport} disabled={exporting || registrations.length === 0}>
          <Download className="size-4" />
          {exporting ? textes.participants.exportEnCours : textes.actions.exporter}
        </Button>
      </div>

      <div className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row">
        <div className="relative flex-1">
          <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
          <Input
            className="pl-9"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
            placeholder={textes.participants.recherche}
            aria-label={textes.actions.rechercher}
          />
        </div>
        <Select
          className="sm:w-56"
          value={status}
          onChange={(event) => { setStatus(event.target.value); setPage(1) }}
          aria-label={textes.participants.statut}
        >
          <option value="">{textes.participants.tousStatuts}</option>
          <option value="confirmed">{textes.mesInscriptions.inscriptionConfirmee}</option>
          <option value="cancelled">{textes.mesInscriptions.inscriptionAnnulee}</option>
          <option value="waitlisted">{textes.mesInscriptions.listeAttente}</option>
        </Select>
      </div>

      {registrationsQuery.isError ? (
        <ErrorState message={textes.participants.erreurChargement} onRetry={() => registrationsQuery.refetch()} />
      ) : null}

      {registrationsQuery.isLoading ? (
        <Card><CardContent className="py-6"><div className="h-32 animate-pulse rounded bg-muted" /></CardContent></Card>
      ) : null}

      {!registrationsQuery.isLoading && !registrationsQuery.isError && registrations.length === 0 ? (
        <EmptyState message={textes.participants.aucun} />
      ) : null}

      {!registrationsQuery.isLoading && !registrationsQuery.isError && registrations.length > 0 ? (
        <Card>
          <CardHeader>
            <CardTitle className="text-base">
              {registrationsQuery.data?.meta?.pagination?.total ?? registrations.length} inscription(s)
            </CardTitle>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>{textes.participants.nom}</TableHead>
                  <TableHead>{textes.participants.email}</TableHead>
                  <TableHead>{textes.participants.statut}</TableHead>
                  <TableHead>{textes.participants.dateInscription}</TableHead>
                  <TableHead>{textes.participants.dateAnnulation}</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {registrations.map((registration) => {
                  const user = registration.attributes.user
                  const includedUser = (registrationsQuery.data?.included ?? []).find(
                    (document) => document.type === 'users' && document.id === registration.relationships?.user?.data?.id,
                  )
                  const name = user?.name ?? includedUser?.attributes?.name ?? '—'
                  const email = user?.email ?? includedUser?.attributes?.email ?? '—'

                  return (
                    <TableRow key={registration.id}>
                      <TableCell className="font-medium">{name}</TableCell>
                      <TableCell>{email}</TableCell>
                      <TableCell>
                        <Badge variant={statusVariant[registration.attributes.status] ?? 'secondary'}>
                          {registration.attributes.status_label}
                        </Badge>
                      </TableCell>
                      <TableCell>{formatDateShort(registration.attributes.registered_at)}</TableCell>
                      <TableCell>{formatDateShort(registration.attributes.cancelled_at)}</TableCell>
                    </TableRow>
                  )
                })}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      ) : null}

      <Pagination
        pagination={registrationsQuery.data?.meta?.pagination}
        onPageChange={setPage}
        disabled={registrationsQuery.isFetching}
      />
    </div>
  )
}
