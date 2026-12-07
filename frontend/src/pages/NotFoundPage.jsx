import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { textes } from '@/lib/textes'

export default function NotFoundPage() {
  return (
    <div className="flex min-h-[50vh] flex-col items-center justify-center px-4 text-center">
      <p className="text-sm font-medium text-muted-foreground">404</p>
      <h1 className="mt-2 text-3xl font-bold tracking-tight">{textes.erreurs.pageIntrouvableTitre}</h1>
      <p className="mt-3 max-w-md text-muted-foreground">{textes.erreurs.pageIntrouvableDescription}</p>
      <Button asChild className="mt-6"><Link to="/">{textes.app.retourAccueil}</Link></Button>
    </div>
  )
}
