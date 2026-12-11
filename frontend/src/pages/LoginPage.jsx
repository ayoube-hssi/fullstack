import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useLogin } from '@/lib/api/authHooks'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { loginSchema } from '@/lib/validators/authSchemas'
import { textes } from '@/lib/textes'

function readAuthMessage() {
  if (typeof window === 'undefined') return null
  try {
    const msg = window.sessionStorage.getItem('auth:message')
    if (msg) window.sessionStorage.removeItem('auth:message')
    return msg
  } catch {
    return null
  }
}

export default function LoginPage() {
  const navigate = useNavigate()
  const location = useLocation()
  const login = useLogin()
  const [formError, setFormError] = useState(null)
  const [infoMessage, setInfoMessage] = useState(() => location.state?.message ?? readAuthMessage())

  useEffect(() => {
    if (location.state?.message) {
      window.history.replaceState({}, document.title, window.location.pathname)
    }
  }, [location.state])

  const form = useForm({
    resolver: zodResolver(loginSchema),
    defaultValues: { email: '', password: '' },
  })

  const onSubmit = form.handleSubmit(async (values) => {
    setFormError(null)
    try {
      await login.mutateAsync(values)
      const to = location.state?.from?.pathname || '/profil'
      navigate(to, { replace: true })
    } catch (error) {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => {
        form.setError(field, { type: 'server', message })
      })
      setFormError(getErrorMessage(error, textes.erreurs.identifiantsInvalides))
    }
  })

  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.connexionTitre}</CardTitle>
          <CardDescription>{textes.auth.connexionDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onSubmit} noValidate>
            {infoMessage ? <p className="rounded-md border bg-muted/40 p-3 text-sm" role="status">{infoMessage}</p> : null}
            {formError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive" role="alert">{formError}</p> : null}

            <div className="space-y-2">
              <Label htmlFor="email">{textes.auth.email}</Label>
              <Input id="email" type="email" autoComplete="email" {...form.register('email')} aria-invalid={!!form.formState.errors.email} />
              {form.formState.errors.email ? <p className="text-sm text-destructive" role="alert">{form.formState.errors.email.message}</p> : null}
            </div>

            <div className="space-y-2">
              <div className="flex items-center justify-between gap-2">
                <Label htmlFor="password">{textes.auth.motDePasse}</Label>
                <Link to="/mot-de-passe-oublie" className="text-sm text-primary underline-offset-4 hover:underline">{textes.auth.motDePasseOublie}</Link>
              </div>
              <Input id="password" type="password" autoComplete="current-password" {...form.register('password')} aria-invalid={!!form.formState.errors.password} />
              {form.formState.errors.password ? <p className="text-sm text-destructive" role="alert">{form.formState.errors.password.message}</p> : null}
            </div>

            <Button type="submit" className="w-full" disabled={login.isPending}>
              {login.isPending ? textes.app.chargement : textes.auth.seConnecter}
            </Button>

            <p className="text-center text-sm text-muted-foreground">
              {textes.auth.pasDeCompte}{' '}
              <Link to="/inscription" className="text-primary underline-offset-4 hover:underline">{textes.navigation.inscription}</Link>
            </p>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
