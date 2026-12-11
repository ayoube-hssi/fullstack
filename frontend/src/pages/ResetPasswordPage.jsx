import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useResetPassword } from '@/lib/api/authHooks'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { resetPasswordSchema } from '@/lib/validators/authSchemas'
import { textes } from '@/lib/textes'

export default function ResetPasswordPage() {
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const mutation = useResetPassword()
  const [formError, setFormError] = useState(null)

  const form = useForm({
    resolver: zodResolver(resetPasswordSchema),
    defaultValues: {
      token: params.get('token') ?? '',
      email: params.get('email') ?? '',
      password: '',
      password_confirmation: '',
    },
  })

  const onSubmit = form.handleSubmit(async (values) => {
    setFormError(null)
    try {
      await mutation.mutateAsync(values)
      navigate('/connexion', { replace: true, state: { message: textes.auth.motDePasseReinitialise } })
    } catch (error) {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => form.setError(field, { type: 'server', message }))
      setFormError(getErrorMessage(error, textes.erreurs.generique))
    }
  })

  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.reinitialisationTitre}</CardTitle>
          <CardDescription>{textes.auth.reinitialisationDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onSubmit} noValidate>
            {formError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{formError}</p> : null}
            <input type="hidden" {...form.register('token')} />
            <div className="space-y-2">
              <Label htmlFor="email">{textes.auth.email}</Label>
              <Input id="email" type="email" autoComplete="email" {...form.register('email')} aria-invalid={!!form.formState.errors.email} />
              {form.formState.errors.email ? <p className="text-sm text-destructive">{form.formState.errors.email.message}</p> : null}
            </div>
            <div className="space-y-2">
              <Label htmlFor="password">{textes.auth.nouveauMotDePasse}</Label>
              <Input id="password" type="password" autoComplete="new-password" {...form.register('password')} aria-invalid={!!form.formState.errors.password} />
              {form.formState.errors.password ? <p className="text-sm text-destructive">{form.formState.errors.password.message}</p> : null}
            </div>
            <div className="space-y-2">
              <Label htmlFor="password_confirmation">{textes.auth.confirmerMotDePasse}</Label>
              <Input id="password_confirmation" type="password" autoComplete="new-password" {...form.register('password_confirmation')} aria-invalid={!!form.formState.errors.password_confirmation} />
              {form.formState.errors.password_confirmation ? <p className="text-sm text-destructive">{form.formState.errors.password_confirmation.message}</p> : null}
            </div>
            <Button type="submit" className="w-full" disabled={mutation.isPending}>
              {mutation.isPending ? textes.app.chargement : textes.auth.reinitialiser}
            </Button>
            <p className="text-center text-sm text-muted-foreground">
              <Link to="/connexion" className="text-primary underline-offset-4 hover:underline">{textes.navigation.connexion}</Link>
            </p>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
