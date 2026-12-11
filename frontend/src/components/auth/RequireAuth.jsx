import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useMe } from '@/lib/api/authHooks'
import { textes } from '@/lib/textes'

function SessionSkeleton() {
  return (
    <div className="mx-auto max-w-md space-y-4 py-10" aria-busy="true" aria-label={textes.app.chargement}>
      <div className="h-8 w-40 animate-pulse rounded bg-accent" />
      <div className="h-24 animate-pulse rounded-lg bg-accent" />
      <div className="h-24 animate-pulse rounded-lg bg-accent" />
    </div>
  )
}

export function RequireAuth() {
  const location = useLocation()
  const { data, isLoading } = useMe()

  if (isLoading) return <SessionSkeleton />

  const user = data?.data
  if (!user) {
    return (
      <Navigate
        to="/connexion"
        replace
        state={{ from: location, message: textes.auth.connexionRequise }}
      />
    )
  }

  return <Outlet />
}

