import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<any>(JSON.parse(localStorage.getItem('user') || 'null'))
  const token = ref<string | null>(localStorage.getItem('token'))

  const isAuthenticated = computed(() => !!token.value)
  const userRoles = computed(() => user.value?.roles?.map((r: any) => r.name) || [])

  async function login(email: string, password: string) {
    const response = await api.post('/login', { email, password })
    user.value = response.data.user
    token.value = response.data.token
    localStorage.setItem('user', JSON.stringify(response.data.user))
    localStorage.setItem('token', response.data.token)
    return response.data
  }

  async function register(name: string, email: string, password: string, passwordConfirmation: string) {
    const response = await api.post('/register', {
      name,
      email,
      password,
      password_confirmation: passwordConfirmation,
    })
    user.value = response.data.user
    token.value = response.data.token
    localStorage.setItem('user', JSON.stringify(response.data.user))
    localStorage.setItem('token', response.data.token)
    return response.data
  }

  async function logout() {
    await api.post('/logout')
    user.value = null
    token.value = null
    localStorage.removeItem('user')
    localStorage.removeItem('token')
  }

  function hasRole(role: string) {
    return userRoles.value.includes(role)
  }

  return { user, token, isAuthenticated, userRoles, login, register, logout, hasRole }
})
