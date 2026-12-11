import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useRegister } from '@/lib/api/authHooks'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { registerSchema } from '@/lib/validators/authSchemas'
import { textes } from '@/lib/textes'

export default function RegisterPage() {
  const navigate = useNavigate()
  const registerMutation = useRegister()
  const [formError, setFormError] = useState(null)

  const form = useForm({
    resolver: zodResolver(registerSchema),
    defaultValues: { name: '', email: '', password: '', password_confirmation: '' },
  })

  const onSubmit = form.handleSubmit(async (values) => {
    setFormError(null)
    try {
      await registerMutation.mutateAsync(values)
      navigate('/verification-email', { replace: true, state: { email: values.email, message: textes.auth.inscriptionReussie } })
    } catch (error) {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => {
        form.setError(field, { type: 'server', message })
      })
      setFormError(getErrorMessage(error, textes.erreurs.validation))
    }
  })

  return (
    <div className="mx-auto max-w-md py-8">
      <Card>
        <CardHeader>
          <CardTitle>{textes.auth.inscriptionTitre}</CardTitle>
          <CardDescription>{textes.auth.inscriptionDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onSubmit} noValidate>
            {formError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{formError}</p> : null}

            <div className="space-y-2">
              <Label htmlFor="name">{textes.auth.nom}</Label>
              <Input id="name" autoComplete="name" {...form.register('name')} aria-invalid={!!form.formState.errors.name} />
              {form.formState.errors.name ? <p className="text-sm text-destructive">{form.formState.errors.name.message}</p> : null}
            </div>

            <div className="space-y-2">
              <Label htmlFor="email">{textes.auth.email}</Label>
              <Input id="email" type="email" autoComplete="email" {...form.register('email')} aria-invalid={!!form.formState.errors.email} />
              {form.formState.errors.email ? <p className="text-sm text-destructive">{form.formState.errors.email.message}</p> : null}
            </div>

            <div className="space-y-2">
              <Label htmlFor="password">{textes.auth.motDePasse}</Label>
              <Input id="password" type="password" autoComplete="new-password" {...form.register('password')} aria-invalid={!!form.formState.errors.password} />
              {form.formState.errors.password ? <p className="text-sm text-destructive">{form.formState.errors.password.message}</p> : null}
              <p className="text-xs text-muted-foreground">Minimum 12 caractères, avec majuscule, minuscule, chiffre et symbole.</p>
            </div>

            <div className="space-y-2">
              <Label htmlFor="password_confirmation">{textes.auth.confirmerMotDePasse}</Label>
              <Input id="password_confirmation" type="password" autoComplete="new-password" {...form.register('password_confirmation')} aria-invalid={!!form.formState.errors.password_confirmation} />
              {form.formState.errors.password_confirmation ? <p className="text-sm text-destructive">{form.formState.errors.password_confirmation.message}</p> : null}
            </div>

            <Button type="submit" className="w-full" disabled={registerMutation.isPending}>
              {registerMutation.isPending ? textes.app.chargement : textes.auth.creerCompte}
            </Button>

            <p className="text-center text-sm text-muted-foreground">
              {textes.auth.dejaUnCompte}{' '}
              <Link to="/connexion" className="text-primary underline-offset-4 hover:underline">{textes.navigation.connexion}</Link>
            </p>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}

