import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { textes } from '@/lib/textes'

export default function LoginPage() {
  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.connexionTitre}</CardTitle>
          <CardDescription>Connectez-vous pour gérer vos inscriptions.</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4 text-sm text-muted-foreground">
          <p>Le parcours d'authentification complet sera implémenté en phase 9.</p>
          <div className="flex gap-2">
            <Button asChild className="flex-1"><Link to="/inscription">{textes.navigation.inscription}</Link></Button>
            <Button asChild variant="outline" className="flex-1"><Link to="/">{textes.app.retourAccueil}</Link></Button>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
