<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface KeyResult {
  id: number
  titre: string
  valeur_cible: number
  valeur_actuelle: number
  unite: string
  poids: number
}

interface Objectif {
  id: number
  titre: string
  description: string | null
  categorie: string
  date_debut: string
  date_fin: string | null
  statut: string
  progression: number
  employe: { id: number; full_name: string }
  key_results: KeyResult[]
}

const router = useRouter()
const objectifs = ref<Objectif[]>([])
const loading = ref(true)

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const employes = ref<{ id: number; full_name: string }[]>([])
const keyResults = ref([{ titre: '', valeur_cible: null as number | null, valeur_actuelle: 0, unite: 'pourcentage', poids: 1 }])
const form = ref({
  employe_id: null as number | null,
  titre: '',
  description: '',
  categorie: 'performance',
  statut: 'en_cours',
  date_debut: '',
  date_fin: '',
})

function addKeyResult() {
  keyResults.value.push({ titre: '', valeur_cible: null, valeur_actuelle: 0, unite: 'pourcentage', poids: 1 })
}

function removeKeyResult(i: number) {
  keyResults.value.splice(i, 1)
}

function openModal() {
  form.value = { employe_id: null, titre: '', description: '', categorie: 'performance', statut: 'en_cours', date_debut: '', date_fin: '' }
  keyResults.value = [{ titre: '', valeur_cible: null, valeur_actuelle: 0, unite: 'pourcentage', poids: 1 }]
  modalError.value = ''
  loadEmployes()
  showModal.value = true
}

async function loadEmployes() {
  try {
    const res = await api.get('/employes?per_page=200')
    employes.value = res.data.data
  } catch { employes.value = [] }
}

async function save() {
  saving.value = true
  modalError.value = ''
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.date_fin) payload.date_fin = null
    payload.key_results = keyResults.value.map(kr => ({ ...kr, valeur_actuelle: kr.valeur_actuelle || 0 }))
    await api.post('/objectifs', payload)
    showModal.value = false
    await load()
  } catch (e: unknown) {
    modalError.value = (e as ApiError).response?.data?.message || "Erreur lors de l'enregistrement"
  } finally {
    saving.value = false
  }
}

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  en_cours: 'info',
  atteint: 'success',
  partiellement: 'warning',
  non_atteint: 'danger',
}

const categorieLabels: Record<string, string> = {
  performance: 'Performance',
  formation: 'Formation',
  personnel: 'Personnel',
}

async function load() {
  loading.value = true
  try {
    const res = await api.get('/objectifs')
    objectifs.value = res.data.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="okr-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Objectifs (OKRs)</h2>
        <p class="page-subtitle">{{ objectifs.length }} objectif(s)</p>
      </div>
      <BaseButton variant="primary" size="md" @click="openModal()">
        + Nouvel objectif
      </BaseButton>
    </div>

    <BaseCard>
      <div v-if="loading" class="loading-state">
        <div class="spinner" />
        <span>Chargement...</span>
      </div>

      <div v-else class="cards-grid">
        <div v-for="o in objectifs" :key="o.id" class="okr-card" @click="router.push('/objectifs/' + o.id)">
          <div class="okr-header">
            <h3>{{ o.titre }}</h3>
            <BaseBadge :variant="statutColors[o.statut] || 'default'">{{ o.statut }}</BaseBadge>
          </div>
          <div class="okr-meta">
            <span>{{ o.employe?.full_name }}</span>
            <span class="okr-categorie">{{ categorieLabels[o.categorie] || o.categorie }}</span>
          </div>
          <div class="progress-bar-track">
            <div class="progress-bar-fill" :style="{ width: Math.min(o.progression, 100) + '%' }"></div>
          </div>
          <div class="progress-label">{{ o.progression }}%</div>
          <div v-if="o.key_results?.length" class="kr-count">{{ o.key_results.length }} résultat(s) clé(s)</div>
        </div>
        <div v-if="objectifs.length === 0" class="empty-row">Aucun objectif trouvé</div>
      </div>
    </BaseCard>

    <!-- Modal nouvel objectif -->
    <BaseModal :show="showModal" @close="showModal = false" title="Nouvel objectif" size="lg">
      <div class="modal-body">
        <form @submit.prevent="save" class="modal-form">
          <div class="form-row">
            <div class="field field-full">
              <label>Employé *</label>
              <select v-model="form.employe_id" required>
                <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
              </select>
            </div>
            <div class="field field-full">
              <label>Titre *</label>
              <input v-model="form.titre" type="text" required />
            </div>
            <div class="field">
              <label>Catégorie</label>
              <select v-model="form.categorie">
                <option value="performance">Performance</option>
                <option value="formation">Formation</option>
                <option value="personnel">Personnel</option>
              </select>
            </div>
            <div class="field">
              <label>Statut</label>
              <select v-model="form.statut">
                <option value="en_cours">En cours</option>
                <option value="atteint">Atteint</option>
                <option value="partiellement">Partiellement atteint</option>
                <option value="non_atteint">Non atteint</option>
              </select>
            </div>
            <div class="field">
              <label>Date début *</label>
              <input v-model="form.date_debut" type="date" required />
            </div>
            <div class="field">
              <label>Date fin</label>
              <input v-model="form.date_fin" type="date" />
            </div>
            <div class="field field-full">
              <label>Description</label>
              <textarea v-model="form.description" rows="2"></textarea>
            </div>
          </div>

          <div class="kr-section">
            <h3>Résultats clés (Key Results)</h3>
            <div v-for="(kr, i) in keyResults" :key="i" class="kr-row">
              <input v-model="kr.titre" placeholder="Titre du KR" class="kr-input" />
              <input v-model.number="kr.valeur_cible" type="number" min="0" placeholder="Cible" class="kr-num" />
              <select v-model="kr.unite" class="kr-unit">
                <option value="pourcentage">%</option>
                <option value="montant">FCFA</option>
                <option value="nombre">Nb</option>
              </select>
              <input v-model.number="kr.poids" type="number" min="1" placeholder="Poids" class="kr-num" />
              <button class="kr-remove" @click="removeKeyResult(i)" :disabled="keyResults.length <= 1">&times;</button>
            </div>
            <button class="btn-add-kr" @click="addKeyResult">+ Ajouter un KR</button>
          </div>

          <p v-if="modalError" class="form-error">{{ modalError }}</p>
          <div class="modal-actions">
            <BaseButton variant="ghost" @click="showModal = false" :disabled="saving">Annuler</BaseButton>
            <BaseButton variant="primary" type="submit" :disabled="saving || !form.titre || !form.employe_id || !form.date_debut">
              {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
            </BaseButton>
          </div>
        </form>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.okr-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1rem; }
.okr-card { background: var(--background-card); border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 1.25rem; cursor: pointer; transition: all 0.15s; }
.okr-card:hover { border-color: var(--primary); box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.okr-header { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem; }
.okr-header h3 { margin: 0; font-size: 1rem; font-weight: 600; color: var(--gray-900); }
.okr-meta { display: flex; gap: 0.75rem; font-size: 0.82rem; color: var(--gray-500); margin-bottom: 0.75rem; }
.okr-categorie { background: var(--gray-50); padding: 0.1rem 0.5rem; border-radius: var(--radius-md); }
.progress-bar-track { height: 8px; background: var(--gray-100); border-radius: var(--radius-md); overflow: hidden; }
.progress-bar-fill { height: 100%; background: var(--primary); border-radius: var(--radius-md); transition: width 0.3s; }
.progress-label { font-size: 0.85rem; font-weight: 600; color: var(--primary); margin-top: 0.3rem; }
.kr-count { font-size: 0.78rem; color: var(--gray-400); margin-top: 0.3rem; }
.empty-row { grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--gray-400); }

.modal-body { min-width: 550px; }
.modal-form { display: flex; flex-direction: column; gap: 1rem; }
.modal-form .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.modal-form .field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form .field select, .modal-form .field input, .modal-form .field textarea { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; }
.modal-form .field select:focus, .modal-form .field input:focus, .modal-form .field textarea:focus { outline: none; border-color: var(--primary); }
.modal-form .field-full { grid-column: 1 / -1; }
.modal-form .kr-section { padding-top: 0.75rem; border-top: 1px solid var(--gray-200); }
.modal-form .kr-section h3 { font-size: 0.95rem; color: var(--gray-800); margin: 0 0 0.75rem; }
.modal-form .kr-row { display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.4rem; }
.modal-form .kr-input { flex: 1; padding: 0.4rem 0.55rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.82rem; font-family: inherit; }
.modal-form .kr-num { width: 70px; padding: 0.4rem 0.55rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.82rem; font-family: inherit; }
.modal-form .kr-unit { width: 90px; padding: 0.4rem 0.55rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.82rem; background: var(--surface-input); }
.modal-form .kr-remove { background: none; border: 1px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; font-size: 1.1rem; color: var(--text-muted); width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; }
.modal-form .kr-remove:hover { border-color: var(--danger); color: var(--danger); }
.modal-form .btn-add-kr { background: none; border: 1px dashed var(--gray-300); border-radius: var(--radius-md); padding: 0.35rem 0.85rem; cursor: pointer; font-size: 0.82rem; color: var(--primary); font-family: inherit; }
.modal-form .btn-add-kr:hover { border-color: var(--primary); }
.modal-form .form-error { padding: 0.5rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.85rem; text-align: center; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
