<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Filter } from '@lucide/vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface Offboarding {
  id: number
  employe_id: number
  employe: { nom: string; prenom: string; matricule: string }
  type: string | null
  statut: string
  date_depart: string | null
  motif: string | null
  created_at: string
}

const offboardings = ref<Offboarding[]>([])
const loading = ref(false)
const statutFilter = ref('')

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const employes = ref<{ id: number; full_name: string; matricule: string }[]>([])
const form = ref({
  employe_id: '',
  type: '',
  statut: 'planifie',
  date_depart: '',
  motif: '',
  notes: '',
})
const typeOptions = [
  'Démission', 'Licenciement', 'Retraite', 'Fin de CDD', 'Fin de période d\'essai', 'Rupture conventionnelle', 'Mutation', 'Décès', 'Autre',
]

function openModal() {
  form.value = { employe_id: '', type: '', statut: 'planifie', date_depart: '', motif: '', notes: '' }
  modalError.value = ''
  loadEmployes()
  showModal.value = true
}

async function loadEmployes() {
  try {
    const res = await api.get('/employes', { params: { per_page: 200 } })
    employes.value = res.data.data
  } catch { employes.value = [] }
}

async function submit() {
  modalError.value = ''
  if (!form.value.employe_id) { modalError.value = 'Veuillez sélectionner un employé.'; return }
  saving.value = true
  try {
    await api.post('/offboardings', {
      employe_id: Number(form.value.employe_id),
      type: form.value.type || null,
      statut: form.value.statut,
      date_depart: form.value.date_depart || null,
      motif: form.value.motif || null,
      notes: form.value.notes || null,
    })
    showModal.value = false
    await fetch()
  } catch (e: unknown) {
    modalError.value = (e as ApiError).response?.data?.message || "Erreur"
  } finally {
    saving.value = false
  }
}

const statuts = ['planifie', 'en_cours', 'termine', 'annule']
const statutLabels: Record<string, string> = {
  planifie: 'Planifié', en_cours: 'En cours', termine: 'Terminé', annule: 'Annulé',
}

async function fetch() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (statutFilter.value) params.statut = statutFilter.value
    const response = await api.get('/offboardings', { params })
    offboardings.value = response.data.data
  } finally {
    loading.value = false
  }
}

onMounted(fetch)
</script>

<template>
  <div class="offboardings-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Offboardings</h2>
        <p class="page-subtitle">{{ offboardings.length }} offboarding(s)</p>
      </div>
      <div class="header-actions">
        <BaseButton variant="secondary" @click="$router.push('/onboarding-templates')">
          Gérer les templates
        </BaseButton>
        <BaseButton variant="primary" @click="openModal()">
          + Nouvel offboarding
        </BaseButton>
      </div>
    </div>

    <div class="filters">
      <div class="filter-group">
        <Filter :size="16" />
        <select v-model="statutFilter" @change="fetch">
          <option value="">Tous les statuts</option>
          <option v-for="s in statuts" :key="s" :value="s">{{ statutLabels[s] }}</option>
        </select>
      </div>
    </div>

    <div v-if="loading" class="loading-state">Chargement...</div>

    <template v-else>
      <div v-if="offboardings.length === 0" class="empty-state">Aucun offboarding</div>
      <div v-else class="card-list">
        <div v-for="o in offboardings" :key="o.id" class="card">
          <div class="card-main">
            <div class="card-info">
              <strong>{{ o.employe.prenom }} {{ o.employe.nom }}</strong>
              <span class="meta">{{ o.employe.matricule }}</span>
              <span v-if="o.motif" class="motif">{{ o.motif }}</span>
            </div>
            <div class="card-stats">
              <span class="badge" :class="o.statut">{{ statutLabels[o.statut] }}</span>
              <span v-if="o.date_depart" class="date">{{ new Date(o.date_depart).toLocaleDateString('fr-FR') }}</span>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>

  <!-- Modal nouvel offboarding -->
  <BaseModal :show="showModal" @close="showModal = false" title="Nouvel Offboarding">
    <div class="modal-body">
      <form @submit.prevent="submit" class="modal-form">
        <div class="form-grid">
          <div class="field">
            <label>Employé <span class="required">*</span></label>
            <select v-model="form.employe_id" required>
              <option value="">-- Sélectionner --</option>
              <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} ({{ e.matricule }})</option>
            </select>
          </div>
          <div class="field">
            <label>Type de départ</label>
            <select v-model="form.type">
              <option value="">-- Sélectionner --</option>
              <option v-for="t in typeOptions" :key="t" :value="t">{{ t }}</option>
            </select>
          </div>
          <div class="field">
            <label>Date de départ</label>
            <input v-model="form.date_depart" type="date" />
          </div>
          <div class="field">
            <label>Statut</label>
            <select v-model="form.statut">
              <option value="planifie">Planifié</option>
              <option value="en_cours">En cours</option>
              <option value="termine">Terminé</option>
              <option value="annule">Annulé</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label>Motif</label>
          <textarea v-model="form.motif" rows="2" placeholder="Raison du départ..."></textarea>
        </div>
        <div class="field">
          <label>Notes internes</label>
          <textarea v-model="form.notes" rows="2" placeholder="Notes..."></textarea>
        </div>
        <p v-if="modalError" class="error-msg">{{ modalError }}</p>
        <div class="modal-actions">
          <BaseButton variant="ghost" @click="showModal = false" :disabled="saving">Annuler</BaseButton>
          <BaseButton variant="primary" type="submit" :disabled="saving || !form.employe_id">
            {{ saving ? 'Création...' : 'Créer' }}
          </BaseButton>
        </div>
      </form>
    </div>
  </BaseModal>
</template>

<style scoped>
.offboardings-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin: 0; }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.header-actions { display: flex; gap: 0.5rem; }
.filters { margin-bottom: 0.25rem; }
.filter-group { display: flex; align-items: center; gap: 0.5rem; color: var(--gray-500); }
.filter-group select { padding: 0.4rem 0.75rem; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-size: 0.85rem; background: var(--surface-input); }
.loading-state, .empty-state { text-align: center; padding: 2rem; color: var(--gray-500); }
.card-list { display: flex; flex-direction: column; gap: 0.75rem; }
.card { background: var(--background-card); border-radius: var(--radius-md); border: 1px solid var(--gray-200); padding: 1rem; }
.card-main { display: flex; align-items: center; justify-content: space-between; }
.card-info { display: flex; flex-direction: column; gap: 2px; font-size: 0.85rem; }
.card-info strong { font-size: 0.95rem; }
.meta { color: var(--gray-500); font-size: 0.8rem; }
.motif { color: var(--gray-500); font-size: 0.8rem; }
.card-stats { display: flex; align-items: center; gap: 0.75rem; }
.badge { padding: 2px 10px; border-radius: var(--radius-md); font-size: 0.75rem; font-weight: 600; }
.badge.planifie { background: var(--warning-light); color: var(--warning); }
.badge.en_cours { background: var(--info-light); color: var(--info); }
.badge.termine { background: var(--success-light); color: var(--success); }
.badge.annule { background: var(--gray-100); color: var(--gray-500); }
.date { font-size: 0.8rem; color: var(--gray-500); }

.modal-body { min-width: 480px; }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.modal-form .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-form .field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form .field .required { color: var(--danger); }
.modal-form .field select, .modal-form .field input, .modal-form .field textarea { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.modal-form .field select:focus, .modal-form .field input:focus, .modal-form .field textarea:focus { outline: none; border-color: var(--primary); }
.modal-form .error-msg { color: var(--danger); text-align: center; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
