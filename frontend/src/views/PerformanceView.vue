<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import { Star, Plus, X } from '@lucide/vue'

const auth = useAuthStore()

interface Evaluation {
  id: number
  employe_id: number
  employe: { id: number; full_name: string; poste?: string }
  evaluateur: { id: number; name: string } | null
  score: number
  date: string
  statut: string
  commentaires: string | null
}

interface EmployeOption {
  id: number
  full_name: string
  poste: string
}

interface EmployeApi {
  id: number
  full_name?: string
  name?: string
  poste?: string
}

const evaluations = ref<Evaluation[]>([])
const employes = ref<EmployeOption[]>([])
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)

const isAdminOrRH = computed(() => auth.hasAnyRole(['Admin', 'RH']))
const canManage = computed(() => auth.hasAnyRole(['Admin', 'RH', 'Manager']))
const showEmployeCol = computed(() => auth.hasAnyRole(['Admin', 'RH', 'Manager']))

const form = ref({
  employe_id: null as number | null,
  date: '',
  score: 3,
  commentaires: '',
  statut: 'planifie',
})

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  en_cours: 'info',
  termine: 'success',
  planifie: 'warning',
  annule: 'danger',
}

const statutLabels: Record<string, string> = {
  en_cours: 'En cours',
  termine: 'Terminé',
  planifie: 'Planifié',
  annule: 'Annulé',
}

const total = computed(() => evaluations.value.length)
const average = computed(() => {
  const done = evaluations.value.filter(e => e.statut === 'termine')
  if (done.length === 0) return '-'
  const sum = done.reduce((a, e) => a + e.score, 0)
  return (sum / done.length).toFixed(1)
})
const enCours = computed(() => evaluations.value.filter(e => e.statut === 'en_cours').length)
const terminees = computed(() => evaluations.value.filter(e => e.statut === 'termine').length)

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

function scoreClass(score: number) {
  if (score >= 4) return 'score-high'
  if (score >= 3) return 'score-mid'
  return 'score-low'
}

async function load() {
  loading.value = true
  try {
    const [evRes, empRes] = await Promise.allSettled([
      api.get('/evaluations'),
      canManage.value ? api.get('/employes?per_page=999') : Promise.resolve({ data: [] }),
    ])
    evaluations.value = evRes.status === 'fulfilled' ? (evRes.value.data.data ?? evRes.value.data ?? []) : []
    const emps = empRes.status === 'fulfilled' ? (empRes.value.data.data ?? empRes.value.data ?? []) : []
    employes.value = emps.map((e: EmployeApi) => ({ id: e.id, full_name: e.full_name || e.name || '', poste: e.poste || '' }))
  } catch {
    evaluations.value = []
    employes.value = []
  } finally {
    loading.value = false
  }
}

onMounted(load)

function openCreate() {
  form.value = { employe_id: null, date: '', score: 3, commentaires: '', statut: 'planifie' }
  showModal.value = true
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    await api.post('/evaluations', form.value)
    showModal.value = false
    await load()
  } catch { /* noop */ } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer cette évaluation ?')) return
  try {
    await api.delete(`/evaluations/${id}`)
    evaluations.value = evaluations.value.filter(e => e.id !== id)
  } catch { /* noop */ }
}
</script>

<template>
  <div class="performance-page">
    <div class="page-heading">
      <div>
        <div class="heading-icon"><Star :size="20" /></div>
        <h2 class="page-title">Performance</h2>
        <p class="page-subtitle">Évaluations des collaborateurs</p>
      </div>
      <BaseButton v-if="canManage" variant="primary" size="md" @click="openCreate">
        <Plus :size="16" /> Nouvelle évaluation
      </BaseButton>
    </div>

    <div class="stats-grid">
      <BaseStatCard title="Total évaluations" :value="total" icon="star" variant="primary" />
      <BaseStatCard title="Moyenne générale" :value="average" icon="trending-up" variant="info" />
      <BaseStatCard title="En cours" :value="enCours" icon="clock" variant="warning" />
      <BaseStatCard title="Terminées" :value="terminees" icon="check-circle" variant="success" />
    </div>

    <BaseCard>
      <div v-if="loading" class="loading-state">
        <div class="spinner" /><span>Chargement des évaluations...</span>
      </div>

      <div v-else-if="evaluations.length === 0" class="empty-state">
        <Star :size="40" class="empty-icon" />
        <p class="empty-title">Aucune évaluation</p>
        <p class="empty-desc">{{ canManage ? 'Commencez par créer une nouvelle évaluation pour vos collaborateurs.' : 'Aucune évaluation pour le moment.' }}</p>
      </div>

      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th v-if="showEmployeCol">Employé</th>
              <th v-if="showEmployeCol">Poste</th>
              <th>Score</th>
              <th>Date</th>
              <th>Statut</th>
              <th v-if="isAdminOrRH">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="ev in evaluations" :key="ev.id">
              <td v-if="showEmployeCol"><span class="employe-name">{{ ev.employe?.full_name || '-' }}</span></td>
              <td v-if="showEmployeCol">{{ ev.employe?.poste || '-' }}</td>
              <td>
                <span class="score-pill" :class="scoreClass(ev.score)">
                  {{ ev.score?.toFixed(1) }}
                </span>
              </td>
              <td class="cell-muted">{{ formatDate(ev.date) }}</td>
              <td>
                <BaseBadge :variant="statutColors[ev.statut] || 'default'">
                  {{ statutLabels[ev.statut] || ev.statut }}
                </BaseBadge>
              </td>
              <td v-if="isAdminOrRH">
                <button class="icon-btn danger" title="Supprimer" @click="remove(ev.id)">Supprimer</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-content">
          <div class="modal-header">
            <h3>Nouvelle évaluation</h3>
            <button class="modal-close" @click="showModal = false"><X :size="20" /></button>
          </div>
          <div class="modal-body">
            <div class="form-field">
              <label>Employé</label>
              <select v-model="form.employe_id" class="form-select">
                <option :value="null" disabled>Sélectionner un employé</option>
                <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} - {{ e.poste }}</option>
              </select>
            </div>
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Date</label>
                <input v-model="form.date" type="date" class="form-input" />
              </div>
              <div class="form-field flex-1">
                <label>Score (/5)</label>
                <input v-model.number="form.score" type="number" min="0" max="5" step="0.1" class="form-input" />
              </div>
              <div class="form-field flex-1">
                <label>Statut</label>
                <select v-model="form.statut" class="form-select">
                  <option value="planifie">Planifié</option>
                  <option value="en_cours">En cours</option>
                  <option value="termine">Terminé</option>
                  <option value="annule">Annulé</option>
                </select>
              </div>
            </div>
            <div class="form-field">
              <label>Commentaires</label>
              <textarea v-model="form.commentaires" class="form-textarea" rows="3" placeholder="Commentaires..." />
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-cancel" @click="showModal = false">Annuler</button>
            <button class="btn-save" :disabled="saving" @click="save">{{ saving ? 'Création...' : 'Créer' }}</button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<style scoped>
.performance-page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-heading { display: flex; align-items: flex-start; justify-content: space-between; }
.heading-icon { width: 42px; height: 42px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; background: var(--primary-surface); color: var(--primary); margin-bottom: 0.5rem; }
.page-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 1.6rem; font-weight: 400; color: var(--gray-900); margin: 0; letter-spacing: -0.01em; }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.2rem; }
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
@media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 540px) { .stats-grid { grid-template-columns: 1fr; } }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
.empty-icon { color: var(--gray-300); margin-bottom: 0.75rem; }
.empty-title { font-size: 1.05rem; font-weight: 600; color: var(--gray-700); margin: 0 0 0.25rem; }
.empty-desc { font-size: 0.88rem; color: var(--gray-400); margin: 0; max-width: 320px; }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
thead th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-500); border-bottom: 2px solid var(--gray-100); white-space: nowrap; }
tbody td { padding: 0.8rem 1rem; border-bottom: 1px solid var(--gray-50); color: var(--gray-800); }
tbody tr { transition: background var(--transition); }
tbody tr:hover { background: var(--gray-50); }
tbody tr:last-child td { border-bottom: none; }
.employe-name { font-weight: 600; color: var(--gray-900); }
.score-pill { display: inline-flex; align-items: center; justify-content: center; min-width: 38px; padding: 0.15rem 0.6rem; border-radius: var(--radius-sm); font-weight: 700; font-size: 0.82rem; font-family: "Bricolage Grotesque", sans-serif; }
.score-high { background: var(--success-light); color: var(--success); }
.score-mid { background: var(--warning-light); color: var(--warning); }
.score-low { background: var(--danger-light); color: var(--danger); }
.cell-muted { color: var(--gray-500); }
.icon-btn { background: none; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.3rem 0.6rem; cursor: pointer; font-size: 0.78rem; color: var(--gray-500); transition: all var(--transition); font-family: inherit; }
.icon-btn:hover { background: var(--primary-surface); color: var(--primary); border-color: var(--primary); }
.icon-btn.danger:hover { background: var(--danger-light); color: var(--danger); border-color: var(--danger); }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 560px; max-width: 95vw; max-height: 90vh; overflow-y: auto; box-shadow: 0 8px 30px rgba(0,0,0,.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--gray-900); }
.modal-close { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 4px; border-radius: var(--radius-md); }
.modal-close:hover { background: var(--gray-50); color: var(--gray-800); }
.modal-body { padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.85rem; }
.form-field label { display: block; font-size: 0.8rem; font-weight: 600; color: var(--gray-700); margin-bottom: 0.25rem; }
.form-input, .form-select, .form-textarea { width: 100%; padding: 0.5rem 0.75rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: inherit; color: var(--text-primary); background: var(--surface-input); transition: border-color var(--transition); box-sizing: border-box; }
.form-input:focus, .form-select:focus, .form-textarea:focus { outline: none; border-color: var(--primary); }
.form-textarea { resize: vertical; }
.form-row { display: flex; gap: 0.75rem; }
.flex-1 { flex: 1; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.5rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-light); }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.88rem; color: var(--text-secondary); font-family: inherit; }
.btn-cancel:hover { background: var(--gray-50); }
.btn-save { padding: 0.5rem 1.25rem; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.88rem; font-family: inherit; }
.btn-save:hover { opacity: 0.9; }
</style>
