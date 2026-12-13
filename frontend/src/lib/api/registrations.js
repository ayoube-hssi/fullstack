import { getJson, requestBlob, requestJson } from '@/lib/api/http'

function paginationQuery(params = {}) {
  const query = new URLSearchParams()
  query.set('page', String(params.page ?? 1))
  query.set('page[number]', String(params.page ?? 1))
  query.set('per_page', String(params.perPage ?? 15))
  return query.toString()
}

export const registrationsApi = {
  async mine(params = {}) {
    return getJson(`/api/v1/me/registrations?${paginationQuery(params)}`)
  },

  async forEvent(eventId, params = {}) {
    const query = new URLSearchParams()
    query.set('page', String(params.page ?? 1))
    query.set('page[number]', String(params.page ?? 1))
    query.set('per_page', String(params.perPage ?? 15))
    if (params.status) query.set('status', params.status)
    if (params.q) query.set('q', params.q)

    return getJson(`/api/v1/events/${eventId}/registrations?${query.toString()}`)
  },

  async register(eventId) {
    return requestJson('POST', `/api/v1/events/${eventId}/registrations`, {})
  },

  async cancel(registrationId, reason) {
    return requestJson('DELETE', `/api/v1/registrations/${registrationId}`, reason ? { reason } : undefined)
  },

  async exportCsv(eventId, fallbackFilename) {
    return requestBlob(`/api/v1/events/${eventId}/registrations/export`, fallbackFilename)
  },
}
