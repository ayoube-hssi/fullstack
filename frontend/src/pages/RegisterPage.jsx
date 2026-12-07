import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { textes } from '@/lib/textes'

export default function RegisterPage() {
  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.inscriptionTitre}</CardTitle>
          <CardDescription>Créez un compte pour vous inscrire aux événements.</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4 text-sm text-muted-foreground">
          <p>L'inscription complète sera implémentée en phase 9.</p>
          <div className="flex gap-2">
            <Button asChild className="flex-1"><Link to="/connexion">{textes.navigation.connexion}</Link></Button>
            <Button asChild variant="outline" className="flex-1"><Link to="/">{textes.app.retourAccueil}</Link></Button>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
