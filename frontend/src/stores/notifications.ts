import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/services/api'
import { useToast } from '@/stores/toast'

export interface NotificationItem {
  id: string
  type: string
  data: {
    type: string
    title: string
    message: string
    url: string
    [key: string]: unknown
  }
  read_at: string | null
  created_at: string
  updated_at: string
}

export const useNotificationsStore = defineStore('notifications', () => {
  const list = ref<NotificationItem[]>([])
  const unreadCount = ref(0)
  const loading = ref(false)
  const initialized = ref(false)

  const unread = computed(() => list.value.filter(n => !n.read_at))

  async function fetchNotifications(page = 1) {
    loading.value = true
    try {
      const res = await api.get('/notifications', { params: { page, per_page: 50 } })
      const pg = res.data
      if (page === 1) {
        list.value = pg.data || []
      } else {
        const existing = new Map(list.value.map(n => [n.id, n]))
        for (const n of pg.data || []) {
          if (!existing.has(n.id)) {
            list.value.push(n)
            existing.set(n.id, n)
          }
        }
      }
    } catch { useToast().error('Impossible de charger les notifications') } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function fetchUnreadCount() {
    try {
      const res = await api.get('/notifications/unread-count')
      unreadCount.value = res.data.count ?? 0
    } catch { useToast().error('Impossible de charger le compteur') }
  }

  async function markAsRead(id: string) {
    try {
      await api.put(`/notifications/${id}/read`)
      const n = list.value.find(n => n.id === id)
      if (n) {
        n.read_at = new Date().toISOString()
        if (unreadCount.value > 0) unreadCount.value--
      }
    } catch { useToast().error('Erreur en marquant la notification comme lue') }
  }

  async function markAllAsRead() {
    try {
      await api.put('/notifications/read-all')
      list.value.forEach(n => { n.read_at = new Date().toISOString() })
      unreadCount.value = 0
    } catch { useToast().error('Erreur en marquant toutes les notifications comme lues') }
  }

  function addFromBroadcast(data: {
    id: string
    type?: string
    data?: {
      type?: string
      title?: string
      message?: string
      url?: string
      [key: string]: unknown
    }
    read_at?: string | null
    created_at?: string
    updated_at?: string
  }) {
    const existing = list.value.some(n => n.id === data.id)
    if (existing) return
    const notification: NotificationItem = {
      id: data.id,
      type: data.type || 'database',
      data: {
        type: data.data?.type || '',
        title: data.data?.title || '',
        message: data.data?.message || '',
        url: data.data?.url || '',
        ...data.data,
      },
      read_at: data.read_at ?? null,
      created_at: data.created_at || new Date().toISOString(),
      updated_at: data.updated_at || new Date().toISOString(),
    }
    list.value.unshift(notification)
    unreadCount.value++
  }

  return {
    list, unreadCount, loading, initialized, unread,
    fetchNotifications, fetchUnreadCount, markAsRead, markAllAsRead, addFromBroadcast,
  }
})
