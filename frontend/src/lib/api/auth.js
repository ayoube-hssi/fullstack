import { api } from '@/lib/api/client'

export const authApi = {
  async csrf() {
    await api.get('/sanctum/csrf-cookie', { headers: { Accept: 'application/json' } })
  },

  async login(payload) {
    await this.csrf()
    const { data } = await api.post('/api/v1/login', payload)
    return data
  },

  async logout() {
    await this.csrf()
    await api.post('/api/v1/logout')
  },

  async register(payload) {
    await this.csrf()
    const { data } = await api.post('/api/v1/register', payload)
    return data
  },

  async forgotPassword(payload) {
    await this.csrf()
    const { data } = await api.post('/api/v1/forgot-password', payload)
    return data
  },

  async resetPassword(payload) {
    await this.csrf()
    const { data } = await api.post('/api/v1/reset-password', payload)
    return data
  },

  async resendVerification() {
    await this.csrf()
    const { data } = await api.post('/api/v1/email/verification-notification')
    return data
  },

  async me() {
    const { data } = await api.get('/api/v1/me')
    return data
  },

  async updateProfile(payload) {
    await this.csrf()
    await api.put('/api/v1/user/profile-information', payload)
  },

  async updatePassword(payload) {
    await this.csrf()
    await api.put('/api/v1/user/password', payload)
  },
}
