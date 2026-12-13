import { api } from '@/lib/api/client'
import { getJson, requestJson } from '@/lib/api/http'

function cleanParams(params) {
  const out = {}
  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === '') continue
    out[key] = value
  }
  return out
}

export const eventsApi = {
  async list(filters = {}) {
    const params = cleanParams({
      q: filters.q,
      'filter[category]': filters.category,
      'filter[status]': filters.status,
      'filter[starts_after]': filters.from,
      'filter[starts_before]': filters.to,
      'filter[available]': filters.available ? '1' : undefined,
      sort: filters.sort ?? 'starts_at',
      'page[number]': filters.page ?? 1,
      'page[size]': filters.perPage ?? 9,
      include: filters.include ?? 'category',
    })

    const { data } = await api.get('/api/v1/events', { params })
    return data
  },

  async getBySlug(slug) {
    const { data } = await api.get(`/api/v1/events/${encodeURIComponent(slug)}`, {
      params: { include: 'organizer,category' },
    })
    return data
  },

  async mine(filters = {}) {
    const params = cleanParams({
      q: filters.q,
      status: filters.status,
      'page[number]': filters.page ?? 1,
      page: filters.page ?? 1,
      per_page: filters.perPage ?? 15,
    })
    const { data } = await api.get('/api/v1/me/events', { params })
    return data
  },

  async getMine(eventId) {
    const { data } = await api.get(`/api/v1/me/events/${eventId}`)
    return data
  },

  async create(payload) {
    return requestJson('POST', '/api/v1/events', payload)
  },

  async update(eventId, payload) {
    return requestJson('PATCH', `/api/v1/events/${eventId}`, payload)
  },

  async publish(eventId) {
    return requestJson('POST', `/api/v1/events/${eventId}/publish`, {})
  },

  async cancel(eventId) {
    return requestJson('POST', `/api/v1/events/${eventId}/cancel`, {})
  },
}

export const categoriesApi = {
  async list() {
    const { data } = await api.get('/api/v1/categories')
    return data
  },
}

export const statsApi = {
  async get() {
    return getJson('/api/v1/me/stats')
  },
}
