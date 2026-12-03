<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Edit3, Trash2 } from '@lucide/vue'

interface Offre {
  id: number
  titre: string
  type_contrat: string
  statut: string
  departement?: { id: number; nom: string }
  date_publication: string
  date_limite: string
  candidats_count?: number
  description?: string
}

const offres = ref<Offre[]>([])
const loading = ref(true)
const showForm = ref(false)
const editing = ref<Offre | null>(null)
const form = ref({
  titre: '',
  description: '',
  type_contrat: '',
  departement_id: '' as string | number,
  date_publication: '',
  date_limite: '',
  statut: 'ouvert',
})
const saving = ref(false)

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info' | 'secondary'> = {
  ouvert: 'success',
  ferme: 'default',
  annule: 'danger',
}

const departements = ref<{ id: number; nom: string }[]>([])

onMounted(async () => {
  try {
    const [offresRes, depRes] = await Promise.all([
      api.get('/offres'),
      api.get('/departements'),
    ])
    offres.value = offresRes.data.data ?? offresRes.data
    departements.value = depRes.data.data ?? depRes.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

function openCreate() {
  editing.value = null
  form.value = { titre: '', description: '', type_contrat: '', departement_id: '', date_publication: '', date_limite: '', statut: 'ouvert' }
  showForm.value = true
}

function openEdit(o: Offre) {
  editing.value = o
  form.value = {
    titre: o.titre,
    description: o.description || '',
    type_contrat: o.type_contrat,
    departement_id: o.departement?.id ?? '',
    date_publication: o.date_publication,
    date_limite: o.date_limite,
    statut: o.statut,
  }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (payload.departement_id === '') payload.departement_id = null
    if (payload.date_limite === '') payload.date_limite = null
    if (editing.value) {
      await api.put(`/offres/${editing.value.id}`, payload)
    } else {
      await api.post('/offres', payload)
    }
    showForm.value = false
    const res = await api.get('/offres')
    offres.value = res.data.data ?? res.data
  } catch (e) {
    console.error(e)
  } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer cette offre ?')) return
  try {
    await api.delete(`/offres/${id}`)
    offres.value = offres.value.filter(o => o.id !== id)
  } catch (e) {
    console.error(e)
  }
}
</script>

<template>
  <div class="recrutement-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Recrutement</h2>
        <p class="page-subtitle">{{ offres.length }} offre(s) d'emploi</p>
      </div>
      <BaseButton variant="primary" @click="openCreate">
        <Plus :size="16" /> Nouvelle offre
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <BaseCard>
        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th>Titre</th>
                <th>Type</th>
                <th>Département</th>
                <th>Publication</th>
                <th>Statut</th>
                <th class="th-actions">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="o in offres" :key="o.id">
                <td><strong>{{ o.titre }}</strong></td>
                <td>{{ o.type_contrat }}</td>
                <td>{{ o.departement?.nom || '-' }}</td>
                <td>{{ o.date_publication || '-' }}</td>
                <td>
                  <BaseBadge :variant="statutColors[o.statut] || 'default'">
                    {{ o.statut }}
                  </BaseBadge>
                </td>
                <td class="td-actions">
                  <button class="btn-action btn-edit" @click="openEdit(o)">
                    <Edit3 :size="13" /> Modifier
                  </button>
                  <button class="btn-action btn-delete" @click="remove(o.id)">
                    <Trash2 :size="13" /> Supprimer
                  </button>
                </td>
              </tr>
              <tr v-if="offres.length === 0">
                <td colspan="6" class="empty-row">Aucune offre d'emploi</td>
              </tr>
            </tbody>
          </table>
        </div>
      </BaseCard>
    </template>

    <BaseModal :show="showForm" :title="editing ? 'Modifier l\'offre' : 'Nouvelle offre'" size="lg" @close="showForm = false">
      <div class="form-grid">
        <BaseInput v-model="form.titre" label="Titre" placeholder="Ex: Développeur Full Stack" required />
        <BaseInput v-model="form.type_contrat" label="Type de contrat" placeholder="Ex: CDI" required />
        <div class="field-group">
          <label class="input-label">Département</label>
          <select v-model="form.departement_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="d in departements" :key="d.id" :value="d.id">{{ d.nom }}</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Statut</label>
          <select v-model="form.statut" class="base-select">
            <option value="ouvert">Ouvert</option>
            <option value="ferme">Fermé</option>
            <option value="annule">Annulé</option>
          </select>
        </div>
        <BaseInput v-model="form.date_publication" label="Date publication" type="date" />
        <BaseInput v-model="form.date_limite" label="Date limite" type="date" />
        <div class="field-group full-width">
          <label class="input-label">Description</label>
          <textarea v-model="form.description" class="base-textarea" rows="3" placeholder="Description du poste"></textarea>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.titre">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.recrutement-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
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
.th-actions { width: 200px; text-align: center; }
.td-actions { display: flex; gap: 0.4rem; justify-content: center; }
.btn-action { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.3rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.78rem; cursor: pointer; transition: all 0.15s; font-family: inherit; background: white; }
.btn-edit { color: var(--primary); border-color: var(--primary); }
.btn-edit:hover { background: var(--primary); color: white; }
.btn-delete { color: var(--danger); border-color: var(--danger); }
.btn-delete:hover { background: var(--danger); color: white; }
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.full-width { grid-column: 1 / -1; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.base-select, .base-textarea { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); transition: border-color 0.15s, box-shadow 0.15s; outline: none; background: var(--surface-input); }
.base-select:focus, .base-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.base-textarea { resize: vertical; min-height: 60px; }
</style>
