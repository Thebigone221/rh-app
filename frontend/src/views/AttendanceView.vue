<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import { Clock, Calendar, ChevronLeft, ChevronRight } from '@lucide/vue'

interface Attendance {
  id: number
  employe: { full_name: string }
  departement?: { nom: string }
  date: string
  heure_arrivee: string | null
  heure_depart: string | null
  statut: string
}

const activeTab = ref<'pointage' | 'stats'>('pointage')
const attendances = ref<Attendance[]>([])
const loading = ref(true)
const currentMonth = ref(new Date().getMonth())
const currentYear = ref(new Date().getFullYear())

const monthNames = [
  'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
  'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'
]

const monthLabel = computed(() => `${monthNames[currentMonth.value]} ${currentYear.value}`)

const totalEmployees = computed(() => attendances.value.length)
const presents = computed(() => attendances.value.filter(a => a.statut === 'present').length)
const absents = computed(() => attendances.value.filter(a => a.statut === 'absent').length)
const enRetard = computed(() => attendances.value.filter(a => a.statut === 'retard').length)

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info' | 'secondary'> = {
  present: 'success',
  absent: 'danger',
  retard: 'warning',
  conge: 'info',
  mission: 'secondary',
}

const statutLabels: Record<string, string> = {
  present: 'Présent',
  absent: 'Absent',
  retard: 'En retard',
  conge: 'En congé',
  mission: 'En mission',
}

const dailyStats = computed(() => {
  const total = totalEmployees.value || 1
  return [
    { label: 'Présence', value: ((presents.value / total) * 100).toFixed(1) + '%', color: 'var(--success)' },
    { label: 'Absence', value: ((absents.value / total) * 100).toFixed(1) + '%', color: 'var(--danger)' },
    { label: 'Retard', value: ((enRetard.value / total) * 100).toFixed(1) + '%', color: 'var(--warning)' },
  ]
})

async function loadAttendances() {
  loading.value = true
  try {
    const res = await api.get('/attendances', {
      params: {
        month: currentMonth.value + 1,
        year: currentYear.value,
      },
    })
    attendances.value = res.data.data ?? res.data ?? []
  } catch {
    attendances.value = []
  } finally {
    loading.value = false
  }
}

function prevMonth() {
  if (currentMonth.value === 0) {
    currentMonth.value = 11
    currentYear.value--
  } else {
    currentMonth.value--
  }
  loadAttendances()
}

function nextMonth() {
  if (currentMonth.value === 11) {
    currentMonth.value = 0
    currentYear.value++
  } else {
    currentMonth.value++
  }
  loadAttendances()
}

onMounted(loadAttendances)
</script>

<template>
  <div class="attendance-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Présences</h2>
        <p class="page-subtitle">Gestion des pointages</p>
      </div>
      <div class="header-actions">
        <button class="month-nav" @click="prevMonth">
          <ChevronLeft :size="16" />
        </button>
        <span class="month-label">{{ monthLabel }}</span>
        <button class="month-nav" @click="nextMonth">
          <ChevronRight :size="16" />
        </button>
      </div>
    </div>

    <section class="stats-section">
      <BaseStatCard title="Total" :value="totalEmployees" icon="users" variant="primary" />
      <BaseStatCard title="Présents" :value="presents" icon="check-circle" variant="success" />
      <BaseStatCard title="Absents" :value="absents" icon="user-x" variant="danger" />
      <BaseStatCard title="En retard" :value="enRetard" icon="clock" variant="warning" />
    </section>

    <div class="tabs">
      <button
        class="tab-btn"
        :class="{ active: activeTab === 'pointage' }"
        @click="activeTab = 'pointage'"
      >
        <Clock :size="15" />
        Pointage
      </button>
      <button
        class="tab-btn"
        :class="{ active: activeTab === 'stats' }"
        @click="activeTab = 'stats'"
      >
        <Calendar :size="15" />
        Stats mensuelles
      </button>
    </div>

    <!-- Pointage tab -->
    <template v-if="activeTab === 'pointage'">
      <BaseCard>
        <div v-if="loading" class="loading-state">
          <div class="spinner" />
          <span>Chargement...</span>
        </div>

        <div v-else class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Employé</th>
                <th>Département</th>
                <th>Date</th>
                <th>Arrivée</th>
                <th>Départ</th>
                <th>Statut</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="a in attendances" :key="a.id">
                <td><strong>{{ a.employe?.full_name || '-' }}</strong></td>
                <td>{{ a.departement?.nom || '-' }}</td>
                <td>{{ a.date }}</td>
                <td class="time-cell">
                  <Clock :size="13" class="time-icon" v-if="a.heure_arrivee" />
                  {{ a.heure_arrivee || '--:--' }}
                </td>
                <td class="time-cell">
                  <Clock :size="13" class="time-icon" v-if="a.heure_depart" />
                  {{ a.heure_depart || '--:--' }}
                </td>
                <td>
                  <BaseBadge :variant="statutColors[a.statut] || 'default'">
                    {{ statutLabels[a.statut] || a.statut }}
                  </BaseBadge>
                </td>
              </tr>
              <tr v-if="attendances.length === 0">
                <td colspan="6" class="empty-row">Aucun pointage enregistré</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </template>

    <!-- Stats tab -->
    <template v-else>
      <div class="stats-grid">
        <BaseCard v-for="stat in dailyStats" :key="stat.label">
          <div class="stat-detail">
            <span class="stat-detail-label">{{ stat.label }}</span>
            <span class="stat-detail-value" :style="{ color: stat.color }">{{ stat.value }}</span>
            <div class="stat-bar-bg">
              <div
                class="stat-bar-fill"
                :style="{ width: stat.value, background: stat.color }"
              />
            </div>
          </div>
        </BaseCard>
      </div>

      <BaseCard>
        <h3 class="section-title">Récapitulatif du mois</h3>
        <div class="summary-grid">
          <div class="summary-item">
            <span class="summary-label">Jours ouvrés</span>
            <span class="summary-value">{{ Math.ceil(totalEmployees * 0.43) || '-' }}</span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Taux de présence</span>
            <span class="summary-value" style="color: var(--success)">
              {{ totalEmployees ? ((presents / totalEmployees) * 100).toFixed(1) : 0 }}%
            </span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Taux d'absentéisme</span>
            <span class="summary-value" style="color: var(--danger)">
              {{ totalEmployees ? ((absents / totalEmployees) * 100).toFixed(1) : 0 }}%
            </span>
          </div>
          <div class="summary-item">
            <span class="summary-label">Retards cumulés</span>
            <span class="summary-value" style="color: var(--warning)">{{ enRetard }}</span>
          </div>
        </div>
      </BaseCard>
    </template>
  </div>
</template>

<style scoped>
.attendance-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
}

.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.month-nav {
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  background: var(--background-card);
  color: var(--gray-600);
  cursor: pointer;
  transition: all var(--transition);
}

.month-nav:hover {
  border-color: var(--primary);
  color: var(--primary);
  background: var(--primary-surface);
}

.month-label {
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-800);
  min-width: 130px;
  text-align: center;
}

/* Stats section */
.stats-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
}

/* Tabs */
.tabs {
  display: flex;
  gap: 0.25rem;
  border-bottom: 2px solid var(--gray-100);
}

.tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.65rem 1rem;
  border: none;
  background: none;
  color: var(--gray-500);
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -2px;
  transition: all 0.15s;
  font-family: inherit;
}

.tab-btn:hover {
  color: var(--gray-700);
}

.tab-btn.active {
  color: var(--primary);
  border-bottom-color: var(--primary);
}

/* Table */
.table-wrapper {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}

thead th {
  padding: 0.75rem 1rem;
  text-align: left;
  font-weight: 600;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--gray-500);
  border-bottom: 1px solid var(--gray-200);
  white-space: nowrap;
}

tbody td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--gray-50);
  color: var(--gray-800);
}

tbody tr {
  transition: background 0.15s;
}

tbody tr:hover {
  background: var(--gray-50);
}

tbody tr:last-child td {
  border-bottom: none;
}

.time-cell {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-weight: 500;
}

.time-icon {
  color: var(--gray-400);
  flex-shrink: 0;
}

.empty-row {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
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
  width: 24px;
  height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Stats detail */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
}

.stat-detail {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.stat-detail-label {
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
}

.stat-detail-value {
  font-size: 1.6rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.stat-bar-bg {
  height: 6px;
  background: var(--gray-100);
  border-radius: 3px;
  overflow: hidden;
  margin-top: 0.25rem;
}

.stat-bar-fill {
  height: 100%;
  border-radius: 3px;
  transition: width 0.5s;
}

/* Summary */
.section-title {
  font-size: 1rem;
  font-weight: 700;
  color: var(--gray-800);
  margin: 0 0 1rem;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1rem;
}

@media (max-width: 768px) {
  .summary-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

.summary-item {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 1rem;
  background: var(--gray-50);
  border-radius: var(--radius-sm);
  text-align: center;
}

.summary-label {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
}

.summary-value {
  font-size: 1.3rem;
  font-weight: 800;
  color: var(--gray-900);
}
</style>
