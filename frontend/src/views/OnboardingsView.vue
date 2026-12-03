<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Filter } from '@lucide/vue'

interface Onboarding {
  id: number
  employe_id: number
  employe: { nom: string; prenom: string; matricule: string }
  template_id: number | null
  template: { titre: string } | null
  statut: string
  etapes: { titre: string; description?: string; duree_jours?: number; terminee?: boolean }[] | null
  progression: { terminees?: { id?: number; etape?: string }[] } | null
  date_debut: string | null
  date_fin: string | null
  notes: string | null
  created_at: string
}

const onboardings = ref<Onboarding[]>([])
const loading = ref(false)
const statutFilter = ref('')

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const employes = ref<{ id: number; full_name: string; matricule: string }[]>([])
const templates = ref<{ id: number; titre: string; etapes: { titre: string; description?: string; duree_jours?: number }[] }[]>([])
const form = ref({
  employe_id: '',
  template_id: '',
  etapes: [] as { titre: string; description?: string; duree_jours?: number }[],
  date_debut: '',
  date_fin: '',
  statut: 'en_attente',
  notes: '',
})

function onTemplateChange() {
  const t = templates.value.find(t => t.id === Number(form.value.template_id))
  if (t) {
    form.value.etapes = t.etapes.map((e) => ({ titre: e.titre, description: e.description || '', duree_jours: e.duree_jours || 1 }))
  } else {
    form.value.etapes = []
  }
}

function openModal() {
  form.value = { employe_id: '', template_id: '', etapes: [], date_debut: '', date_fin: '', statut: 'en_attente', notes: '' }
  modalError.value = ''
  loadLists()
  showModal.value = true
}

async function loadLists() {
  try {
    const [empRes, tmplRes] = await Promise.all([
      api.get('/employes', { params: { per_page: 200 } }),
      api.get('/onboarding-templates'),
    ])
    employes.value = empRes.data.data
    templates.value = tmplRes.data.data
  } catch { /* noop */ }
}

async function submit() {
  modalError.value = ''
  if (!form.value.employe_id) { modalError.value = 'Veuillez sélectionner un employé.'; return }
  saving.value = true
  try {
    await api.post('/onboardings', {
      employe_id: Number(form.value.employe_id),
      template_id: form.value.template_id ? Number(form.value.template_id) : null,
      statut: form.value.statut,
      etapes: form.value.etapes,
      date_debut: form.value.date_debut || null,
      date_fin: form.value.date_fin || null,
      notes: form.value.notes || null,
    })
    showModal.value = false
    await fetch()
  } catch (e) {
    modalError.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message || "Erreur"
  } finally {
    saving.value = false
  }
}

const statuts = ['en_attente', 'en_cours', 'termine', 'annule']
const statutLabels: Record<string, string> = {
  en_attente: 'En attente', en_cours: 'En cours', termine: 'Terminé', annule: 'Annulé',
}

async function fetch() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (statutFilter.value) params.statut = statutFilter.value
    const response = await api.get('/onboardings', { params })
    onboardings.value = response.data.data
  } finally {
    loading.value = false
  }
}

function progressPercent(o: Onboarding): number {
  if (!o.etapes || o.etapes.length === 0) return 0
  const done = o.progression?.terminees?.length || 0
  return Math.round((done / o.etapes.length) * 100)
}

onMounted(fetch)
</script>

<template>
  <div class="onboardings-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Onboardings</h2>
        <p class="page-subtitle">{{ onboardings.length }} onboarding(s)</p>
      </div>
      <div class="header-actions">
        <BaseButton variant="secondary" @click="$router.push('/onboarding-templates')">
          Gérer les templates
        </BaseButton>
        <BaseButton variant="primary" @click="openModal()">
          + Nouvel onboarding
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
      <div v-if="onboardings.length === 0" class="empty-state">Aucun onboarding</div>
      <div v-else class="card-list">
        <div v-for="o in onboardings" :key="o.id" class="card">
          <div class="card-main">
            <div class="card-info">
              <strong>{{ o.employe.prenom }} {{ o.employe.nom }}</strong>
              <span class="meta">{{ o.employe.matricule }}</span>
              <span v-if="o.template" class="template-name">{{ o.template.titre }}</span>
            </div>
            <div class="card-stats">
              <span class="badge" :class="o.statut">{{ statutLabels[o.statut] }}</span>
              <span v-if="o.etapes" class="progress-text">{{ progressPercent(o) }}%</span>
            </div>
          </div>
          <div v-if="o.etapes && o.etapes.length > 0" class="progress-bar">
            <div class="progress-fill" :style="{ width: progressPercent(o) + '%' }"></div>
          </div>
        </div>
      </div>
    </template>
  </div>

  <!-- Modal nouvel onboarding -->
  <BaseModal :show="showModal" @close="showModal = false" title="Nouvel Onboarding" size="lg">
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
            <label>Template</label>
            <select v-model="form.template_id" @change="onTemplateChange">
              <option value="">-- Aucun --</option>
              <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.titre }}</option>
            </select>
          </div>
          <div class="field">
            <label>Date début</label>
            <input v-model="form.date_debut" type="date" />
          </div>
          <div class="field">
            <label>Date fin</label>
            <input v-model="form.date_fin" type="date" />
          </div>
          <div class="field">
            <label>Statut</label>
            <select v-model="form.statut">
              <option value="en_attente">En attente</option>
              <option value="en_cours">En cours</option>
              <option value="termine">Terminé</option>
              <option value="annule">Annulé</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label>Notes</label>
          <textarea v-model="form.notes" rows="2" placeholder="Notes internes..."></textarea>
        </div>
        <div v-if="form.etapes.length" class="etapes-preview">
          <h3>Étapes ({{ form.etapes.length }})</h3>
          <div v-for="(et, i) in form.etapes" :key="i" class="etape-row">
            <span class="etape-idx">{{ i + 1 }}</span>
            <span class="etape-label">{{ et.titre }}</span>
            <span v-if="et.duree_jours" class="etape-duree">{{ et.duree_jours }}j</span>
          </div>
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
.onboardings-page { display: flex; flex-direction: column; gap: 1rem; }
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
.template-name { color: var(--secondary); font-size: 0.8rem; }
.card-stats { display: flex; align-items: center; gap: 0.75rem; }
.badge { padding: 2px 10px; border-radius: var(--radius-md); font-size: 0.75rem; font-weight: 600; }
.badge.en_attente { background: var(--warning-light); color: var(--warning); }
.badge.en_cours { background: var(--info-light); color: var(--info); }
.badge.termine { background: var(--success-light); color: var(--success); }
.badge.annule { background: var(--gray-100); color: var(--gray-500); }
.progress-text { font-size: 0.8rem; color: var(--gray-500); font-weight: 600; }
.progress-bar { margin-top: 0.75rem; height: 4px; background: var(--gray-200); border-radius: 2px; overflow: hidden; }
.progress-fill { height: 100%; background: var(--secondary); border-radius: 2px; transition: width 0.3s; }

.modal-body { min-width: 500px; }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.modal-form .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-form .field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form .field .required { color: var(--danger); }
.modal-form .field select, .modal-form .field input, .modal-form .field textarea { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.modal-form .field select:focus, .modal-form .field input:focus, .modal-form .field textarea:focus { outline: none; border-color: var(--primary); }
.modal-form .etapes-preview { border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 0.75rem; background: var(--gray-50); }
.modal-form .etapes-preview h3 { margin: 0 0 0.5rem; font-size: 0.88rem; color: var(--gray-700); }
.modal-form .etape-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.25rem 0; font-size: 0.85rem; }
.modal-form .etape-idx { width: 22px; height: 22px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; flex-shrink: 0; }
.modal-form .etape-label { flex: 1; color: var(--gray-800); }
.modal-form .etape-duree { color: var(--gray-500); font-size: 0.78rem; }
.modal-form .error-msg { color: var(--danger); text-align: center; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
