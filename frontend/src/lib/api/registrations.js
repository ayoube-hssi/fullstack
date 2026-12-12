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

async function requestJson(method, path, body) {
  await ensureCsrf()
  const token = xsrfToken()
  const controller = new AbortController()
  const timeout = setTimeout(() => controller.abort(), 15000)
  let response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      credentials: 'include',
      signal: controller.signal,
      headers: {
        Accept: 'application/vnd.api+json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(token ? { 'X-XSRF-TOKEN': token } : {}),
      },
      body: body === undefined ? undefined : JSON.stringify(body),
    })
  } finally {
    clearTimeout(timeout)
  }

  const data = await response.json().catch(() => null)
  if (!response.ok) {
    const err = new Error(data?.errors?.[0]?.detail || data?.message || 'Erreur')
    err.status = response.status
    err.data = data
    throw err
  }
  return data
}

export const registrationsApi = {
  async mine(params = {}) {
    const query = new URLSearchParams()
    query.set('page[number]', String(params.page ?? 1))
    query.set('per_page', String(params.perPage ?? 15))
    const response = await fetch(`${API_BASE}/api/v1/me/registrations?${query.toString()}`, {
      credentials: 'include',
      headers: { Accept: 'application/vnd.api+json' },
    })
    const data = await response.json().catch(() => null)
    if (!response.ok) {
      const err = new Error(data?.errors?.[0]?.detail || data?.message || 'Erreur')
      err.status = response.status
      err.data = data
      throw err
    }
    return data
  },

  async register(eventId) {
    return requestJson('POST', `/api/v1/events/${eventId}/registrations`, {})
  },

  async cancel(registrationId, reason) {
    return requestJson('DELETE', `/api/v1/registrations/${registrationId}`, reason ? { reason } : undefined)
  },
}
