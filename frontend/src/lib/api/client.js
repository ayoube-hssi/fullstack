import axios from 'axios'
import { textes } from '@/lib/textes'

const baseURL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000'

export const api = axios.create({
  baseURL,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/vnd.api+json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let csrfPromise = null

function ensureCsrfCookie() {
  if (!csrfPromise) {
    csrfPromise = api
      .get('/sanctum/csrf-cookie', { headers: { Accept: 'application/json' } })
      .then(() => undefined)
      .finally(() => {
        csrfPromise = null
      })
  }
  return csrfPromise
}

function needsCsrf(config) {
  const method = (config.method ?? 'get').toLowerCase()
  if (['get', 'head', 'options'].includes(method)) return false
  const url = config.url ?? ''
  return !url.includes('/sanctum/csrf-cookie')
}

api.interceptors.request.use(async (config) => {
  if (needsCsrf(config)) {
    await ensureCsrfCookie()
  }
  return config
})

export class ApiError extends Error {
  constructor(message, status, errors) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors
  }
}

function messageForStatus(status) {
  switch (status) {
    case 401:
      return textes.erreurs.sessionExpiree
    case 403:
      return textes.erreurs.accesRefuse
    case 404:
      return textes.erreurs.introuvable
    case 422:
      return textes.erreurs.validation
    default:
      return textes.erreurs.generique
  }
}

function extractMessage(data, status) {
  if (data && typeof data === 'object' && Array.isArray(data.errors) && data.errors.length > 0) {
    const first = data.errors.find((e) => typeof e.detail === 'string' && e.detail.trim().length > 0)
    if (first?.detail) return first.detail
    const title = data.errors.find((e) => typeof e.title === 'string' && e.title.trim().length > 0)
    if (title?.title) return title.title
  }
  return messageForStatus(status)
}

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (!error.response) {
      return Promise.reject(new ApiError(textes.erreurs.reseau))
    }
    const { status, data } = error.response
    return Promise.reject(new ApiError(extractMessage(data, status), status, data?.errors))
  },
)
