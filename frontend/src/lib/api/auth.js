import { api } from '@/lib/api/client'

export const authApi = {
  async csrf() {
    await api.get('/sanctum/csrf-cookie', { headers: { Accept: 'application/json' } })
  },
  async login(payload) {
    await api.post('/login', payload)
  },
  async register(payload) {
    await api.post('/register', payload)
  },
  async logout() {
    await api.post('/logout')
  },
  async me() {
    const { data } = await api.get('/api/v1/me')
    return data
  },
}
