import { Link, useLocation } from 'react-router-dom'
import { useState } from 'react'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { useMe, useResendVerification } from '@/lib/api/authHooks'
import { getErrorMessage } from '@/lib/api/errors'
import { textes } from '@/lib/textes'

export default function VerifyEmailPage() {
  const location = useLocation()
  const { data } = useMe()
  const resend = useResendVerification()
  const [status, setStatus] = useState(null)
  const [error, setError] = useState(null)

  const email = data?.data?.attributes?.email ?? location.state?.email ?? ''
  const alreadyVerified = Boolean(data?.data?.attributes?.email_verified_at)

  async function onResend() {
    setStatus(null)
    setError(null)
    try {
      await resend.mutateAsync()
      setStatus(textes.auth.verificationEnvoyee)
    } catch (e) {
      setError(getErrorMessage(e, textes.erreurs.generique))
    }
  }

  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.verificationTitre}</CardTitle>
          <CardDescription>{textes.auth.verificationDescription}</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4">
          {location.state?.message ? <p className="rounded-md border bg-muted/40 p-3 text-sm">{location.state.message}</p> : null}
          {alreadyVerified ? (
            <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{textes.auth.emailVerifie}</p>
          ) : (
            <p className="rounded-md border bg-muted/40 p-3 text-sm text-muted-foreground">{textes.auth.verificationDescription}</p>
          )}
          {status ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{status}</p> : null}
          {error ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{error}</p> : null}
          {email ? <p className="text-sm text-muted-foreground">Adresse : <span className="font-medium text-foreground">{email}</span></p> : null}

          <div className="flex gap-2">
            <Button onClick={onResend} disabled={resend.isPending || alreadyVerified} className="flex-1">
              {resend.isPending ? textes.app.chargement : textes.auth.renvoyerVerification}
            </Button>
            <Button asChild variant="outline" className="flex-1">
              <Link to="/connexion">{textes.navigation.connexion}</Link>
            </Button>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
