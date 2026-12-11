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
  if (data && typeof data === 'object' && typeof data.message === 'string' && data.message.trim()) {
    return data.message
  }
  return messageForStatus(status)
}

let handlingUnauthorized = false
let onUnauthorized = null

export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

function setSessionExpiredMessage() {
  if (typeof window === 'undefined') return
  try {
    window.sessionStorage.setItem('auth:message', textes.erreurs.sessionExpiree)
  } catch {
    // ignore storage errors
  }
}

function redirectToLogin() {
  if (typeof window === 'undefined') return
  // Hard redirect: clears in-memory TanStack state and prevents SPA guard/message races.
  window.location.assign('/connexion')
}

async function attemptSessionRefresh() {
  // Sanctum SPA cookie session: "refresh" = re-probe /me once.
  // If /me succeeds, session is still valid (transient 401) -> do not force logout.
  try {
    await api.get('/api/v1/me', {
      headers: { Accept: 'application/vnd.api+json' },
      _skipAuth401Handling: true,
    })
    return true
  } catch {
    return false
  }
}

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    if (!error.response) {
      return Promise.reject(new ApiError(textes.erreurs.reseau))
    }
    const { status, data, config } = error.response

    if (status === 401) {
      const url = config?.url ?? ''
      const isAuthProbe = url.includes('/api/v1/me')
      const isLoginAttempt = url.includes('/api/v1/login') || url.includes('/api/v1/two-factor-challenge')
      const onAuthPage = typeof window !== 'undefined' && ['/connexion', '/inscription', '/mot-de-passe-oublie', '/reinitialiser-mot-de-passe'].some((p) => window.location.pathname.startsWith(p))

      // /me probe 401 outside auth pages: clear stale auth cache, let guards decide redirect.
      if (isAuthProbe && !onAuthPage && !config?._skipAuth401Handling) {
        try { onUnauthorized?.() } catch { /* ignore */ }
      }

      // Protected action 401: attempt session refresh once, then redirect to /connexion with FR message.
      if (!isAuthProbe && !isLoginAttempt && !onAuthPage && !handlingUnauthorized && !config?._skipAuth401Handling && typeof window !== 'undefined') {
        handlingUnauthorized = true
        const refreshed = await attemptSessionRefresh()
        if (refreshed) {
          handlingUnauthorized = false
          return Promise.reject(new ApiError(extractMessage(data, status), status, data?.errors))
        }
        handlingUnauthorized = false
        // Set message before hard redirect. Do NOT call onUnauthorized() here:
        // it triggers SPA guard navigation with a different message and races the redirect.
        setSessionExpiredMessage()
        redirectToLogin()
        return Promise.reject(new ApiError(textes.erreurs.sessionExpiree, status, data?.errors))
      }
    }

    return Promise.reject(new ApiError(extractMessage(data, status), status, data?.errors))
  },
)
