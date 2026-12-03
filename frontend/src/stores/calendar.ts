import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/services/api'
import { useAuthStore } from './auth'
import { useEcho } from '@/services/echo'
import { useToast } from '@/stores/toast'

export interface CalendarEvent {
  id: string
  titre: string
  date_debut: string
  date_fin: string
  type: 'conge' | 'tache' | 'formation' | 'reunion'
  statut?: string
  priorite?: string
  score?: number
}

export const useCalendarStore = defineStore('calendar', () => {
  const events = ref<CalendarEvent[]>([])
  const loading = ref(false)
  const currentMonth = ref(new Date().getMonth())
  const currentYear = ref(new Date().getFullYear())
  let listening = false

  async function fetchEvents() {
    loading.value = true
    try {
      const res = await api.get('/calendar/events', {
        params: { month: currentMonth.value + 1, year: currentYear.value },
      })
      const data = res.data.data ?? res.data ?? {}
      const all: CalendarEvent[] = []
      if (Array.isArray(data.conges)) all.push(...data.conges)
      if (Array.isArray(data.evaluations)) all.push(...data.evaluations)
      if (Array.isArray(data.formations)) all.push(...data.formations)
      if (Array.isArray(data.taches)) all.push(...data.taches)
      if (Array.isArray(data.objectifs)) all.push(...data.objectifs)
      if (Array.isArray(data.cycles)) all.push(...data.cycles)
      if (Array.isArray(data.meetings)) all.push(...data.meetings)
      events.value = all
    } catch {
      useToast().error('Impossible de charger le calendrier')
      events.value = []
    } finally {
      loading.value = false
    }
  }

  function listenRealtime() {
    if (listening) return
    listening = true
    const echo = useEcho()
    if (!echo) return
    const userId = useAuthStore().user?.id
    if (!userId) return
    echo.private(`App.Models.User.${userId}`)
      .notification(() => {
        fetchEvents()
      })
  }

  return {
    events,
    loading,
    currentMonth,
    currentYear,
    fetchEvents,
    listenRealtime,
  }
})
