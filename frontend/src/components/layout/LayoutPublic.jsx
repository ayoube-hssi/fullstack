import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { CalendarDays } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { useLogout, useMe } from '@/lib/api/authHooks'
import { textes } from '@/lib/textes'

export function LayoutPublic() {
  const navigate = useNavigate()
  const { data } = useMe()
  const logout = useLogout()
  const user = data?.data
  const name = user?.attributes?.name
  const permissions = user?.attributes?.permissions ?? []
  const canOrganize = permissions.includes('events.create')

  async function onLogout() {
    await logout.mutateAsync()
    navigate('/connexion', { replace: true, state: { message: textes.auth.deconnexionReussie } })
  }

  return (
    <div className="min-h-screen bg-background text-foreground">
      <header className="border-b bg-background/95 backdrop-blur">
        <div className="mx-auto flex min-h-16 max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-2">
          <Link to="/" className="flex items-center gap-2 font-semibold">
            <span className="inline-flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground">
              <CalendarDays className="size-4" />
            </span>
            <span>{textes.app.nom}</span>
          </Link>
          <nav className="flex flex-wrap items-center justify-end gap-1 sm:gap-2">
            <Button asChild variant="ghost" size="sm"><NavLink to="/">{textes.navigation.accueil}</NavLink></Button>
            <Button asChild variant="ghost" size="sm"><NavLink to="/evenements">{textes.navigation.evenements}</NavLink></Button>
            {user ? (
              <>
                <Button asChild variant="ghost" size="sm"><NavLink to="/tableau-de-bord">{textes.navigation.tableauDeBord}</NavLink></Button>
                <Button asChild variant="ghost" size="sm"><NavLink to="/mes-inscriptions">{textes.navigation.mesInscriptions}</NavLink></Button>
                {canOrganize ? (
                  <Button asChild variant="ghost" size="sm"><NavLink to="/mes-evenements">{textes.navigation.mesEvenements}</NavLink></Button>
                ) : null}
                <Button asChild variant="ghost" size="sm"><NavLink to="/profil">{name || textes.navigation.monProfil}</NavLink></Button>
                <Button variant="outline" size="sm" onClick={onLogout} disabled={logout.isPending}>{textes.navigation.deconnexion}</Button>
              </>
            ) : (
              <Button asChild variant="outline" size="sm"><Link to="/connexion">{textes.navigation.connexion}</Link></Button>
            )}
          </nav>
        </div>
      </header>

      <main className="mx-auto max-w-6xl px-4 py-8">
        <Outlet />
      </main>

      <footer className="border-t">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-6 text-sm text-muted-foreground">
          <p>© {new Date().getFullYear()} {textes.app.nom}. {textes.piedDePage.droits}</p>
          <p>API v1</p>
        </div>
      </footer>
    </div>
  )
}
