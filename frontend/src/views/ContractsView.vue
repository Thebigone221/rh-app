<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Edit3, Trash2 } from '@lucide/vue'

interface Contrat {
  id: number
  employe?: { id: number; full_name: string; avatar_url?: string } | null
  type: string
  date_debut: string
  date_fin: string | null
  salaire: number | string | null
  statut: string
}

interface EmployeSource {
  id: number
  full_name: string
}

const contrats = ref<Contrat[]>([])
const loading = ref(true)
const filterStatut = ref<string>('')
const showForm = ref(false)
const editing = ref<Contrat | null>(null)
const form = ref({
  employe_id: '' as string | number,
  type: '',
  date_debut: '',
  date_fin: '',
  salaire: '',
  statut: 'en_cours',
})
const saving = ref(false)

const employes = ref<{ id: number; full_name: string }[]>([])
const typesContrat = ref<{ id: number; code: string; libelle: string }[]>([])

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  en_cours: 'success',
  expire: 'danger',
  a_renouveler: 'warning',
  termine: 'default',
}

const statutLabels: Record<string, string> = {
  en_cours: 'En cours',
  expire: 'Expiré',
  a_renouveler: 'À renouveler',
  termine: 'Terminé',
}

const filteredContrats = computed(() => {
  if (!filterStatut.value) return contrats.value
  return contrats.value.filter(c => c.statut === filterStatut.value)
})

async function fetchContrats() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (filterStatut.value) params.statut = filterStatut.value
    const res = await api.get('/contrats', { params })
    contrats.value = res.data.data ?? res.data
  } catch {
    contrats.value = []
  } finally {
    loading.value = false
  }
}

async function fetchFormData() {
  try {
    const [empRes, typeRes] = await Promise.allSettled([
      api.get('/employes'),
      api.get('/referentiels/types-contrat'),
    ])
    if (empRes.status === 'fulfilled') {
      employes.value = (empRes.value.data.data ?? empRes.value.data).map((e: EmployeSource) => ({
        id: e.id,
        full_name: e.full_name,
      }))
    }
    if (typeRes.status === 'fulfilled') {
      typesContrat.value = typeRes.value.data.data ?? typeRes.value.data
    }
  } catch { /* noop */ }
}

function openCreate() {
  editing.value = null
  form.value = {
    employe_id: '',
    type: '',
    date_debut: '',
    date_fin: '',
    salaire: '',
    statut: 'en_cours',
  }
  showForm.value = true
}

function openEdit(c: Contrat) {
  editing.value = c
  form.value = {
    employe_id: c.employe?.id ?? '',
    type: c.type,
    date_debut: c.date_debut,
    date_fin: c.date_fin || '',
    salaire: c.salaire != null ? String(c.salaire) : '',
    statut: c.statut,
  }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (payload.employe_id === '') payload.employe_id = null
    if (payload.date_fin === '') payload.date_fin = null
    if (payload.salaire === '') payload.salaire = null
    if (editing.value) {
      await api.put(`/contrats/${editing.value.id}`, payload)
    } else {
      await api.post('/contrats', payload)
    }
    showForm.value = false
    await fetchContrats()
  } catch { /* noop */ }
  finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce contrat ?')) return
  try {
    await api.delete(`/contrats/${id}`)
    await fetchContrats()
  } catch { /* noop */ }
}

function formatSalaire(val: number | string | null) {
  if (val == null) return null
  const num = typeof val === 'string' ? parseFloat(val) : val
  if (isNaN(num)) return null
  return num.toLocaleString('fr-FR') + ' FCFA'
}

onMounted(() => {
  fetchContrats()
  fetchFormData()
})
</script>

<template>
  <div class="contrats-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Contrats</h2>
        <p class="page-subtitle">Gestion des contrats</p>
      </div>
      <BaseButton variant="primary" @click="openCreate">
        <Plus :size="16" /> Nouveau contrat
      </BaseButton>
    </div>

    <div class="filter-bar">
      <div class="filter-pills">
        <button class="pill" :class="{ active: filterStatut === '' }" @click="filterStatut = ''; fetchContrats()">Tous</button>
        <button class="pill pill-success" :class="{ active: filterStatut === 'en_cours' }" @click="filterStatut = 'en_cours'; fetchContrats()">En cours</button>
        <button class="pill pill-warning" :class="{ active: filterStatut === 'a_renouveler' }" @click="filterStatut = 'a_renouveler'; fetchContrats()">À renouveler</button>
        <button class="pill pill-danger" :class="{ active: filterStatut === 'expire' }" @click="filterStatut = 'expire'; fetchContrats()">Expiré</button>
        <button class="pill" :class="{ active: filterStatut === 'termine' }" @click="filterStatut = 'termine'; fetchContrats()">Terminé</button>
      </div>
    </div>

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
              <th>Type</th>
              <th>Date début</th>
              <th>Date fin</th>
              <th>Salaire</th>
              <th>Statut</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in filteredContrats" :key="c.id">
              <td>
                <div class="employee-cell">
                  <img v-if="c.employe?.avatar_url" :src="c.employe.avatar_url" :alt="c.employe?.full_name" class="employee-avatar" />
                  <div v-else class="employee-avatar employee-avatar--placeholder">
                    {{ c.employe?.full_name?.split(' ').map((w: string) => w[0]).slice(0, 2).join('') }}
                  </div>
                  <strong>{{ c.employe?.full_name || '-' }}</strong>
                </div>
              </td>
              <td><span class="type-tag">{{ c.type }}</span></td>
              <td>{{ c.date_debut }}</td>
              <td><span :class="{ 'text-muted': !c.date_fin }">{{ c.date_fin || '-' }}</span></td>
              <td class="salaire-cell">{{ formatSalaire(c.salaire) || '-' }}</td>
              <td>
                <BaseBadge :variant="statutColors[c.statut] || 'default'">
                  {{ statutLabels[c.statut] || c.statut }}
                </BaseBadge>
              </td>
              <td class="td-actions">
                <button class="btn-action btn-edit" @click="openEdit(c)">
                  <Edit3 :size="13" /> Modifier
                </button>
                <button class="btn-action btn-delete" @click="remove(c.id)">
                  <Trash2 :size="13" /> Supprimer
                </button>
              </td>
            </tr>
            <tr v-if="filteredContrats.length === 0">
              <td colspan="7" class="empty-row">Aucun contrat trouvé</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <BaseModal :show="showForm" :title="editing ? 'Modifier le contrat' : 'Nouveau contrat'" size="lg" @close="showForm = false">
      <div class="form-grid">
        <div class="field-group">
          <label class="input-label">Employé <span class="required">*</span></label>
          <select v-model="form.employe_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Type de contrat <span class="required">*</span></label>
          <select v-model="form.type" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="t in typesContrat" :key="t.code" :value="t.code">{{ t.libelle }}</option>
          </select>
        </div>
        <BaseInput v-model="form.date_debut" label="Date début" type="date" required />
        <BaseInput v-model="form.date_fin" label="Date fin" type="date" />
        <BaseInput v-model="form.salaire" label="Salaire (FCFA)" type="number" placeholder="Ex: 500000" />
        <div class="field-group">
          <label class="input-label">Statut</label>
          <select v-model="form.statut" class="base-select">
            <option value="en_cours">En cours</option>
            <option value="a_renouveler">À renouveler</option>
            <option value="expire">Expiré</option>
            <option value="termine">Terminé</option>
          </select>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.employe_id || !form.type || !form.date_debut">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.contrats-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.filter-bar { display: flex; align-items: center; }
.filter-pills { display: flex; gap: 0.35rem; flex-wrap: wrap; }
.pill { padding: 0.4rem 0.9rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.8rem; font-weight: 600; color: var(--gray-600); background: white; cursor: pointer; transition: all 0.15s; font-family: "Bricolage Grotesque", sans-serif; }
.pill:hover { border-color: var(--gray-300); background: var(--gray-50); }
.pill.active { background: var(--gray-900); color: white; border-color: var(--gray-900); }
.pill-success.active { background: var(--success); border-color: var(--success); color: white; }
.pill-warning.active { background: var(--warning); border-color: var(--warning); color: white; }
.pill-danger.active { background: var(--danger); border-color: var(--danger); color: white; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
thead th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-500); border-bottom: 1px solid var(--gray-200); white-space: nowrap; }
tbody td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--gray-50); color: var(--gray-800); }
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: var(--gray-50); }
tbody tr:last-child td { border-bottom: none; }
.type-tag { display: inline-block; font-size: 0.78rem; font-weight: 600; color: var(--info); background: var(--info-light); padding: 0.2rem 0.6rem; border-radius: var(--radius-sm); }
.salaire-cell { font-weight: 700; font-family: "Spline Sans Mono", "Consolas", monospace; color: var(--gray-800); }
.text-muted { color: var(--gray-400); }
.th-actions { width: 180px; text-align: center; }
.td-actions { display: flex; gap: 0.4rem; justify-content: center; }
.btn-action { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.78rem; cursor: pointer; transition: all 0.15s; font-family: inherit; background: white; }
.btn-edit { color: var(--primary); border-color: var(--primary); }
.btn-edit:hover { background: var(--primary); color: white; }
.btn-delete { color: var(--danger); border-color: var(--danger); }
.btn-delete:hover { background: var(--danger); color: white; }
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
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.required { color: var(--danger); }
.base-select { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); transition: border-color 0.15s, box-shadow 0.15s; outline: none; background: var(--surface-input); cursor: pointer; }
.base-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
</style>
