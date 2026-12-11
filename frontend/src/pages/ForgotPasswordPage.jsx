import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useForgotPassword } from '@/lib/api/authHooks'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { forgotPasswordSchema } from '@/lib/validators/authSchemas'
import { textes } from '@/lib/textes'

export default function ForgotPasswordPage() {
  const mutation = useForgotPassword()
  const [status, setStatus] = useState(null)
  const [formError, setFormError] = useState(null)
  const form = useForm({ resolver: zodResolver(forgotPasswordSchema), defaultValues: { email: '' } })

  const onSubmit = form.handleSubmit(async (values) => {
    setStatus(null)
    setFormError(null)
    try {
      await mutation.mutateAsync(values)
      setStatus(textes.auth.lienEnvoye)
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
          <CardTitle>{textes.auth.motDePasseOublieTitre}</CardTitle>
          <CardDescription>{textes.auth.motDePasseOublieDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onSubmit} noValidate>
            {status ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{status}</p> : null}
            {formError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{formError}</p> : null}
            <div className="space-y-2">
              <Label htmlFor="email">{textes.auth.email}</Label>
              <Input id="email" type="email" autoComplete="email" {...form.register('email')} aria-invalid={!!form.formState.errors.email} />
              {form.formState.errors.email ? <p className="text-sm text-destructive">{form.formState.errors.email.message}</p> : null}
            </div>
            <Button type="submit" className="w-full" disabled={mutation.isPending}>
              {mutation.isPending ? textes.app.chargement : textes.auth.envoyerLien}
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
