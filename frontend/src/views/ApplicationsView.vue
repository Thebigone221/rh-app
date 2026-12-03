<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'

interface Application {
  id: number
  full_name: string
  email: string
  offre: { id: number; titre: string }
  created_at: string
  score_matching: number | null
  statut: string
}

const applications = ref<Application[]>([])
const loading = ref(true)
const filtreStatut = ref('')

const statutLabels: Record<string, string> = {
  nouvelle: 'Nouvelle',
  en_cours: 'En cours',
  entretien: 'Entretien',
  acceptee: 'Acceptée',
  refusee: 'Refusée',
}

const statutVariant: Record<string, 'info' | 'warning' | 'secondary' | 'success' | 'danger'> = {
  nouvelle: 'info',
  en_cours: 'warning',
  entretien: 'secondary',
  acceptee: 'success',
  refusee: 'danger',
}

const filteredApplications = computed(() => {
  if (!filtreStatut.value) return applications.value
  return applications.value.filter(a => a.statut === filtreStatut.value)
})

const total = computed(() => applications.value.length)
const nouvelles = computed(() => applications.value.filter(a => a.statut === 'nouvelle').length)
const enCours = computed(() => applications.value.filter(a => a.statut === 'en_cours' || a.statut === 'entretien').length)
const acceptees = computed(() => applications.value.filter(a => a.statut === 'acceptee').length)

onMounted(async () => {
  try {
    const res = await api.get('/candidats')
    applications.value = res.data.data || res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

function scoreClass(score: number | null) {
  if (score === null) return ''
  if (score >= 0.7) return 'high'
  if (score >= 0.4) return 'mid'
  return 'low'
}
</script>

<template>
  <div class="applications-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Candidatures</h2>
        <p class="page-subtitle">Gestion des candidatures</p>
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <section class="stats-section">
        <BaseStatCard title="Total" :value="total" icon="file-text" variant="primary" />
        <BaseStatCard title="Nouvelles" :value="nouvelles" icon="users" variant="info" />
        <BaseStatCard title="En cours" :value="enCours" icon="clock" variant="warning" />
        <BaseStatCard title="Acceptées" :value="acceptees" icon="check-circle" variant="success" />
      </section>

      <div class="filter-row">
        <select v-model="filtreStatut" class="filter-select">
          <option value="">Tous les statuts</option>
          <option value="nouvelle">Nouvelle</option>
          <option value="en_cours">En cours</option>
          <option value="entretien">Entretien</option>
          <option value="acceptee">Acceptée</option>
          <option value="refusee">Refusée</option>
        </select>
      </div>

      <BaseCard>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Candidat</th>
                <th>Offre</th>
                <th>Date</th>
                <th>Score IA</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="app in filteredApplications" :key="app.id">
                <td>
                  <div class="candidat-cell">
                    <span class="candidat-avatar">{{ (app.full_name || '?').charAt(0) }}</span>
                    <div>
                      <strong>{{ app.full_name }}</strong>
                      <span class="candidat-email">{{ app.email }}</span>
                    </div>
                  </div>
                </td>
                <td>{{ app.offre?.titre || '-' }}</td>
                <td>{{ app.created_at }}</td>
                <td>
                  <span v-if="app.score_matching !== null" class="score-badge" :class="scoreClass(app.score_matching)">
                    {{ (app.score_matching * 100).toFixed(0) }}%
                  </span>
                  <span v-else class="text-muted">-</span>
                </td>
                <td>
                  <BaseBadge :variant="statutVariant[app.statut] || 'default'">
                    {{ statutLabels[app.statut] || app.statut }}
                  </BaseBadge>
                </td>
                <td>
                  <BaseButton variant="outline" size="sm">
                    Voir détails
                  </BaseButton>
                </td>
              </tr>
              <tr v-if="filteredApplications.length === 0">
                <td colspan="6" class="empty-row">Aucune candidature trouvée</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </template>
  </div>
</template>

<style scoped>
.applications-page { display: flex; flex-direction: column; gap: 1.5rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.stats-section { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
.filter-row { display: flex; align-items: center; gap: 0.75rem; }
.filter-select { padding: 0.55rem 0.85rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-800); background: var(--surface-input); outline: none; cursor: pointer; transition: border-color var(--transition); }
.filter-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
thead th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--gray-500); border-bottom: 2px solid var(--gray-100); white-space: nowrap; }
tbody td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--gray-50); color: var(--gray-800); }
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: var(--gray-50); }
tbody tr:last-child td { border-bottom: none; }
.candidat-cell { display: flex; align-items: center; gap: 0.75rem; }
.candidat-cell div { display: flex; flex-direction: column; }
.candidat-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--primary-surface); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; }
.candidat-email { font-size: 0.78rem; color: var(--gray-500); }
.score-badge { font-weight: 700; font-family: monospace; padding: 0.15rem 0.5rem; border-radius: var(--radius-sm); font-size: 0.82rem; }
.score-badge.high { color: var(--success); background: var(--success-light); }
.score-badge.mid { color: var(--warning); background: var(--warning-light); }
.score-badge.low { color: var(--danger); background: var(--danger-light); }
.text-muted { color: var(--gray-400); }
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
</style>
