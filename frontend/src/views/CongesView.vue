<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Trash2 } from '@lucide/vue'

const auth = useAuthStore()

interface Conge {
  id: number
  employe_id: number
  employe: { id: number; full_name: string; avatar_url?: string } | null
  type: string
  date_debut: string
  date_fin: string
  duree: number
  statut: string
  motif: string | null
}

interface EmployeOption {
  id: number
  full_name: string
  matricule: string
  avatar_url?: string
}

interface EmployeSource {
  id: number
  full_name?: string
  name?: string
  matricule?: string
}

const conges = ref<Conge[]>([])
const employes = ref<EmployeOption[]>([])
const loading = ref(true)
const currentPage = ref(1)
const lastPage = ref(1)
const search = ref('')
const filterStatut = ref('')
const filterType = ref('')
const selectedEmployeId = ref<number | null>(null)
const processingId = ref<number | null>(null)

const balance = ref<null | {
  solde_annuel: number
  solde_exceptionnel: number
  jours_acquis: number
  jours_pris: number
  jours_reportes: number
  bonus_anciennete: number
  enfant_a_charge: number
}>(null)

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const isEmploye = auth.hasRole('Employe')
const form = ref({
  employe_id: null as number | null,
  type: 'annuel' as string,
  date_debut: '',
  date_fin: '',
  motif: '',
})

const dureeCalculee = computed(() => {
  if (!form.value.date_debut || !form.value.date_fin) return 0
  const d = new Date(form.value.date_debut)
  const f = new Date(form.value.date_fin)
  return Math.max(0, Math.round((f.getTime() - d.getTime()) / (1000 * 60 * 60 * 24)) + 1)
})

const soldeSuffisant = computed(() => {
  if (!balance.value || dureeCalculee.value === 0) return true
  if (form.value.type === 'exceptionnel') return dureeCalculee.value <= balance.value.solde_exceptionnel
  if (form.value.type === 'annuel') return dureeCalculee.value <= balance.value.solde_annuel
  return true
})

const statutTabs = [
  { value: '', label: 'Toutes' },
  { value: 'en_attente', label: 'En attente' },
  { value: 'approuve', label: 'Approuvées' },
  { value: 'refuse', label: 'Refusées' },
]

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info' | 'secondary'> = {
  en_attente: 'warning',
  approuve: 'success',
  refuse: 'danger',
}

const typeOptions = [
  { value: '', label: 'Tous les types' },
  { value: 'annuel', label: 'Annuel' },
  { value: 'maladie', label: 'Maladie' },
  { value: 'maternite', label: 'Maternité' },
  { value: 'exceptionnel', label: 'Exceptionnel' },
  { value: 'sans_solde', label: 'Sans solde' },
]

const canValidate = auth.hasAnyRole(['Admin', 'RH', 'Manager'])
const canManage = auth.hasAnyRole(['Admin', 'RH'])

onMounted(async () => {
  await Promise.all([fetchConges(), fetchBalance()])
  if (canManage) fetchEmployes()
})

async function fetchEmployes() {
  try {
    const res = await api.get('/employes?per_page=999')
    employes.value = (res.data.data || res.data || []).map((e: EmployeSource) => ({
      id: e.id,
      full_name: e.full_name || e.name,
      matricule: e.matricule || '',
    }))
  } catch { employes.value = [] }
}

async function fetchConges() {
  loading.value = true
  try {
    const params: Record<string, string | number> = { page: currentPage.value, per_page: 15 }
    if (filterStatut.value) params.statut = filterStatut.value
    if (filterType.value) params.type = filterType.value
    if (selectedEmployeId.value) params.employe_id = selectedEmployeId.value
    if (search.value) params.q = search.value
    const res = await api.get('/conges', { params })
    conges.value = res.data.data || []
    currentPage.value = res.data.current_page || 1
    lastPage.value = res.data.last_page || 1
  } catch {
    conges.value = []
  } finally {
    loading.value = false
  }
}

async function fetchBalance() {
  try {
    const params: Record<string, string | number> = {}
    if (selectedEmployeId.value && canManage) params.employe_id = selectedEmployeId.value
    const res = await api.get('/conges/balance', { params })
    balance.value = res.data
  } catch {
    balance.value = null
  }
}

async function onFilterChange() {
  currentPage.value = 1
  await Promise.all([fetchConges(), fetchBalance()])
}

async function onEmployeChange() {
  currentPage.value = 1
  await Promise.all([fetchConges(), fetchBalance()])
}

function goPage(page: number) {
  currentPage.value = page
  fetchConges()
}

async function updateStatus(id: number, statut: string) {
  if (processingId.value === id) return
  processingId.value = id
  try {
    await api.put(`/conges/${id}/status`, { statut })
    const conge = conges.value.find(c => c.id === id)
    if (conge) conge.statut = statut
  } catch { /* noop */ } finally {
    processingId.value = null
  }
}

async function remove(id: number) {
  if (processingId.value === id) return
  if (!confirm('Supprimer cette demande de congé ?')) return
  processingId.value = id
  try {
    await api.delete(`/conges/${id}`)
    conges.value = conges.value.filter(c => c.id !== id)
  } catch { /* noop */ } finally {
    processingId.value = null
  }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}

async function loadEmployes() {
  try {
    const res = await api.get('/employes', { params: { per_page: 100 } })
    employes.value = res.data.data || []
    if (isEmploye && employes.value.length === 1 && employes.value[0]) {
      form.value.employe_id = employes.value[0].id
    }
  } catch { /* noop */ }
}

function openModal() {
  form.value = { employe_id: null, type: 'annuel', date_debut: '', date_fin: '', motif: '' }
  modalError.value = ''
  if (isEmploye) {
    if (employes.value.length === 1 && employes.value[0]) form.value.employe_id = employes.value[0].id
  } else if (canManage) {
    loadEmployes()
  }
  showModal.value = true
}

async function submitConge() {
  modalError.value = ''
  if (!form.value.employe_id || !form.value.date_debut || !form.value.date_fin) {
    modalError.value = 'Tous les champs obligatoires doivent être remplis.'
    return
  }
  saving.value = true
  try {
    await api.post('/conges', form.value)
    showModal.value = false
    await fetchConges()
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    modalError.value = err.response?.data?.message || "Erreur lors de la création du congé"
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="conges-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Gestion des Congés</h2>
        <p class="page-subtitle">{{ conges.length }} demande(s) sur cette page</p>
      </div>
      <BaseButton variant="primary" @click="openModal()">
        + Nouvelle demande
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <div v-if="balance" class="balance-bar">
        <div class="balance-item">
          <span class="balance-label">Solde annuel</span>
          <span class="balance-value">{{ balance.solde_annuel }}j</span>
        </div>
        <div class="balance-item">
          <span class="balance-label">Exceptionnel</span>
          <span class="balance-value">{{ balance.solde_exceptionnel }}j</span>
        </div>
        <div class="balance-item">
          <span class="balance-label">Acquis</span>
          <span class="balance-value">{{ balance.jours_acquis }}j</span>
        </div>
        <div class="balance-item">
          <span class="balance-label">Pris</span>
          <span class="balance-value">{{ balance.jours_pris }}j</span>
        </div>
        <div class="balance-item" v-if="balance.bonus_anciennete">
          <span class="balance-label">Bonus anc.</span>
          <span class="balance-value">{{ balance.bonus_anciennete }}j</span>
        </div>
        <div class="balance-item" v-if="balance.enfant_a_charge">
          <span class="balance-label">Enfants</span>
          <span class="balance-value">{{ balance.enfant_a_charge }}</span>
        </div>
      </div>

      <div class="statut-tabs">
        <button
          v-for="tab in statutTabs"
          :key="tab.value"
          :class="['tab-btn', { active: filterStatut === tab.value }]"
          @click="filterStatut = tab.value; onFilterChange()"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="toolbar">
        <input
          v-model="search"
          type="text"
          class="search-input"
          placeholder="Rechercher par employé..."
          @change="onFilterChange"
        />
        <select v-model="filterType" class="filter-select" @change="onFilterChange">
          <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
        <select v-if="canManage" v-model="selectedEmployeId" class="filter-select" @change="onEmployeChange">
          <option :value="null">Tous les employés</option>
          <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
        </select>
      </div>

      <BaseCard>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Employé</th>
                <th>Type</th>
                <th>Début</th>
                <th>Fin</th>
                <th>Durée</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in conges" :key="c.id">
                <td>
                  <div class="employee-cell">
                    <img v-if="c.employe?.avatar_url" :src="c.employe.avatar_url" :alt="c.employe?.full_name" class="employee-avatar" />
                    <div v-else class="employee-avatar employee-avatar--placeholder">
                      {{ c.employe?.full_name?.split(' ').map((w: string) => w[0]).slice(0, 2).join('') }}
                    </div>
                    <strong>{{ c.employe?.full_name || '-' }}</strong>
                  </div>
                </td>
                <td>{{ typeOptions.find(o => o.value === c.type)?.label || c.type }}</td>
                <td>{{ formatDate(c.date_debut) }}</td>
                <td>{{ formatDate(c.date_fin) }}</td>
                <td><span class="duree">{{ c.duree }}j</span></td>
                <td>
                  <BaseBadge :variant="statutColors[c.statut] || 'default'">
                    {{ c.statut === 'en_attente' ? 'En attente' : c.statut === 'approuve' ? 'Approuvé' : 'Refusé' }}
                  </BaseBadge>
                </td>
                <td>
                  <div class="action-cell">
                    <div v-if="c.statut === 'en_attente' && canValidate" class="action-btns">
                      <BaseButton variant="success" size="sm" :disabled="processingId === c.id" @click="updateStatus(c.id, 'approuve')">
                        {{ processingId === c.id ? '...' : 'Approuver' }}
                      </BaseButton>
                      <BaseButton variant="danger" size="sm" :disabled="processingId === c.id" @click="updateStatus(c.id, 'refuse')">
                        {{ processingId === c.id ? '...' : 'Refuser' }}
                      </BaseButton>
                    </div>
                    <button v-if="canManage" class="icon-btn danger" :disabled="processingId === c.id" title="Supprimer" @click="remove(c.id)">
                      <Trash2 :size="14" />
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="conges.length === 0">
                <td colspan="7" class="empty-row">Aucune demande de congé</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>

      <div v-if="lastPage > 1" class="pagination">
        <button :disabled="currentPage <= 1" class="page-btn" @click="goPage(currentPage - 1)">Précédent</button>
        <span class="page-info">Page {{ currentPage }} / {{ lastPage }}</span>
        <button :disabled="currentPage >= lastPage" class="page-btn" @click="goPage(currentPage + 1)">Suivant</button>
      </div>
    </template>

    <!-- Modal nouvelle demande -->
    <BaseModal :show="showModal" @close="showModal = false" title="Nouvelle demande de congé">
      <div class="modal-body">
        <div v-if="balance" class="balance-bar modal-balance">
          <div class="balance-item">
            <span class="balance-label">Annuel</span>
            <span class="balance-value">{{ balance.solde_annuel }}j</span>
          </div>
          <div class="balance-item">
            <span class="balance-label">Exceptionnel</span>
            <span class="balance-value">{{ balance.solde_exceptionnel }}j</span>
          </div>
          <div class="balance-item">
            <span class="balance-label">Acquis</span>
            <span class="balance-value">{{ balance.jours_acquis }}j</span>
          </div>
          <div class="balance-item">
            <span class="balance-label">Pris</span>
            <span class="balance-value">{{ balance.jours_pris }}j</span>
          </div>
        </div>

        <form @submit.prevent="submitConge" class="modal-form">
          <div class="form-group">
            <label>Employé *</label>
            <select v-model="form.employe_id" required :disabled="isEmploye">
              <option :value="null" disabled>Sélectionner un employé</option>
              <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} - {{ e.matricule }}</option>
            </select>
          </div>
          <div class="form-group">
            <label>Type de congé *</label>
            <select v-model="form.type" required>
              <option value="annuel">Annuel</option>
              <option value="maladie">Maladie</option>
              <option value="maternite">Maternité</option>
              <option value="exceptionnel">Exceptionnel</option>
              <option value="sans_solde">Sans solde</option>
            </select>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Date de début *</label>
              <input v-model="form.date_debut" type="date" required />
            </div>
            <div class="form-group">
              <label>Date de fin *</label>
              <input v-model="form.date_fin" type="date" required />
            </div>
          </div>
          <div v-if="dureeCalculee > 0" class="duree-badge">
            Durée : <strong>{{ dureeCalculee }} jour(s)</strong>
            <span v-if="!soldeSuffisant" class="solde-insuffisant"> - Solde insuffisant !</span>
          </div>
          <div class="form-group">
            <label>Motif</label>
            <textarea v-model="form.motif" rows="3" placeholder="Raison de la demande..."></textarea>
          </div>
          <p v-if="modalError" class="error">{{ modalError }}</p>
          <div class="modal-actions">
            <BaseButton variant="ghost" @click="showModal = false" :disabled="saving">Annuler</BaseButton>
            <BaseButton variant="primary" type="submit" :disabled="saving">
              {{ saving ? 'Envoi...' : 'Soumettre la demande' }}
            </BaseButton>
          </div>
        </form>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.conges-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
  margin-bottom: 0;
}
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
@keyframes spin { to { transform: rotate(360deg); } }
.balance-bar {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.balance-item {
  background: var(--primary-surface);
  padding: 0.5rem 1rem;
  border-radius: var(--radius-md);
  text-align: center;
  flex: 1;
  min-width: 90px;
}
.balance-label {
  display: block;
  font-size: 0.7rem;
  color: var(--primary);
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.balance-value {
  display: block;
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--primary-dark);
}
.statut-tabs {
  display: flex;
  gap: 0.25rem;
  background: var(--gray-100);
  border-radius: var(--radius-md);
  padding: 0.2rem;
  width: fit-content;
}
.tab-btn {
  padding: 0.4rem 1rem;
  border: none;
  border-radius: var(--radius-md);
  background: transparent;
  font-size: 0.82rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.15s;
}
.tab-btn.active {
  background: var(--background-card);
  color: var(--primary);
  font-weight: 600;
  box-shadow: 0 1px 3px rgba(0,0,0,.08);
}
.tab-btn:hover:not(.active) { color: var(--gray-900); }
.toolbar {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.search-input {
  flex: 1;
  padding: 0.55rem 0.85rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  background: var(--surface-input);
  color: var(--text-primary);
  font-size: 0.88rem;
  font-family: inherit;
  transition: border-color var(--transition);
}
.search-input:focus {
  outline: none;
  border-color: var(--primary);
}
.filter-select {
  padding: 0.5rem 0.7rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.82rem;
  font-family: inherit;
  color: var(--gray-700);
  background: var(--surface-input);
  cursor: pointer;
}
.filter-select:focus {
  outline: none;
  border-color: var(--primary);
}
.table-wrapper { overflow-x: auto; }
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}
thead th {
  padding: 0.75rem 1rem;
  text-align: left;
  font-weight: 600;
  font-size: 0.78rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  border-bottom: 2px solid var(--gray-100);
  white-space: nowrap;
}
tbody td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--gray-50);
  color: var(--gray-800);
}
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: var(--gray-50); }
tbody tr:last-child td { border-bottom: none; }
.duree {
  font-weight: 600;
  font-family: monospace;
}
.action-cell {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.action-btns {
  display: flex;
  gap: 0.5rem;
}
.text-muted { color: var(--gray-400); }
.employee-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}
.employee-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}
.employee-avatar--placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-surface);
  color: var(--primary);
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
}
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
.icon-btn {
  background: none;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  padding: 0.35rem;
  cursor: pointer;
  color: var(--gray-500);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all var(--transition);
}
.icon-btn:hover { background: var(--primary-surface); color: var(--primary); border-color: var(--primary); }
.icon-btn.danger:hover { background: var(--danger-light); color: var(--danger); border-color: var(--danger); }
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 1rem;
  padding: 1rem 0;
}
.page-btn {
  padding: 0.4rem 1rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  background: var(--background-card);
  font-size: 0.82rem;
  font-weight: 500;
  color: var(--gray-700);
  cursor: pointer;
  transition: all var(--transition);
}
.page-btn:hover:not(:disabled) {
  border-color: var(--primary);
  color: var(--primary);
}
.page-btn:disabled { opacity: 0.4; cursor: default; }
.page-info { font-size: 0.82rem; color: var(--gray-500); }

.modal-body { min-width: 500px; }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.modal-form .form-group { margin-bottom: 0; }
.modal-form label { display: block; font-size: 0.85rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form input, .modal-form select, .modal-form textarea { width: 100%; padding: 0.55rem 0.75rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: inherit; transition: border-color var(--transition); box-sizing: border-box; }
.modal-form input:focus, .modal-form select:focus, .modal-form textarea:focus { outline: none; border-color: var(--primary); }
.modal-form select:disabled { background: var(--gray-50); cursor: not-allowed; }
.modal-form .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-actions { display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 0.5rem; }
.modal-balance { margin-bottom: 1rem; }
.duree-badge { background: var(--gray-50); padding: 0.4rem 0.8rem; border-radius: var(--radius-md); font-size: 0.88rem; }
.solde-insuffisant { color: var(--danger); font-weight: 600; }
.error { color: var(--danger); text-align: center; font-size: 0.88rem; }
</style>
