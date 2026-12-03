<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

const auth = useAuthStore()
const canManage = computed(() => auth.hasAnyRole(['Admin', 'RH']))

interface Formation {
  id: number
  titre: string
  description: string
  formateur: string | null
  type: string
  date_debut: string
  date_fin: string | null
  duree_heures: number | null
  statut: string
  cout: number | null
  lieu: string | null
  employes: { id: number; pivot: { statut: string } }[]
  employes_count?: number
}

const router = useRouter()
const formations = ref<Formation[]>([])
const loading = ref(true)

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const form = ref({
  titre: '',
  description: '',
  formateur: '',
  type: 'interne',
  date_debut: '',
  date_fin: '',
  duree_heures: null as number | null,
  statut: 'planifiee',
  cout: null as number | null,
  lieu: '',
})

function openModal() {
  form.value = { titre: '', description: '', formateur: '', type: 'interne', date_debut: '', date_fin: '', duree_heures: null, statut: 'planifiee', cout: null, lieu: '' }
  modalError.value = ''
  showModal.value = true
}

async function save() {
  saving.value = true
  modalError.value = ''
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.date_fin) payload.date_fin = null
    await api.post('/formations', payload)
    showModal.value = false
    await load()
  } catch (e: unknown) {
    modalError.value = (e as ApiError).response?.data?.message || "Erreur lors de l'enregistrement"
  } finally {
    saving.value = false
  }
}

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  planifiee: 'info',
  en_cours: 'warning',
  terminee: 'success',
  annulee: 'danger',
}

const typeLabels: Record<string, string> = {
  interne: 'Interne',
  externe: 'Externe',
  en_ligne: 'En ligne',
}

async function load() {
  loading.value = true
  try {
    const res = await api.get('/formations')
    formations.value = res.data.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="formations-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Formations</h2>
        <p class="page-subtitle">{{ formations.length }} formation(s)</p>
      </div>
      <BaseButton v-if="canManage" variant="primary" size="md" @click="openModal()">
        + Nouvelle formation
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
              <th>Titre</th>
              <th>Type</th>
              <th>Formateur</th>
              <th>Début</th>
              <th>Durée</th>
              <th>Participants</th>
              <th>Statut</th>
              <th class="th-actions" v-if="canManage">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="f in formations" :key="f.id" class="clickable" @click="router.push('/formations/' + f.id)">
              <td><strong>{{ f.titre }}</strong></td>
              <td>{{ typeLabels[f.type] || f.type }}</td>
              <td>{{ f.formateur || '-' }}</td>
              <td>{{ f.date_debut }}</td>
              <td>{{ f.duree_heures ? f.duree_heures + 'h' : '-' }}</td>
              <td>{{ f.employes?.length || 0 }}</td>
              <td>
                <BaseBadge :variant="statutColors[f.statut] || 'default'">
                  {{ f.statut }}
                </BaseBadge>
              </td>
              <td class="td-actions" v-if="canManage">
                <button v-if="canManage" class="btn-action btn-edit" title="Modifier" @click.stop="router.push('/formations/' + f.id + '/edit')">
                  Modifier
                </button>
              </td>
            </tr>
            <tr v-if="formations.length === 0">
              <td colspan="8" class="empty-row">Aucune formation trouvée</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <!-- Modal nouvelle formation -->
    <BaseModal :show="showModal" @close="showModal = false" title="Nouvelle formation" size="md">
      <div class="modal-body">
        <form @submit.prevent="save" class="modal-form">
          <div class="form-row">
            <div class="field">
              <label>Titre *</label>
              <input v-model="form.titre" type="text" required />
            </div>
            <div class="field">
              <label>Type</label>
              <select v-model="form.type">
                <option value="interne">Interne</option>
                <option value="externe">Externe</option>
                <option value="en_ligne">En ligne</option>
              </select>
            </div>
            <div class="field">
              <label>Formateur</label>
              <input v-model="form.formateur" type="text" />
            </div>
            <div class="field">
              <label>Lieu</label>
              <input v-model="form.lieu" type="text" />
            </div>
            <div class="field">
              <label>Date début *</label>
              <input v-model="form.date_debut" type="date" required />
            </div>
            <div class="field">
              <label>Date fin</label>
              <input v-model="form.date_fin" type="date" />
            </div>
            <div class="field">
              <label>Durée (heures)</label>
              <input v-model.number="form.duree_heures" type="number" min="1" />
            </div>
            <div class="field">
              <label>Coût (FCFA)</label>
              <input v-model.number="form.cout" type="number" min="0" />
            </div>
            <div class="field">
              <label>Statut</label>
              <select v-model="form.statut">
                <option value="planifiee">Planifiée</option>
                <option value="en_cours">En cours</option>
                <option value="terminee">Terminée</option>
                <option value="annulee">Annulée</option>
              </select>
            </div>
          </div>
          <div class="field field-full">
            <label>Description</label>
            <textarea v-model="form.description" rows="3"></textarea>
          </div>
          <p v-if="modalError" class="form-error">{{ modalError }}</p>
          <div class="modal-actions">
            <BaseButton variant="ghost" @click="showModal = false" :disabled="saving">Annuler</BaseButton>
            <BaseButton variant="primary" type="submit" :disabled="saving || !form.titre || !form.date_debut">
              {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
            </BaseButton>
          </div>
        </form>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.formations-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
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
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
.clickable { cursor: pointer; }
.th-actions { width: 80px; text-align: center; }
.td-actions { display: flex; gap: 0.4rem; justify-content: center; }
.btn-action { padding: 0.3rem 0.7rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.78rem; cursor: pointer; transition: all 0.15s; font-family: inherit; background: var(--background-card); color: var(--primary); border-color: var(--primary); }
.btn-action:hover { background: var(--primary); color: white; }

.modal-body { min-width: 500px; }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.modal-form .field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form .field select, .modal-form .field input, .modal-form .field textarea { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; }
.modal-form .field select:focus, .modal-form .field input:focus, .modal-form .field textarea:focus { outline: none; border-color: var(--primary); }
.modal-form .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-form .field-full { grid-column: 1 / -1; }
.modal-form .form-error { padding: 0.5rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.85rem; text-align: center; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
