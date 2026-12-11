import { z } from 'zod'
import { textes } from '@/lib/textes'

const email = z.string().trim().min(1, textes.validation.requis).email(textes.validation.emailInvalide)
const password = z.string().min(1, textes.validation.requis)
const passwordWithPolicy = z
  .string()
  .min(12, textes.validation.motDePasseMin)
  .regex(/[a-z]/, textes.validation.motDePasseMin)
  .regex(/[A-Z]/, textes.validation.motDePasseMin)
  .regex(/[0-9]/, textes.validation.motDePasseMin)
  .regex(/[^A-Za-z0-9]/, textes.validation.motDePasseMin)

export const loginSchema = z.object({
  email,
  password,
})

export const registerSchema = z
  .object({
    name: z.string().trim().min(2, textes.validation.nomMin),
    email,
    password: passwordWithPolicy,
    password_confirmation: z.string().min(1, textes.validation.requis),
  })
  .refine((value) => value.password === value.password_confirmation, {
    message: textes.validation.motsDePasseDifferents,
    path: ['password_confirmation'],
  })

export const forgotPasswordSchema = z.object({
  email,
})

export const resetPasswordSchema = z
  .object({
    token: z.string().min(1, textes.validation.requis),
    email,
    password: passwordWithPolicy,
    password_confirmation: z.string().min(1, textes.validation.requis),
  })
  .refine((value) => value.password === value.password_confirmation, {
    message: textes.validation.motsDePasseDifferents,
    path: ['password_confirmation'],
  })

export const profileSchema = z.object({
  name: z.string().trim().min(2, textes.validation.nomMin),
  email,
})

export const updatePasswordSchema = z
  .object({
    current_password: z.string().min(1, textes.validation.requis),
    password: passwordWithPolicy,
    password_confirmation: z.string().min(1, textes.validation.requis),
  })
  .refine((value) => value.password === value.password_confirmation, {
    message: textes.validation.motsDePasseDifferents,
    path: ['password_confirmation'],
  })

