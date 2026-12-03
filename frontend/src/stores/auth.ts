import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api, { fetchCsrfCookie } from '@/services/api'
import { useToast } from '@/stores/toast'

function hasSessionCookie(): boolean {
  return document.cookie.includes('XSRF-TOKEN=')
}

interface AuthRole {
  name: string
  permissions?: { name: string }[]
}

interface AuthUser {
  id?: number
  name?: string
  nom?: string
  email?: string
  avatar?: string | null
  avatar_url?: string | null
  employe_id?: number | null
  role?: string
  roles?: AuthRole[]
  [key: string]: unknown
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthUser | null>(null)
  const initialized = ref(false)

  const isAuthenticated = computed(() => !!user.value)
  const userRoles = computed(() => user.value?.roles?.map(r => r.name) || [])
  const userPermissions = computed(() => {
    const perms = user.value?.roles?.flatMap(r => r.permissions?.map(p => p.name) || []) || []
    return [...new Set(perms)]
  })

  async function fetchUser() {
    if (initialized.value) return
    if (!hasSessionCookie()) {
      user.value = null
      initialized.value = true
      return
    }
    try {
      const res = await api.get('/user')
      user.value = res.data.data || res.data
    } catch {
      user.value = null
    } finally {
      initialized.value = true
    }
  }

  async function login(email: string, password: string) {
    await fetchCsrfCookie()
    const response = await api.post('/login', { email, password })
    user.value = response.data.user
    initialized.value = true
    return response.data
  }

  async function register(name: string, email: string, password: string, passwordConfirmation: string) {
    await fetchCsrfCookie()
    const response = await api.post('/register', {
      name,
      email,
      password,
      password_confirmation: passwordConfirmation,
    })
    user.value = response.data.user
    initialized.value = true
    return response.data
  }

  function logout() {
    user.value = null
    initialized.value = true
    api.post('/logout').catch(() => {
      useToast().error('Erreur lors de la déconnexion')
    })
  }

  function hasRole(role: string) {
    return userRoles.value.includes(role)
  }

  function hasAnyRole(roles: string[]) {
    return roles.some(r => userRoles.value.includes(r))
  }

  function hasPermission(permission: string) {
    return userPermissions.value.includes(permission)
  }

  return { user, initialized, isAuthenticated, userRoles, userPermissions, fetchUser, login, register, logout, hasRole, hasAnyRole, hasPermission }
})
