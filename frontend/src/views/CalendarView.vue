<script setup lang="ts">
import { ref, computed, onMounted, type Component } from 'vue'
import { useRouter } from 'vue-router'
import { useCalendarStore } from '@/stores/calendar'
import {
  ChevronLeft, ChevronRight,
  CalendarDays, Grid3x3, List,
  Plane, ClipboardList, GraduationCap, Video,
  X, ExternalLink, Plus,
} from '@lucide/vue'

const store = useCalendarStore()
const router = useRouter()

const today = new Date()
const view = ref<'month' | 'week' | 'day'>('month')
const weekOffset = ref(0)
const dayOffset = ref(0)

const activeFilters = ref<Record<string, boolean>>({
  conge: true,
  tache: true,
  formation: true,
  reunion: true,
})

const selectedEvent = ref<CalendarEvent | null>(null)

interface CalendarEvent {
  id: string
  titre: string
  date_debut: string
  date_fin: string
  type: 'conge' | 'tache' | 'formation' | 'reunion'
  statut?: string
  priorite?: string
  score?: number
}

interface CalendarDayInfo {
  date: string
  day: number
  dayName: string
  isToday: boolean
  isPast: boolean
}

const currentWeekStart = computed(() => {
  const d = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  d.setDate(d.getDate() + weekOffset.value * 7)
  const dow = d.getDay()
  const diff = d.getDate() - dow + (dow === 0 ? -6 : 1)
  d.setDate(diff)
  d.setHours(0, 0, 0, 0)
  return d
})

const weekColumns = computed<CalendarDayInfo[]>(() => {
  const start = new Date(currentWeekStart.value)
  const todayStr = today.toISOString().slice(0, 10)
  const names = ['DIM', 'LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM']
  return Array.from({ length: 7 }, (_, i) => {
    const d = new Date(start)
    d.setDate(d.getDate() + i)
    const dateStr = d.toISOString().slice(0, 10)
    return {
      date: dateStr,
      day: d.getDate(),
      dayName: names[d.getDay()] || '',
      isToday: dateStr === todayStr,
      isPast: dateStr < todayStr,
    }
  })
})

const currentDayStr = computed(() => {
  const d = new Date(today.getFullYear(), today.getMonth(), today.getDate())
  d.setDate(d.getDate() + dayOffset.value)
  return d.toISOString().slice(0, 10)
})

const currentDayFormatted = computed(() => {
  const d = new Date(currentDayStr.value + 'T00:00:00')
  return d.toLocaleDateString('fr-FR', {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
  })
})

const monthNames = [
  'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
  'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
]

const dayLabels = ['LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM', 'DIM']

const monthLabel = computed(() => `${monthNames[store.currentMonth]} ${store.currentYear}`)

const weekLabel = computed(() => {
  const start = currentWeekStart.value
  const end = new Date(start)
  end.setDate(end.getDate() + 6)
  const fmt = (d: Date) => d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })
  return `${fmt(start)} - ${fmt(end)}`
})

const viewLabel = computed(() => {
  if (view.value === 'month') return monthLabel.value
  if (view.value === 'week') return weekLabel.value
  return currentDayFormatted.value
})

const categoryInfo: Record<string, { label: string; icon: Component; color: string; bg: string }> = {
  conge: { label: 'Congés', icon: Plane, color: 'var(--info)', bg: 'var(--info-light)' },
  tache: { label: 'Tâches', icon: ClipboardList, color: 'var(--warning)', bg: 'var(--warning-light)' },
  formation: { label: 'Formations', icon: GraduationCap, color: 'var(--success)', bg: 'var(--success-light)' },
  reunion: { label: 'Réunions', icon: Video, color: 'var(--primary)', bg: 'var(--primary-surface)' },
}

type WeekRow = { num: number; days: CalendarDay[]; row: number }

interface CalendarDay {
  date: string
  day: number
  isCurrentMonth: boolean
  isToday: boolean
  weekNumber: number
}

function getWeekNumber(d: Date): number {
  const temp = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()))
  temp.setUTCDate(temp.getUTCDate() + 3 - ((temp.getUTCDay() + 6) % 7))
  const week = Math.ceil(((temp.getTime() - new Date(Date.UTC(temp.getUTCFullYear(), 0, 1)).getTime()) / 86400000 + 1) / 7)
  return week
}

const calendarDays = computed<CalendarDay[]>(() => {
  const year = store.currentYear
  const month = store.currentMonth
  const firstDay = new Date(year, month, 1)
  const lastDay = new Date(year, month + 1, 0)
  const daysInMonth = lastDay.getDate()

  let startOffset = firstDay.getDay() - 1
  if (startOffset < 0) startOffset = 6

  const days: CalendarDay[] = []
  const todayStr = today.toISOString().slice(0, 10)

  const prevMonthLast = new Date(year, month, 0).getDate()
  for (let i = startOffset - 1; i >= 0; i--) {
    const d = prevMonthLast - i
    const dt = new Date(year, month - 1, d)
    days.push({
      date: dt.toISOString().slice(0, 10),
      day: d,
      isCurrentMonth: false,
      isToday: false,
      weekNumber: getWeekNumber(dt),
    })
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const dt = new Date(year, month, d)
    const dateStr = dt.toISOString().slice(0, 10)
    days.push({
      date: dateStr,
      day: d,
      isCurrentMonth: true,
      isToday: dateStr === todayStr,
      weekNumber: getWeekNumber(dt),
    })
  }

  const remaining = 42 - days.length
  for (let d = 1; d <= remaining; d++) {
    const dt = new Date(year, month + 1, d)
    days.push({
      date: dt.toISOString().slice(0, 10),
      day: d,
      isCurrentMonth: false,
      isToday: false,
      weekNumber: getWeekNumber(dt),
    })
  }

  return days
})

const weeks = computed<WeekRow[]>(() => {
  const map = new Map<number, CalendarDay[]>()
  calendarDays.value.forEach(day => {
    if (!map.has(day.weekNumber)) map.set(day.weekNumber, [])
    map.get(day.weekNumber)!.push(day)
  })
  const rows: WeekRow[] = []
  let idx = 0
  for (const [num, days] of map) {
    if (days.length === 7) {
      rows.push({ num, days: days.slice(0, 7), row: idx })
      idx++
    }
  }
  return rows
})

function navigate(direction: 'prev' | 'next') {
  const dir = direction === 'next' ? 1 : -1
  if (view.value === 'month') {
    const newMonth = store.currentMonth + dir
    if (newMonth < 0) { store.currentMonth = 11; store.currentYear-- }
    else if (newMonth > 11) { store.currentMonth = 0; store.currentYear++ }
    else { store.currentMonth = newMonth }
  } else if (view.value === 'week') {
    weekOffset.value += dir
  } else {
    dayOffset.value += dir
  }
  store.fetchEvents()
}

function goToToday() {
  if (view.value === 'month') {
    store.currentMonth = today.getMonth()
    store.currentYear = today.getFullYear()
  } else if (view.value === 'week') {
    weekOffset.value = 0
  } else {
    dayOffset.value = 0
  }
  store.fetchEvents()
}

function toggleFilter(key: string) {
  activeFilters.value[key] = !activeFilters.value[key]
}

function getEventUrl(ev: CalendarEvent): string {
  const map: Record<string, string> = {
    conge: '/conges',
    tache: '/tasks',
    formation: '/formations',
    reunion: '/evaluation-cycles',
  }
  return map[ev.type] || '/calendar'
}

function showEventDetails(ev: CalendarEvent) {
  selectedEvent.value = ev
}

function closeEventDetails() {
  selectedEvent.value = null
}

function navigateToEvent(ev: CalendarEvent) {
  closeEventDetails()
  router.push(getEventUrl(ev))
}

function eventIcon(type: string) {
  return categoryInfo[type]?.icon || CalendarDays
}

function formatDate(dateStr: string): string {
  const d = new Date(dateStr + 'T00:00:00')
  return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })
}

const filteredEvents = computed(() =>
  store.events.filter(e => activeFilters.value[e.type])
)

const categoryCounts = computed(() => ({
  conge: store.events.filter(e => e.type === 'conge').length,
  tache: store.events.filter(e => e.type === 'tache').length,
  formation: store.events.filter(e => e.type === 'formation').length,
  reunion: store.events.filter(e => e.type === 'reunion').length,
}))

function eventsForDate(dateStr: string) {
  return filteredEvents.value.filter(e => dateStr >= e.date_debut && dateStr <= e.date_fin)
}

function isEventStart(ev: CalendarEvent, dateStr: string) {
  return dateStr === ev.date_debut
}

function isEventEnd(ev: CalendarEvent, dateStr: string) {
  return dateStr === ev.date_fin
}

function createEvent() {
  router.push('/conges')
}

onMounted(() => {
  store.fetchEvents()
  store.listenRealtime()
})
</script>

<template>
  <div class="calendar-page">
    <!-- Header -->
    <div class="cal-header">
      <div class="view-toggle">
        <button :class="{ active: view === 'month' }" @click="view = 'month'">
          <Grid3x3 :size="15" /> Mois
        </button>
        <button :class="{ active: view === 'week' }" @click="view = 'week'">
          <List :size="15" /> Semaine
        </button>
        <button :class="{ active: view === 'day' }" @click="view = 'day'">
          <CalendarDays :size="15" /> Jour
        </button>
      </div>
      <div class="month-nav">
        <button class="nav-arrow" @click="navigate('prev')"><ChevronLeft :size="18" /></button>
        <span class="month-label">{{ viewLabel }}</span>
        <button class="nav-arrow" @click="navigate('next')"><ChevronRight :size="18" /></button>
        <button class="today-btn" @click="goToToday">Aujourd'hui</button>
        <button class="create-btn" @click="createEvent">
          <Plus :size="15" /> Nouveau
        </button>
      </div>
    </div>

    <!-- Filter pills -->
    <div class="filter-pills">
      <button
        v-for="(info, key) in categoryInfo"
        :key="key"
        class="pill"
        :class="{ active: activeFilters[key] }"
        :style="{
          '--pill-color': info.color,
          '--pill-bg': info.bg,
        }"
        @click="toggleFilter(key)"
      >
        <component :is="info.icon" :size="13" />
        {{ info.label }}
        <span class="pill-count">({{ categoryCounts[key as keyof typeof categoryCounts] || 0 }})</span>
      </button>
    </div>

    <!-- Loading -->
    <div v-if="store.loading" class="loading-state">
      <div class="spinner" /><span>Chargement...</span>
    </div>

    <!-- Month View -->
    <div v-else-if="view === 'month'" class="cal-grid-wrapper">
      <div class="cal-grid">
        <div class="grid-corner"></div>
        <div v-for="label in dayLabels" :key="label" class="day-header">
          {{ label }}
        </div>
        <template v-for="week in weeks" :key="week.num">
          <div class="week-number">S{{ week.num }}</div>
          <div
            v-for="day in week.days"
            :key="day.date"
            class="day-cell"
            :class="{
              'other-month': !day.isCurrentMonth,
              'is-today': day.isToday,
            }"
          >
            <span class="day-num" :class="{ 'today-badge': day.isToday }">
              {{ day.day }}
            </span>
            <div class="events-stack">
              <div
                v-for="ev in eventsForDate(day.date)"
                :key="ev.id"
                class="event-bar"
                :class="[ev.type, { 'is-start': isEventStart(ev, day.date), 'is-end': isEventEnd(ev, day.date) }]"
                :style="{ '--ev-color': categoryInfo[ev.type]?.color, '--ev-bg': categoryInfo[ev.type]?.bg }"
                :title="ev.titre"
                @click="showEventDetails(ev)"
              >
                <component :is="eventIcon(ev.type)" :size="9" class="ev-icon" />
                <span class="ev-title">{{ ev.titre }}</span>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Week View -->
    <div v-else-if="view === 'week'" class="week-grid-wrapper">
      <div class="week-grid">
        <div
          v-for="col in weekColumns"
          :key="col.date"
          class="week-col"
          :class="{ 'is-today': col.isToday, 'is-past': col.isPast }"
        >
          <div class="week-col-header">
            <span class="week-day-name">{{ col.dayName }}</span>
            <span class="week-day-num" :class="{ 'today-badge': col.isToday }">{{ col.day }}</span>
          </div>
          <div class="week-events">
            <div
              v-for="ev in eventsForDate(col.date)"
              :key="ev.id"
              class="week-event-bar"
              :style="{ '--ev-color': categoryInfo[ev.type]?.color, '--ev-bg': categoryInfo[ev.type]?.bg }"
              @click="showEventDetails(ev)"
            >
              <component :is="eventIcon(ev.type)" :size="10" class="ev-icon" />
              <span class="ev-title">{{ ev.titre }}</span>
            </div>
            <div v-if="eventsForDate(col.date).length === 0" class="week-empty">-</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Day View -->
    <div v-else-if="view === 'day'" class="day-view-wrapper">
      <div class="day-view-header">
        <span>{{ currentDayFormatted }}</span>
      </div>
      <div class="day-events-list">
        <div v-if="eventsForDate(currentDayStr).length === 0" class="day-empty">
          Aucun événement ce jour
        </div>
        <div
          v-for="ev in eventsForDate(currentDayStr)"
          :key="ev.id"
          class="day-event-card"
          :style="{ '--ev-color': categoryInfo[ev.type]?.color, '--ev-bg': categoryInfo[ev.type]?.bg }"
          @click="showEventDetails(ev)"
        >
          <div class="day-event-indicator" :style="{ background: categoryInfo[ev.type]?.color }"></div>
          <div class="day-event-body">
            <div class="day-event-type">{{ categoryInfo[ev.type]?.label }}</div>
            <div class="day-event-title">{{ ev.titre }}</div>
            <div class="day-event-meta">
              <span v-if="ev.statut">Statut: {{ ev.statut }}</span>
              <span v-if="ev.priorite">Priorité: {{ ev.priorite }}</span>
              <span v-if="ev.score !== undefined">Score: {{ ev.score }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Event detail modal -->
    <Teleport to="body">
      <div v-if="selectedEvent" class="modal-overlay" @click.self="closeEventDetails">
        <div class="event-modal">
          <div class="modal-header">
            <component :is="categoryInfo[selectedEvent.type]?.icon" :size="18" />
            <span class="modal-type">{{ categoryInfo[selectedEvent.type]?.label }}</span>
            <button class="modal-close" @click="closeEventDetails"><X :size="16" /></button>
          </div>
          <div class="modal-body">
            <h3 class="modal-title">{{ selectedEvent.titre }}</h3>
            <div class="modal-dates">
              Du {{ formatDate(selectedEvent.date_debut) }}
              au {{ formatDate(selectedEvent.date_fin) }}
            </div>
            <div v-if="selectedEvent.statut" class="modal-statut">
              Statut : <span class="statut-badge">{{ selectedEvent.statut }}</span>
            </div>
            <div v-if="selectedEvent.priorite" class="modal-statut">
              Priorité : <span class="statut-badge">{{ selectedEvent.priorite }}</span>
            </div>
            <div v-if="selectedEvent.score !== undefined" class="modal-statut">
              Score : <span class="statut-badge">{{ selectedEvent.score }}</span>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-modal-secondary" @click="closeEventDetails">Fermer</button>
            <button class="btn-modal-primary" @click="navigateToEvent(selectedEvent)">
              <ExternalLink :size="14" /> Voir détails
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Footer -->
    <p class="cal-footer">Seuls vos événements personnels sont affichés.</p>
  </div>
</template>

<style scoped>
.calendar-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

/* Header */
.cal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}
.view-toggle {
  display: flex;
  background: var(--gray-100);
  border-radius: var(--radius-md);
  padding: 2px;
}
.view-toggle button {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border: none;
  background: transparent;
  border-radius: var(--radius-md);
  font-size: 0.8rem;
  font-weight: 500;
  color: var(--gray-500);
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s;
}
.view-toggle button.active {
  background: var(--background-card);
  color: var(--gray-900);
  box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.month-nav {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.nav-arrow {
  width: 32px; height: 32px;
  display: flex; align-items: center; justify-content: center;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.15s;
}
.nav-arrow:hover {
  border-color: var(--primary);
  color: var(--primary);
}
.month-label {
  font-size: 1.1rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  min-width: 140px;
  text-align: center;
}
.today-btn {
  padding: 0.35rem 0.75rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  font-size: 0.78rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s;
}
.today-btn:hover {
  border-color: var(--primary);
  color: var(--primary);
}
.create-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.35rem 0.75rem;
  border: none;
  border-radius: var(--radius-md);
  background: var(--primary);
  font-size: 0.78rem;
  font-weight: 500;
  color: white;
  cursor: pointer;
  font-family: inherit;
  transition: opacity 0.15s;
}
.create-btn:hover {
  opacity: 0.9;
}

/* Filter pills */
.filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.pill {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.75rem;
  border-radius: var(--radius-md);
  border: 1.5px solid var(--gray-200);
  background: var(--background-card);
  font-size: 0.78rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s;
}
.pill.active {
  border-color: var(--pill-color);
  background: var(--pill-bg);
  color: var(--pill-color);
}
.pill-count {
  opacity: 0.7;
}
.pill:not(.active) {
  opacity: 0.55;
}

/* Calendar grid */
.cal-grid-wrapper {
  background: var(--gray-50);
  border-radius: var(--radius-md);
  padding: 1px;
}
.cal-grid {
  display: grid;
  grid-template-columns: 48px repeat(7, 1fr);
  gap: 1px;
  background: var(--gray-200);
  border-radius: var(--radius-md);
  overflow: hidden;
}
.grid-corner {
  background: var(--gray-50);
  height: 36px;
}
.day-header {
  background: var(--gray-50);
  padding: 0.5rem 0.35rem;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.05em;
  color: var(--gray-500);
  text-align: center;
  text-transform: uppercase;
}
.week-number {
  background: var(--gray-50);
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding-top: 0.5rem;
  font-size: 0.7rem;
  font-weight: 600;
  color: var(--gray-400);
}
.day-cell {
  background: var(--background-card);
  min-height: 100px;
  padding: 0.35rem;
  display: flex;
  flex-direction: column;
  gap: 2px;
  transition: background 0.1s;
}
.day-cell.other-month {
  background: var(--gray-50);
}
.day-cell.other-month .day-num {
  color: var(--gray-300);
}
.day-num {
  align-self: flex-end;
  font-size: 0.8rem;
  font-weight: 500;
  color: var(--gray-700);
  line-height: 1.6;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-sm);
  flex-shrink: 0;
}
.day-num.today-badge {
  background: var(--primary);
  color: white;
  font-weight: 700;
}

/* Events */
.events-stack {
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
  min-height: 0;
}
.event-bar {
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 1px 4px;
  margin: 0 -0.35rem;
  font-size: 0.65rem;
  line-height: 1.4;
  color: var(--ev-color);
  background: var(--ev-bg);
  cursor: pointer;
  overflow: hidden;
  white-space: nowrap;
  transition: filter 0.1s;
}
.event-bar:hover {
  filter: brightness(0.92);
}
.event-bar.is-start {
  border-radius: var(--radius-md) 0 0 var(--radius-md);
  padding-left: 4px;
  margin-left: 0;
}
.event-bar.is-end {
  border-radius: 0 var(--radius-md) var(--radius-md) 0;
  padding-right: 4px;
  margin-right: 0;
}
.event-bar.is-start.is-end {
  border-radius: var(--radius-md);
  margin: 0 0;
}
.event-bar .ev-icon {
  flex-shrink: 0;
}
.event-bar .ev-title {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* Week view */
.week-grid-wrapper {
  background: var(--gray-50);
  border-radius: var(--radius-md);
  padding: 1px;
}
.week-grid {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 1px;
  background: var(--gray-200);
  border-radius: var(--radius-md);
  overflow: hidden;
  min-height: 400px;
}
.week-col {
  background: var(--background-card);
  display: flex;
  flex-direction: column;
}
.week-col.is-today {
  background: var(--warning-light);
}
.week-col-header {
  text-align: center;
  padding: 0.75rem 0.5rem;
  background: var(--gray-50);
  border-bottom: 1px solid var(--gray-200);
}
.week-day-name {
  display: block;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--gray-500);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.week-day-num {
  display: inline-flex;
  width: 28px;
  height: 28px;
  align-items: center;
  justify-content: center;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-700);
  margin-top: 4px;
  border-radius: var(--radius-sm);
}
.week-day-num.today-badge {
  background: var(--primary);
  color: white;
}
.week-events {
  flex: 1;
  padding: 0.35rem;
  display: flex;
  flex-direction: column;
  gap: 3px;
}
.week-event-bar {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 4px 6px;
  border-radius: var(--radius-md);
  font-size: 0.7rem;
  color: var(--ev-color);
  background: var(--ev-bg);
  cursor: pointer;
  overflow: hidden;
  white-space: nowrap;
  transition: filter 0.1s;
}
.week-event-bar:hover {
  filter: brightness(0.92);
}
.week-empty {
  text-align: center;
  color: var(--gray-300);
  font-size: 0.8rem;
  padding: 1rem;
}

/* Day view */
.day-view-wrapper {
  background: var(--background-card);
  border-radius: var(--radius-md);
  border: 1px solid var(--gray-200);
  overflow: hidden;
}
.day-view-header {
  padding: 1rem 1.25rem;
  font-size: 1rem;
  font-weight: 600;
  color: var(--gray-900);
  background: var(--gray-50);
  border-bottom: 1px solid var(--gray-100);
  text-transform: capitalize;
}
.day-events-list {
  padding: 0.75rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.day-empty {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
  font-size: 0.9rem;
}
.day-event-card {
  display: flex;
  gap: 0.75rem;
  padding: 0.75rem 1rem;
  border-radius: var(--radius-md);
  background: var(--gray-50);
  cursor: pointer;
  transition: background 0.1s;
}
.day-event-card:hover {
  background: var(--gray-100);
}
.day-event-indicator {
  width: 4px;
  border-radius: var(--radius-sm);
  flex-shrink: 0;
}
.day-event-body {
  flex: 1;
  min-width: 0;
}
.day-event-type {
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--gray-500);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 2px;
}
.day-event-title {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-900);
  margin-bottom: 4px;
}
.day-event-meta {
  display: flex;
  gap: 0.75rem;
  font-size: 0.75rem;
  color: var(--gray-500);
}

/* Event modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.35);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.event-modal {
  background: var(--background-card);
  border-radius: var(--radius-md);
  width: 380px;
  max-width: 90vw;
  box-shadow: 0 8px 32px rgba(0,0,0,0.15);
  overflow: hidden;
}
.modal-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 1rem 1.25rem;
  background: var(--gray-50);
  border-bottom: 1px solid var(--gray-100);
  color: var(--gray-700);
  font-weight: 600;
  font-size: 0.85rem;
}
.modal-close {
  margin-left: auto;
  background: none;
  border: none;
  color: var(--gray-400);
  cursor: pointer;
  padding: 2px;
}
.modal-close:hover { color: var(--gray-600); }
.modal-body {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.modal-title {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
  color: var(--gray-900);
  line-height: 1.4;
}
.modal-dates {
  font-size: 0.8rem;
  color: var(--gray-500);
}
.modal-statut {
  font-size: 0.8rem;
  color: var(--gray-600);
}
.statut-badge {
  display: inline-block;
  padding: 0.1rem 0.5rem;
  border-radius: var(--radius-md);
  font-size: 0.75rem;
  font-weight: 500;
  background: var(--gray-100);
  color: var(--gray-700);
  text-transform: capitalize;
}
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding: 0.75rem 1.25rem;
  border-top: 1px solid var(--gray-100);
  background: var(--gray-50);
}
.btn-modal-secondary {
  padding: 0.4rem 0.9rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  font-size: 0.8rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  font-family: inherit;
}
.btn-modal-secondary:hover {
  border-color: var(--gray-300);
}
.btn-modal-primary {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.9rem;
  border: none;
  border-radius: var(--radius-md);
  background: var(--primary);
  font-size: 0.8rem;
  font-weight: 500;
  color: white;
  cursor: pointer;
  font-family: inherit;
  transition: background 0.15s;
}
.btn-modal-primary:hover {
  opacity: 0.9;
}

/* Loading */
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.spinner {
  width: 24px; height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: var(--radius-md);
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Footer */
.cal-footer {
  text-align: center;
  font-size: 0.75rem;
  color: var(--gray-400);
  margin: 0;
}
</style>
