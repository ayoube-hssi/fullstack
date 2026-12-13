import { Link, Navigate, Outlet } from 'react-router-dom'
import { ShieldAlert } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { useMe } from '@/lib/api/authHooks'
import { textes } from '@/lib/textes'

function SessionSkeleton() {
  return (
    <div className="mx-auto max-w-md space-y-4 py-10" aria-busy="true" aria-label={textes.app.chargement}>
      <div className="h-8 w-40 animate-pulse rounded bg-accent" />
      <div className="h-24 animate-pulse rounded-lg bg-accent" />
    </div>
  )
}

export function RequirePermission({ permission }) {
  const { data, isLoading } = useMe()

  if (isLoading) return <SessionSkeleton />

  const user = data?.data
  const permissions = user?.attributes?.permissions ?? []

  if (!user) {
    return <Navigate to="/connexion" replace state={{ message: textes.auth.connexionRequise }} />
  }

  if (!permissions.includes(permission)) {
    return (
      <div className="mx-auto max-w-xl py-8">
        <Card>
          <CardHeader className="items-center text-center">
            <ShieldAlert className="size-10 text-destructive" />
            <CardTitle className="text-2xl">{textes.erreurs.accesPage}</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4 text-center">
            <p className="text-sm text-muted-foreground">{textes.erreurs.accesRefuse}</p>
            <Button asChild>
              <Link to="/">{textes.app.retourAccueil}</Link>
            </Button>
          </CardContent>
        </Card>
      </div>
    )
  }

  return <Outlet />
}
