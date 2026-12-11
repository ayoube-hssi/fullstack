import { Navigate, Outlet } from 'react-router-dom'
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

export function RequireRole({ role }) {
  const { data, isLoading } = useMe()

  if (isLoading) return <SessionSkeleton />

  const user = data?.data
  const roles = user?.attributes?.roles ?? []

  if (!user) {
    return <Navigate to="/connexion" replace state={{ message: textes.auth.connexionRequise }} />
  }

  if (!roles.includes(role)) {
    return <Navigate to="/" replace state={{ message: textes.erreurs.accesRefuse }} />
  }

  return <Outlet />
}
