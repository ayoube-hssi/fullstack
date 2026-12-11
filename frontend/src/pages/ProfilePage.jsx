import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { useLogout, useMe, useUpdatePassword, useUpdateProfile } from '@/lib/api/authHooks'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { profileSchema, updatePasswordSchema } from '@/lib/validators/authSchemas'
import { textes } from '@/lib/textes'

export default function ProfilePage() {
  const navigate = useNavigate()
  const { data, isLoading } = useMe()
  const logout = useLogout()
  const updateProfile = useUpdateProfile()
  const updatePassword = useUpdatePassword()
  const [profileStatus, setProfileStatus] = useState(null)
  const [profileError, setProfileError] = useState(null)
  const [passwordStatus, setPasswordStatus] = useState(null)
  const [passwordError, setPasswordError] = useState(null)

  const user = data?.data
  const attrs = user?.attributes

  const profileForm = useForm({
    resolver: zodResolver(profileSchema),
    defaultValues: { name: '', email: '' },
  })

  const passwordForm = useForm({
    resolver: zodResolver(updatePasswordSchema),
    defaultValues: { current_password: '', password: '', password_confirmation: '' },
  })

  useEffect(() => {
    if (attrs) {
      profileForm.reset({ name: attrs.name ?? '', email: attrs.email ?? '' })
    }
  }, [attrs, profileForm])

  const onProfileSubmit = profileForm.handleSubmit(async (values) => {
    setProfileStatus(null)
    setProfileError(null)
    try {
      await updateProfile.mutateAsync(values)
      setProfileStatus(textes.profil.profilMisAJour)
    } catch (error) {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => profileForm.setError(field, { type: 'server', message }))
      setProfileError(getErrorMessage(error, textes.erreurs.validation))
    }
  })

  const onPasswordSubmit = passwordForm.handleSubmit(async (values) => {
    setPasswordStatus(null)
    setPasswordError(null)
    try {
      await updatePassword.mutateAsync(values)
      passwordForm.reset({ current_password: '', password: '', password_confirmation: '' })
      setPasswordStatus(textes.profil.motDePasseMisAJour)
    } catch (error) {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => passwordForm.setError(field, { type: 'server', message }))
      setPasswordError(getErrorMessage(error, textes.erreurs.validation))
    }
  })

  async function onLogout() {
    await logout.mutateAsync()
    navigate('/connexion', { replace: true, state: { message: textes.auth.deconnexionReussie } })
  }

  if (isLoading) {
    return <div className="mx-auto max-w-2xl py-8 text-sm text-muted-foreground">{textes.app.chargement}</div>
  }

  return (
    <div className="mx-auto max-w-2xl space-y-6 py-4">
      <div className="flex items-start justify-between gap-4">
        <div>
          <h1 className="text-3xl font-bold tracking-tight">{textes.profil.titre}</h1>
          <p className="text-muted-foreground">{textes.profil.description}</p>
        </div>
        <Button variant="outline" onClick={onLogout} disabled={logout.isPending}>
          {textes.navigation.deconnexion}
        </Button>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{textes.profil.informationsTitre}</CardTitle>
          <CardDescription>{textes.profil.informationsDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onProfileSubmit} noValidate>
            {profileStatus ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{profileStatus}</p> : null}
            {profileError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{profileError}</p> : null}

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="name">{textes.auth.nom}</Label>
                <Input id="name" autoComplete="name" {...profileForm.register('name')} aria-invalid={!!profileForm.formState.errors.name} />
                {profileForm.formState.errors.name ? <p className="text-sm text-destructive">{profileForm.formState.errors.name.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="email">{textes.auth.email}</Label>
                <Input id="email" type="email" autoComplete="email" {...profileForm.register('email')} aria-invalid={!!profileForm.formState.errors.email} />
                {profileForm.formState.errors.email ? <p className="text-sm text-destructive">{profileForm.formState.errors.email.message}</p> : null}
              </div>
            </div>

            <div className="rounded-md border bg-muted/30 p-3 text-sm text-muted-foreground">
              <p><span className="font-medium text-foreground">{textes.profil.role} :</span> {(attrs?.roles ?? []).join(', ') || '—'}</p>
              <p><span className="font-medium text-foreground">{textes.profil.verificationStatut} :</span> {attrs?.email_verified_at ? textes.profil.emailVerifieLabel : textes.profil.emailNonVerifieLabel}</p>
            </div>

            <Button type="submit" disabled={updateProfile.isPending}>
              {updateProfile.isPending ? textes.app.chargement : textes.profil.enregistrer}
            </Button>
          </form>
        </CardContent>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>{textes.profil.securiteTitre}</CardTitle>
          <CardDescription>{textes.profil.securiteDescription}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-4" onSubmit={onPasswordSubmit} noValidate>
            {passwordStatus ? <p className="rounded-md border bg-emerald-50 p-3 text-sm text-emerald-800">{passwordStatus}</p> : null}
            {passwordError ? <p className="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive">{passwordError}</p> : null}

            <div className="space-y-2">
              <Label htmlFor="current_password">{textes.auth.motDePasseActuel}</Label>
              <Input id="current_password" type="password" autoComplete="current-password" {...passwordForm.register('current_password')} aria-invalid={!!passwordForm.formState.errors.current_password} />
              {passwordForm.formState.errors.current_password ? <p className="text-sm text-destructive">{passwordForm.formState.errors.current_password.message}</p> : null}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="new_password">{textes.auth.nouveauMotDePasse}</Label>
                <Input id="new_password" type="password" autoComplete="new-password" {...passwordForm.register('password')} aria-invalid={!!passwordForm.formState.errors.password} />
                {passwordForm.formState.errors.password ? <p className="text-sm text-destructive">{passwordForm.formState.errors.password.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="password_confirmation">{textes.auth.confirmerMotDePasse}</Label>
                <Input id="password_confirmation" type="password" autoComplete="new-password" {...passwordForm.register('password_confirmation')} aria-invalid={!!passwordForm.formState.errors.password_confirmation} />
                {passwordForm.formState.errors.password_confirmation ? <p className="text-sm text-destructive">{passwordForm.formState.errors.password_confirmation.message}</p> : null}
              </div>
            </div>

            <Button type="submit" disabled={updatePassword.isPending}>
              {updatePassword.isPending ? textes.app.chargement : textes.profil.enregistrer}
            </Button>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
