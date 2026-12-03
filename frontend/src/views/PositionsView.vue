<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Edit3, Trash2 } from '@lucide/vue'

interface Position {
  id: number
  intitule: string
  description: string | null
  departement?: { id: number; nom: string } | null
  employes_count?: number
}

interface Departement {
  id: number
  nom: string
}

const positions = ref<Position[]>([])
const departements = ref<Departement[]>([])
const loading = ref(true)
const showForm = ref(false)
const editing = ref<Position | null>(null)
const form = ref({ intitule: '', description: '', departement_id: '' as string | number | null })
const saving = ref(false)

async function fetchPositions() {
  loading.value = true
  try {
    const res = await api.get('/positions')
    positions.value = res.data.data ?? res.data
  } catch {
    positions.value = []
  } finally {
    loading.value = false
  }
}

async function fetchDepartements() {
  try {
    const res = await api.get('/departements')
    departements.value = res.data.data ?? res.data
  } catch { /* noop */ }
}

function openCreate() {
  editing.value = null
  form.value = { intitule: '', description: '', departement_id: '' }
  showForm.value = true
}

function openEdit(p: Position) {
  editing.value = p
  form.value = {
    intitule: p.intitule,
    description: p.description || '',
    departement_id: p.departement?.id ?? '',
  }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    const payload = { ...form.value }
    if (payload.departement_id === '') payload.departement_id = null
    if (editing.value) {
      await api.put(`/positions/${editing.value.id}`, payload)
    } else {
      await api.post('/positions', payload)
    }
    showForm.value = false
    await fetchPositions()
  } catch { /* noop */ }
  finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce poste ?')) return
  try {
    await api.delete(`/positions/${id}`)
    await fetchPositions()
  } catch { /* noop */ }
}

onMounted(() => {
  fetchPositions()
  fetchDepartements()
})
</script>

<template>
  <div class="positions-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Postes</h2>
        <p class="page-subtitle">Gestion des postes</p>
      </div>
      <BaseButton variant="primary" @click="openCreate">
        <Plus :size="16" /> Nouveau poste
      </BaseButton>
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
              <th>Intitulé</th>
              <th>Département</th>
              <th>Description</th>
              <th>Nb employés</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in positions" :key="p.id">
              <td><strong>{{ p.intitule }}</strong></td>
              <td>
                <span v-if="p.departement" class="dept-tag">{{ p.departement.nom }}</span>
                <span v-else class="text-muted">-</span>
              </td>
              <td class="desc-cell">{{ p.description || '-' }}</td>
              <td>
                <span class="count-badge">{{ p.employes_count ?? 0 }}</span>
              </td>
              <td class="td-actions">
                <button class="btn-action btn-edit" @click="openEdit(p)">
                  <Edit3 :size="13" /> Modifier
                </button>
                <button class="btn-action btn-delete" @click="remove(p.id)">
                  <Trash2 :size="13" /> Supprimer
                </button>
              </td>
            </tr>
            <tr v-if="positions.length === 0">
              <td colspan="5" class="empty-row">Aucun poste enregistré</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <BaseModal :show="showForm" :title="editing ? 'Modifier le poste' : 'Nouveau poste'" @close="showForm = false">
      <div class="form-fields">
        <BaseInput
          v-model="form.intitule"
          label="Intitulé"
          placeholder="Ex: Développeur Full Stack"
          required
        />
        <BaseInput
          v-model="form.description"
          label="Description"
          placeholder="Description optionnelle du poste"
        />
        <div class="field-group">
          <label class="input-label">Département</label>
          <select v-model="form.departement_id" class="base-select">
            <option value="">- Aucun département -</option>
            <option v-for="d in departements" :key="d.id" :value="d.id">{{ d.nom }}</option>
          </select>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.intitule">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.positions-page {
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
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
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
.dept-tag {
  display: inline-block;
  font-size: 0.78rem;
  font-weight: 600;
  color: var(--primary);
  background: var(--primary-surface);
  padding: 0.2rem 0.6rem;
  border-radius: var(--radius-sm);
}
.desc-cell {
  max-width: 260px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  color: var(--gray-600);
}
.count-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 28px;
  padding: 0.2rem 0.55rem;
  background: var(--gray-100);
  color: var(--gray-700);
  border-radius: var(--radius-sm);
  font-size: 0.8rem;
  font-weight: 700;
}
.th-actions {
  width: 180px;
  text-align: center;
}
.td-actions {
  display: flex;
  gap: 0.4rem;
  justify-content: center;
}
.btn-action {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.3rem 0.7rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.78rem;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
  background: var(--background-card);
}
.btn-edit {
  color: var(--primary);
  border-color: var(--primary);
}
.btn-edit:hover {
  background: var(--primary);
  color: white;
}
.btn-delete {
  color: var(--danger);
  border-color: var(--danger);
}
.btn-delete:hover {
  background: var(--danger);
  color: white;
}
.empty-row {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
}
.text-muted {
  color: var(--gray-400);
}
.form-fields {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}
.input-label {
  font-size: 0.83rem;
  font-weight: 600;
  color: var(--gray-700);
}
.base-select {
  padding: 0.6rem 0.8rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.88rem;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  transition: border-color 0.15s, box-shadow 0.15s;
  outline: none;
  background: var(--background-card);
}
.base-select:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1);
}
</style>
