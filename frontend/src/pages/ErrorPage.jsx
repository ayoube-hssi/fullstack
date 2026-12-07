import { isRouteErrorResponse, Link, useRouteError } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { textes } from '@/lib/textes'

export default function ErrorPage() {
  const error = useRouteError()

  let title = textes.erreurs.titre
  let message = textes.erreurs.generique

  if (isRouteErrorResponse(error)) {
    if (error.status === 404) {
      title = textes.erreurs.pageIntrouvableTitre
      message = textes.erreurs.pageIntrouvableDescription
    } else if (typeof error.statusText === 'string' && error.statusText) {
      message = error.statusText
    }
  } else if (error instanceof Error && error.message) {
    message = error.message
  }

  return (
    <div className="flex min-h-[60vh] flex-col items-center justify-center px-4 text-center">
      <p className="text-sm font-medium text-muted-foreground">Erreur</p>
      <h1 className="mt-2 text-3xl font-bold tracking-tight">{title}</h1>
      <p className="mt-3 max-w-md text-muted-foreground">{message}</p>
      <div className="mt-6 flex gap-3">
        <Button asChild><Link to="/">{textes.app.retourAccueil}</Link></Button>
        <Button variant="outline" onClick={() => window.location.reload()}>{textes.app.reessayer}</Button>
      </div>
    </div>
  )
}
