import { ApiError } from '@/lib/api/client'

const API_BASE = (import.meta.env.VITE_API_URL || 'http://localhost:8000').replace(/\/$/, '')

async function ensureCsrf() {
  await fetch(`${API_BASE}/sanctum/csrf-cookie`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })
}

function xsrfToken() {
  const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : null
}

async function parseError(response) {
  const data = await response.json().catch(() => null)
  const detail = data?.errors?.find((error) => typeof error?.detail === 'string' && error.detail.trim())?.detail
    || data?.message
    || 'Une erreur est survenue. Veuillez réessayer.'
  return new ApiError(detail, response.status, data?.errors)
}

export async function getJson(path) {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    headers: { Accept: 'application/vnd.api+json' },
  })

  if (!response.ok) throw await parseError(response)
  return response.status === 204 ? null : response.json()
}

export async function requestJson(method, path, body) {
  await ensureCsrf()

  const token = xsrfToken()
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData
  const controller = new AbortController()
  const timeout = window.setTimeout(() => controller.abort(), 15_000)

  let response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      credentials: 'include',
      signal: controller.signal,
      headers: {
        Accept: 'application/vnd.api+json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
        ...(token ? { 'X-XSRF-TOKEN': token } : {}),
      },
      body: body === undefined ? undefined : (isFormData ? body : JSON.stringify(body)),
    })
  } catch (error) {
    if (error?.name === 'AbortError') {
      throw new ApiError('Le serveur met trop de temps à répondre. Veuillez réessayer.', 0, [])
    }
    throw new ApiError('Impossible de contacter le serveur. Vérifiez votre connexion.', 0, [])
  } finally {
    window.clearTimeout(timeout)
  }

  if (!response.ok) throw await parseError(response)
  return response.status === 204 ? null : response.json()
}

export async function requestBlob(path, fallbackFilename = 'export.csv') {
  const response = await fetch(`${API_BASE}${path}`, {
    credentials: 'include',
    headers: { Accept: 'text/csv, application/octet-stream' },
  })

  if (!response.ok) throw await parseError(response)

  const disposition = response.headers.get('Content-Disposition') ?? ''
  const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i)
  const filename = match ? decodeURIComponent(match[1].replace(/"/g, '')) : fallbackFilename

  return { blob: await response.blob(), filename }
}
