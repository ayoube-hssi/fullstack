import { api } from '@/lib/api/client'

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
}

export const categoriesApi = {
  async list() {
    const { data } = await api.get('/api/v1/categories')
    return data
  },
}
