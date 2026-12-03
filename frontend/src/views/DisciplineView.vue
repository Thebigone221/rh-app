<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Scale, Plus, Edit3, Trash2, X } from '@lucide/vue'

const auth = useAuthStore()

interface DossierDiscipline {
  id: number
  employe_id: number
  employe: { id: number; full_name: string; avatar_url?: string } | null
  type: string
  motif: string
  sanction: string | null
  date: string
  statut: string
  cree_par: number
  createur: { id: number; name: string } | null
}

interface EmployeOption {
  id: number
  full_name: string
}

interface EmployeSource {
  id: number
  full_name?: string
  name?: string
}

const dossiers = ref<DossierDiscipline[]>([])
const employes = ref<EmployeOption[]>([])
const loading = ref(true)
const search = ref('')
const filterType = ref('')
const filterStatut = ref('')
const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)

const form = ref({
  employe_id: null as number | null,
  type: 'avertissement',
  motif: '',
  sanction: '',
  date: '',
  statut: 'ouverte',
})

const typeLabels: Record<string, string> = {
  avertissement: 'Avertissement',
  sanction: 'Sanction',
  blame: 'Blâme',
  suspension: 'Suspension',
}

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger'> = {
  ouverte: 'warning',
  cloturee: 'success',
}

const statutLabels: Record<string, string> = {
  ouverte: 'Ouverte',
  cloturee: 'Clôturée',
}

const typeOptions = [
  { value: 'avertissement', label: 'Avertissement' },
  { value: 'sanction', label: 'Sanction' },
  { value: 'blame', label: 'Blâme' },
  { value: 'suspension', label: 'Suspension' },
]

const filtered = computed(() => {
  return dossiers.value.filter(d => {
    const matchSearch = !search.value ||
      d.employe?.full_name?.toLowerCase().includes(search.value.toLowerCase()) ||
      d.motif?.toLowerCase().includes(search.value.toLowerCase())
    const matchType = !filterType.value || d.type === filterType.value
    const matchStatut = !filterStatut.value || d.statut === filterStatut.value
    return matchSearch && matchType && matchStatut
  })
})

const totalOuvertes = computed(() => dossiers.value.filter(d => d.statut === 'ouverte').length)
const totalCloturees = computed(() => dossiers.value.filter(d => d.statut === 'cloturee').length)

const canManage = auth.hasAnyRole(['Admin', 'RH'])

onMounted(() => fetch())

async function fetch() {
  loading.value = true
  try {
    const [resD, resE] = await Promise.all([
      api.get('/discipline'),
      api.get('/employes?per_page=999'),
    ])
    dossiers.value = resD.data.data || resD.data
    employes.value = (resE.data.data || resE.data || []).map((e: EmployeSource) => ({ id: e.id, full_name: e.full_name || e.name }))
  } catch {
    dossiers.value = []
    employes.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.value = { employe_id: null, type: 'avertissement', motif: '', sanction: '', date: '', statut: 'ouverte' }
  showModal.value = true
}

function openEdit(d: DossierDiscipline) {
  editingId.value = d.id
  form.value = {
    employe_id: d.employe_id,
    type: d.type,
    motif: d.motif,
    sanction: d.sanction || '',
    date: d.date.substring(0, 10),
    statut: d.statut,
  }
  showModal.value = true
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.sanction) payload.sanction = undefined
    if (editingId.value) {
      await api.put(`/discipline/${editingId.value}`, payload)
    } else {
      await api.post('/discipline', payload)
    }
    showModal.value = false
    await fetch()
  } catch { /* noop */ } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce dossier disciplinaire ?')) return
  try {
    await api.delete(`/discipline/${id}`)
    dossiers.value = dossiers.value.filter(d => d.id !== id)
  } catch { /* noop */ }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })
}
</script>

<template>
  <div class="discipline-page">
    <div class="page-heading">
      <div>
        <div class="page-title-row">
          <Scale :size="22" class="page-icon" />
          <h2 class="page-title">Discipline</h2>
        </div>
        <p class="page-subtitle">Gestion disciplinaire · {{ dossiers.length }} dossier(s)</p>
      </div>
      <BaseButton v-if="canManage" variant="primary" @click="openCreate">
        <Plus :size="16" /> Nouveau dossier
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <div class="summary-strip">
        <div class="summary-item">
          <span class="summary-dot warning" />
          <span class="summary-label">{{ totalOuvertes }} ouverte(s)</span>
        </div>
        <div class="summary-item">
          <span class="summary-dot success" />
          <span class="summary-label">{{ totalCloturees }} clôturée(s)</span>
        </div>
      </div>

      <BaseCard>
        <div class="toolbar">
          <input v-model="search" type="text" class="search-input" placeholder="Rechercher un employé ou motif..." />
          <div class="filters">
            <select v-model="filterType" class="filter-select">
              <option value="">Tous les types</option>
              <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
            </select>
            <select v-model="filterStatut" class="filter-select">
              <option value="">Tous les statuts</option>
              <option value="ouverte">Ouverte</option>
              <option value="cloturee">Clôturée</option>
            </select>
          </div>
        </div>
      </BaseCard>

      <BaseCard>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Employé</th>
                <th>Type</th>
                <th>Motif</th>
                <th>Date</th>
                <th>Statut</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="d in filtered" :key="d.id">
                <td>
                  <div class="employe-cell">
                    <div class="employe-avatar">
                      <img v-if="d.employe?.avatar_url" :src="d.employe.avatar_url" :alt="d.employe?.full_name" class="employe-avatar-img" />
                      <span v-else>{{ d.employe?.full_name?.[0] || '?' }}</span>
                    </div>
                    <div>
                      <span class="employe-name">{{ d.employe?.full_name || '-' }}</span>
                    </div>
                  </div>
                </td>
                <td>
                  <BaseBadge :variant="d.type === 'sanction' ? 'danger' : d.type === 'blame' ? 'warning' : 'info'">
                    {{ typeLabels[d.type] || d.type }}
                  </BaseBadge>
                </td>
                <td><span class="motif-text">{{ d.motif }}</span></td>
                <td><span class="date-text">{{ formatDate(d.date) }}</span></td>
                <td>
                  <BaseBadge :variant="statutColors[d.statut] || 'default'">
                    {{ statutLabels[d.statut] || d.statut }}
                  </BaseBadge>
                </td>
                <td>
                  <div class="action-btns">
                    <button v-if="canManage" class="icon-btn" title="Modifier" @click="openEdit(d)"><Edit3 :size="14" /></button>
                    <button v-if="canManage" class="icon-btn danger" title="Supprimer" @click="remove(d.id)"><Trash2 :size="14" /></button>
                  </div>
                </td>
              </tr>
              <tr v-if="filtered.length === 0">
                <td colspan="6" class="empty-row">Aucun dossier disciplinaire</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </template>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-container">
          <div class="modal-header">
            <h3>{{ editingId ? 'Modifier' : 'Nouveau' }} dossier disciplinaire</h3>
            <button class="icon-btn" @click="showModal = false"><X :size="18" /></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Employé</label>
            <select v-model="form.employe_id" class="form-select">
              <option :value="null" disabled>Sélectionner un employé</option>
              <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
            </select>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Type</label>
                <select v-model="form.type" class="form-select">
                  <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Date</label>
                <input v-model="form.date" type="date" class="form-input" />
              </div>
            </div>

            <label class="form-label">Motif</label>
            <textarea v-model="form.motif" class="form-textarea" rows="3" placeholder="Motif..." />

            <label class="form-label">Sanction (optionnelle)</label>
            <textarea v-model="form.sanction" class="form-textarea" rows="2" placeholder="Sanction..." />

            <label class="form-label">Statut</label>
            <select v-model="form.statut" class="form-select">
              <option value="ouverte">Ouverte</option>
              <option value="cloturee">Clôturée</option>
            </select>
          </div>
          <div class="modal-footer">
            <BaseButton variant="secondary" @click="showModal = false">Annuler</BaseButton>
            <BaseButton variant="primary" :disabled="saving" @click="save">{{ saving ? 'Enregistrement...' : (editingId ? 'Enregistrer' : 'Créer') }}</BaseButton>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<style scoped>
.discipline-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.page-icon { color: var(--primary); }
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  margin: 0;
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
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
.summary-strip {
  display: flex;
  gap: 1.25rem;
  padding: 0.5rem 0;
}
.summary-item {
  display: flex;
  align-items: center;
  gap: 0.4rem;
}
.summary-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.summary-dot.warning { background: var(--warning); }
.summary-dot.success { background: var(--success); }
.summary-label {
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--gray-600);
}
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
  font-size: 0.88rem;
  font-family: inherit;
  background: var(--surface-input);
  color: var(--text-primary);
  transition: border-color var(--transition);
}
.search-input:focus {
  outline: none;
  border-color: var(--primary);
}
.filters { display: flex; gap: 0.5rem; }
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
.employe-cell {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}
.employe-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: var(--primary-surface);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.8rem;
  flex-shrink: 0;
  overflow: hidden;
}
.employe-avatar-img { width: 100%; height: 100%; object-fit: cover; }
.employe-name {
  display: block;
  font-weight: 600;
  font-size: 0.88rem;
  color: var(--gray-900);
}
.motif-text {
  color: var(--gray-700);
  max-width: 220px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.date-text {
  font-size: 0.82rem;
  color: var(--gray-500);
  white-space: nowrap;
}
.action-btns {
  display: flex;
  gap: 0.3rem;
}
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
.icon-btn:hover {
  background: var(--primary-surface);
  color: var(--primary);
  border-color: var(--primary);
}
.icon-btn.danger:hover {
  background: var(--danger-light);
  color: var(--danger);
  border-color: var(--danger);
}
.empty-row {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
}
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.modal-container {
  background: var(--background-card);
  border-radius: var(--radius-md);
  width: 520px;
  max-width: 95vw;
  max-height: 90vh;
  overflow-y: auto;
  padding: 1.5rem;
  box-shadow: 0 20px 60px rgba(0,0,0,.15);
}
.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.25rem;
}
.modal-header h3 {
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
}
.modal-body {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}
.form-label {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--gray-700);
  margin-bottom: 0.15rem;
}
.form-input, .form-select, .form-textarea {
  width: 100%;
  padding: 0.55rem 0.75rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.88rem;
  font-family: inherit;
  color: var(--text-primary);
  background: var(--surface-input);
  transition: border-color var(--transition);
  box-sizing: border-box;
}
.form-input:focus, .form-select:focus, .form-textarea:focus {
  outline: none;
  border-color: var(--primary);
}
.form-textarea { resize: vertical; }
.form-row {
  display: flex;
  gap: 0.75rem;
}
.form-group { flex: 1; }
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px solid var(--gray-100);
}
</style>
