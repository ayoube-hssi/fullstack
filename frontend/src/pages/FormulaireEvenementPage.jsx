import { zodResolver } from '@hookform/resolvers/zod'
import { useEffect, useMemo } from 'react'
import { useForm } from 'react-hook-form'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowLeft } from 'lucide-react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { z } from 'zod'
import { ErrorState } from '@/components/EventCard'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Select } from '@/components/ui/select'
import { Textarea } from '@/components/ui/textarea'
import { useToast } from '@/components/ui/toast'
import { getErrorMessage, getFieldErrors } from '@/lib/api/errors'
import { categoriesApi, eventsApi } from '@/lib/api/events'
import { slugify, toDateTimeLocal, toIsoString } from '@/lib/format'
import { textes } from '@/lib/textes'

const messages = textes.formulaireEvenement.validations

const schema = z.object({
  title: z.string().trim().min(1, messages.titreRequis).max(180, messages.titreMax),
  description: z.string().trim().min(1, messages.descriptionRequise),
  starts_at: z.string().min(1, messages.dateDebutRequise),
  ends_at: z.string().min(1, messages.dateFinRequise),
  registration_deadline: z.string().min(1, messages.dateLimiteRequise),
  location: z.string().trim().min(1, messages.lieuRequis).max(255, messages.lieuMax),
  capacity: z.coerce.number().int().min(1, messages.capaciteMin),
  category_id: z.string().optional(),
}).superRefine((values, context) => {
  const start = Date.parse(values.starts_at)
  const end = Date.parse(values.ends_at)
  const deadline = Date.parse(values.registration_deadline)

  if (!Number.isNaN(start) && !Number.isNaN(end) && end <= start) {
    context.addIssue({ code: 'custom', path: ['ends_at'], message: messages.dateFinApres })
  }

  if (!Number.isNaN(start) && !Number.isNaN(deadline) && deadline >= start) {
    context.addIssue({ code: 'custom', path: ['registration_deadline'], message: messages.dateLimiteAvant })
  }
})

const defaults = {
  title: '',
  description: '',
  starts_at: '',
  ends_at: '',
  registration_deadline: '',
  location: '',
  capacity: '10',
  category_id: '',
}

export default function FormulaireEvenementPage() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const toast = useToast()

  const form = useForm({ resolver: zodResolver(schema), defaultValues: defaults })
  const { register, handleSubmit, reset, watch, setError, formState } = form
  const title = watch('title')

  const eventQuery = useQuery({
    queryKey: ['events', 'mine', 'detail', id],
    queryFn: () => eventsApi.getMine(id),
    enabled: isEdit,
  })

  const categoriesQuery = useQuery({
    queryKey: ['categories'],
    queryFn: categoriesApi.list,
    staleTime: 5 * 60_000,
  })

  useEffect(() => {
    const attributes = eventQuery.data?.data?.attributes
    if (!attributes) return

    reset({
      title: attributes.title ?? '',
      description: attributes.description ?? '',
      starts_at: toDateTimeLocal(attributes.starts_at),
      ends_at: toDateTimeLocal(attributes.ends_at),
      registration_deadline: toDateTimeLocal(attributes.registration_deadline),
      location: attributes.location ?? '',
      capacity: String(attributes.capacity ?? ''),
      category_id: attributes.category_id ? String(attributes.category_id) : '',
    })
  }, [eventQuery.data, reset])

  const mutation = useMutation({
    mutationFn: (payload) => (isEdit ? eventsApi.update(id, payload) : eventsApi.create(payload)),
    onSuccess: async () => {
      toast.success(isEdit ? textes.formulaireEvenement.modificationReussie : textes.formulaireEvenement.creationReussie)
      await queryClient.invalidateQueries({ queryKey: ['events', 'mine'] })
      await queryClient.invalidateQueries({ queryKey: ['events', 'list'] })
      await queryClient.invalidateQueries({ queryKey: ['me', 'stats'] })
      navigate('/mes-evenements')
    },
    onError: (error) => {
      const fieldErrors = getFieldErrors(error)
      Object.entries(fieldErrors).forEach(([field, message]) => {
        if (field in defaults) setError(field, { type: 'server', message })
      })
      toast.error(getErrorMessage(error, textes.formulaireEvenement.erreurEnregistrement))
    },
  })

  const categories = categoriesQuery.data?.data ?? []
  const slugPreview = useMemo(() => {
    if (isEdit) return eventQuery.data?.data?.attributes?.slug ?? slugify(title)
    return slugify(title)
  }, [isEdit, eventQuery.data, title])

  const onSubmit = handleSubmit((values) => {
    mutation.mutate({
      title: values.title.trim(),
      description: values.description.trim(),
      starts_at: toIsoString(values.starts_at),
      ends_at: toIsoString(values.ends_at),
      registration_deadline: toIsoString(values.registration_deadline),
      location: values.location.trim(),
      capacity: Number(values.capacity),
      category_id: values.category_id ? Number(values.category_id) : null,
    })
  })

  if (isEdit && eventQuery.isLoading) {
    return <div className="h-40 animate-pulse rounded-xl bg-muted" aria-label={textes.app.chargement} />
  }

  if (isEdit && eventQuery.isError) {
    return <ErrorState message={textes.formulaireEvenement.erreurChargement} onRetry={() => eventQuery.refetch()} />
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Button asChild variant="ghost" className="-ml-3 w-fit">
        <Link to="/mes-evenements"><ArrowLeft className="size-4" />{textes.formulaireEvenement.retour}</Link>
      </Button>

      <div>
        <h1 className="text-3xl font-bold tracking-tight">
          {isEdit ? textes.formulaireEvenement.modificationTitre : textes.formulaireEvenement.creationTitre}
        </h1>
        <p className="text-muted-foreground">
          {isEdit ? textes.formulaireEvenement.descriptionModification : textes.formulaireEvenement.description}
        </p>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>{textes.formulaireEvenement.informations}</CardTitle>
          <CardDescription>{textes.formulaireEvenement.description}</CardDescription>
        </CardHeader>
        <CardContent>
          <form className="space-y-5" onSubmit={onSubmit} noValidate>
            <div className="space-y-2">
              <Label htmlFor="title">{textes.formulaireEvenement.titreLabel}</Label>
              <Input id="title" {...register('title')} aria-invalid={Boolean(formState.errors.title)} />
              {formState.errors.title ? <p className="text-sm text-destructive">{formState.errors.title.message}</p> : null}
            </div>

            <div className="space-y-2">
              <Label htmlFor="description">{textes.formulaireEvenement.descriptionLabel}</Label>
              <Textarea id="description" rows={5} {...register('description')} aria-invalid={Boolean(formState.errors.description)} />
              {formState.errors.description ? <p className="text-sm text-destructive">{formState.errors.description.message}</p> : null}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="starts_at">{textes.formulaireEvenement.dateDebutLabel}</Label>
                <Input id="starts_at" type="datetime-local" {...register('starts_at')} aria-invalid={Boolean(formState.errors.starts_at)} />
                {formState.errors.starts_at ? <p className="text-sm text-destructive">{formState.errors.starts_at.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="ends_at">{textes.formulaireEvenement.dateFinLabel}</Label>
                <Input id="ends_at" type="datetime-local" {...register('ends_at')} aria-invalid={Boolean(formState.errors.ends_at)} />
                {formState.errors.ends_at ? <p className="text-sm text-destructive">{formState.errors.ends_at.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="registration_deadline">{textes.formulaireEvenement.dateLimiteLabel}</Label>
                <Input id="registration_deadline" type="datetime-local" {...register('registration_deadline')} aria-invalid={Boolean(formState.errors.registration_deadline)} />
                {formState.errors.registration_deadline ? <p className="text-sm text-destructive">{formState.errors.registration_deadline.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="location">{textes.formulaireEvenement.lieuLabel}</Label>
                <Input id="location" {...register('location')} aria-invalid={Boolean(formState.errors.location)} />
                {formState.errors.location ? <p className="text-sm text-destructive">{formState.errors.location.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="capacity">{textes.formulaireEvenement.capaciteLabel}</Label>
                <Input id="capacity" type="number" min="1" {...register('capacity')} aria-invalid={Boolean(formState.errors.capacity)} />
                {formState.errors.capacity ? <p className="text-sm text-destructive">{formState.errors.capacity.message}</p> : null}
              </div>
              <div className="space-y-2">
                <Label htmlFor="category_id">{textes.formulaireEvenement.categorieLabel}</Label>
                <Select id="category_id" {...register('category_id')}>
                  <option value="">{textes.formulaireEvenement.categorieAucune}</option>
                  {categories.map((category) => (
                    <option key={category.id} value={category.id}>{category.attributes.nom}</option>
                  ))}
                </Select>
              </div>
            </div>

            <div className="rounded-md border bg-muted/30 p-3 text-sm">
              <p className="font-medium">{textes.formulaireEvenement.slugPreview}</p>
              <p className="mt-1 break-all text-muted-foreground">
                /evenements/{slugPreview || textes.formulaireEvenement.slugPreviewVide}
              </p>
            </div>

            <div className="flex flex-col gap-2 sm:flex-row sm:justify-end">
              <Button asChild variant="outline" type="button">
                <Link to="/mes-evenements">{textes.actions.retour}</Link>
              </Button>
              <Button type="submit" disabled={mutation.isPending}>
                {mutation.isPending
                  ? textes.app.chargement
                  : isEdit
                    ? textes.formulaireEvenement.modificationAction
                    : textes.formulaireEvenement.creationAction}
              </Button>
            </div>
          </form>
        </CardContent>
      </Card>
    </div>
  )
}
