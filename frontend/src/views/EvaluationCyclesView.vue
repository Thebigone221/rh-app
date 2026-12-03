<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { Calendar, Plus, Filter, X } from '@lucide/vue'

interface EvaluationCycle {
  id: number
  titre: string
  description: string | null
  type: string
  date_debut: string
  date_fin: string
  statut: string
  evaluations_count: number
}

const cycles = ref<EvaluationCycle[]>([])
const loading = ref(false)
const statutFilter = ref('')
const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)

const form = ref({
  titre: '',
  description: '',
  type: 'trimestriel',
  date_debut: '',
  date_fin: '',
  statut: 'planifie',
})

const statuts = ['planifie', 'en_cours', 'termine', 'annule']
const statutLabels: Record<string, string> = {
  planifie: 'Planifié', en_cours: 'En cours', termine: 'Terminé', annule: 'Annulé',
}
const typeLabels: Record<string, string> = {
  trimestriel: 'Trimestriel', semestriel: 'Semestriel', annuel: 'Annuel',
}

async function fetch() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (statutFilter.value) params.statut = statutFilter.value
    const response = await api.get('/evaluation-cycles', { params })
    cycles.value = response.data.data
  } finally {
    loading.value = false
  }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

onMounted(fetch)

function openCreate() {
  editingId.value = null
  form.value = { titre: '', description: '', type: 'trimestriel', date_debut: '', date_fin: '', statut: 'planifie' }
  showModal.value = true
}

function openEdit(c: EvaluationCycle) {
  editingId.value = c.id
  form.value = {
    titre: c.titre,
    description: c.description || '',
    type: c.type,
    date_debut: c.date_debut.substring(0, 10),
    date_fin: c.date_fin.substring(0, 10),
    statut: c.statut,
  }
  showModal.value = true
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`/evaluation-cycles/${editingId.value}`, form.value)
    } else {
      await api.post('/evaluation-cycles', form.value)
    }
    showModal.value = false
    await fetch()
  } catch { /* noop */ } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce cycle d\'évaluation ?')) return
  try {
    await api.delete(`/evaluation-cycles/${id}`)
    cycles.value = cycles.value.filter(c => c.id !== id)
  } catch { /* noop */ }
}
</script>

<template>
  <div class="cycles-page section">
    <div class="page-header">
      <div class="header-left">
        <Calendar :size="24" />
        <h1>Cycles d'évaluation</h1>
      </div>
      <button class="btn-primary" @click="openCreate">
        <Plus :size="16" /> Nouveau cycle
      </button>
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

    <div class="list">
      <div v-if="loading" class="empty-row">Chargement...</div>
      <div v-else-if="cycles.length === 0" class="empty-row">Aucun cycle d'évaluation</div>
      <div v-for="c in cycles" :key="c.id" class="cycle-card">
        <div class="card-header">
          <h3>{{ c.titre }}</h3>
          <div class="card-header-right">
            <span class="badge" :class="c.statut">{{ statutLabels[c.statut] }}</span>
            <div class="card-actions">
              <button class="icon-btn" title="Modifier" @click="openEdit(c)">Modifier</button>
              <button class="icon-btn danger" title="Supprimer" @click="remove(c.id)">Supprimer</button>
            </div>
          </div>
        </div>
        <p v-if="c.description" class="card-desc">{{ c.description }}</p>
        <div class="card-details">
          <span class="type-badge">{{ typeLabels[c.type] || c.type }}</span>
          <span>{{ formatDate(c.date_debut) }} → {{ formatDate(c.date_fin) }}</span>
          <span>{{ c.evaluations_count }} évaluation(s)</span>
        </div>
      </div>
    </div>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-content">
          <div class="modal-header">
            <h3>{{ editingId ? 'Modifier' : 'Nouveau' }} cycle d'évaluation</h3>
            <button class="modal-close" @click="showModal = false"><X :size="20" /></button>
          </div>
          <div class="modal-body">
            <div class="form-field">
              <label>Titre</label>
              <input v-model="form.titre" class="form-input" placeholder="Titre du cycle" />
            </div>
            <div class="form-field">
              <label>Description</label>
              <textarea v-model="form.description" class="form-textarea" rows="2" placeholder="Description..." />
            </div>
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Type</label>
                <select v-model="form.type" class="form-select">
                  <option value="trimestriel">Trimestriel</option>
                  <option value="semestriel">Semestriel</option>
                  <option value="annuel">Annuel</option>
                </select>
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
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Date début</label>
                <input v-model="form.date_debut" type="date" class="form-input" />
              </div>
              <div class="form-field flex-1">
                <label>Date fin</label>
                <input v-model="form.date_fin" type="date" class="form-input" />
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-cancel" @click="showModal = false">Annuler</button>
            <button class="btn-save" :disabled="saving" @click="save">{{ saving ? 'Enregistrement...' : (editingId ? 'Enregistrer' : 'Créer') }}</button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<style scoped>
.section { max-width: 800px; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
.header-left { display: flex; align-items: center; gap: 0.75rem; }
.header-left h1 { font-size: 1.5rem; font-weight: 700; margin: 0; }
.filters { margin-bottom: 1rem; }
.filter-group { display: flex; align-items: center; gap: 0.5rem; color: var(--gray-500); }
.filter-group select { padding: 0.4rem 0.75rem; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-size: 0.85rem; }
.list { display: flex; flex-direction: column; gap: 0.75rem; }
.cycle-card { background: var(--background-card); border-radius: var(--radius-md); border: 1px solid var(--gray-200); padding: 1.25rem; }
.card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem; }
.card-header-right { display: flex; align-items: center; gap: 0.5rem; }
.card-actions { display: flex; gap: 0.3rem; opacity: 0; transition: opacity 0.15s; }
.cycle-card:hover .card-actions { opacity: 1; }
.card-header h3 { font-size: 1.05rem; font-weight: 600; margin: 0; }
.card-desc { font-size: 0.85rem; color: var(--gray-600); margin-bottom: 0.75rem; }
.card-details { display: flex; gap: 1rem; align-items: center; font-size: 0.8rem; color: var(--gray-500); }
.type-badge { background: var(--info-light); color: var(--info); padding: 2px 8px; border-radius: var(--radius-md); font-weight: 600; font-size: 0.7rem; }
.badge { padding: 2px 10px; border-radius: var(--radius-md); font-size: 0.75rem; font-weight: 600; }
.badge.planifie { background: var(--warning-light); color: var(--warning); }
.badge.en_cours { background: var(--info-light); color: var(--info); }
.badge.termine { background: var(--success-light); color: var(--success); }
.badge.annule { background: var(--gray-100); color: var(--text-muted); }
.empty-row { text-align: center; padding: 2rem; color: var(--gray-500); }
.btn-primary { display: inline-flex; align-items: center; gap: 0.4rem; background: var(--secondary); color: white; border: none; padding: 0.5rem 1rem; border-radius: var(--radius-sm); font-size: 0.85rem; cursor: pointer; font-family: inherit; }
.icon-btn { background: none; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.3rem 0.6rem; cursor: pointer; font-size: 0.78rem; color: var(--gray-500); transition: all var(--transition); font-family: inherit; }
.icon-btn:hover { background: var(--primary-surface); color: var(--primary); border-color: var(--primary); }
.icon-btn.danger:hover { background: var(--danger-light); color: var(--danger); border-color: var(--danger); }
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 520px; max-width: 95vw; max-height: 90vh; overflow-y: auto; box-shadow: 0 8px 30px rgba(0,0,0,.15); }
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
