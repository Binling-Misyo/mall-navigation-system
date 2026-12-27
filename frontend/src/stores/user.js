import { defineStore } from 'pinia'
import http from '../api/http'

export const useUserStore = defineStore('user', {
  state: () => ({
    user: null,
    loaded: false
  }),
  getters: {
    isLoggedIn: (state) => !!state.user,
    role: (state) => state.user?.role || '',
    isMerchant: (state) => state.user?.role === 'merchant',
    isAdmin: (state) => state.user?.role === 'admin'
  },
  actions: {
    async fetchMe() {
      try {
        this.user = await http.get('/auth/me')
      } catch (e) {
        this.user = null
      } finally {
        this.loaded = true
      }
      return this.user
    },
    async login(payload) {
      const data = await http.post('/auth/login', payload)
      this.user = data
      this.loaded = true
      return data
    },
    async register(payload) {
      const data = await http.post('/auth/register', payload)
      this.user = data
      this.loaded = true
      return data
    },
    async logout() {
      try {
        await http.post('/auth/logout')
      } finally {
        this.clear()
      }
    },
    clear() {
      this.user = null
    }
  }
})
