<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { BarChart, Plus, Calendar, X } from '@lucide/vue'

interface Enquete {
  id: number
  titre: string
  description: string | null
  type: string
  date_debut: string
  date_fin: string
  statut: string
  createur: { id: number; name: string } | null
}

const enquetes = ref<Enquete[]>([])
const loading = ref(true)
const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)

const form = ref({
  titre: '',
  description: '',
  type: 'satisfaction',
  date_debut: '',
  date_fin: '',
  statut: 'brouillon',
})

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  active: 'success',
  brouillon: 'default',
  terminee: 'info',
  fermee: 'danger',
}

const statutLabels: Record<string, string> = {
  active: 'Active',
  brouillon: 'Brouillon',
  terminee: 'Terminée',
  fermee: 'Fermée',
}

const typeLabels: Record<string, string> = {
  satisfaction: 'Satisfaction',
  engagement: 'Engagement',
  climat: 'Climat social',
  feedback: 'Feedback',
  autre: 'Autre',
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

async function load() {
  loading.value = true
  try {
    const res = await api.get('/enquetes')
    enquetes.value = res.data.data ?? res.data ?? []
  } catch {
    enquetes.value = []
  } finally {
    loading.value = false
  }
}

onMounted(load)

function openCreate() {
  editingId.value = null
  form.value = { titre: '', description: '', type: 'satisfaction', date_debut: '', date_fin: '', statut: 'brouillon' }
  showModal.value = true
}

function openEdit(e: Enquete) {
  editingId.value = e.id
  form.value = {
    titre: e.titre,
    description: e.description || '',
    type: e.type,
    date_debut: e.date_debut.substring(0, 10),
    date_fin: e.date_fin.substring(0, 10),
    statut: e.statut,
  }
  showModal.value = true
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    if (editingId.value) {
      await api.put(`/enquetes/${editingId.value}`, form.value)
    } else {
      await api.post('/enquetes', form.value)
    }
    showModal.value = false
    await load()
  } catch { /* noop */ } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer cette enquête ?')) return
  try {
    await api.delete(`/enquetes/${id}`)
    enquetes.value = enquetes.value.filter(e => e.id !== id)
  } catch { /* noop */ }
}
</script>

<template>
  <div class="surveys-page">
    <div class="page-heading">
      <div>
        <div class="heading-icon"><BarChart :size="20" /></div>
        <h2 class="page-title">Enquêtes</h2>
        <p class="page-subtitle">Sondages collaborateurs · {{ enquetes.length }} enquête(s)</p>
      </div>
      <BaseButton variant="primary" size="md" @click="openCreate">
        <Plus :size="16" /> Nouvelle enquête
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" /><span>Chargement des enquêtes...</span>
    </div>

    <div v-else-if="enquetes.length === 0" class="empty-state">
      <BarChart :size="40" class="empty-icon" />
      <p class="empty-title">Aucune enquête</p>
      <p class="empty-desc">Créez une enquête pour recueillir les retours de vos collaborateurs.</p>
    </div>

    <div v-else class="surveys-list">
      <BaseCard v-for="eq in enquetes" :key="eq.id" class="survey-card">
        <div class="survey-top">
          <div class="survey-info">
            <h3 class="survey-titre">{{ eq.titre }}</h3>
            <p v-if="eq.description" class="survey-desc">{{ eq.description }}</p>
          </div>
          <div class="survey-top-right">
            <BaseBadge :variant="statutColors[eq.statut] || 'default'">
              {{ statutLabels[eq.statut] || eq.statut }}
            </BaseBadge>
            <div class="survey-actions">
              <button class="icon-btn" title="Modifier" @click="openEdit(eq)">Modifier</button>
              <button class="icon-btn danger" title="Supprimer" @click="remove(eq.id)">Supprimer</button>
            </div>
          </div>
        </div>
        <div class="survey-meta">
          <span class="meta-item"><Calendar :size="14" /> {{ formatDate(eq.date_debut) }} → {{ formatDate(eq.date_fin) }}</span>
          <span class="meta-item type-badge">{{ typeLabels[eq.type] || eq.type }}</span>
        </div>
      </BaseCard>
    </div>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-content">
          <div class="modal-header">
            <h3>{{ editingId ? 'Modifier' : 'Nouvelle' }} enquête</h3>
            <button class="modal-close" @click="showModal = false"><X :size="20" /></button>
          </div>
          <div class="modal-body">
            <div class="form-field">
              <label>Titre</label>
              <input v-model="form.titre" class="form-input" placeholder="Titre de l'enquête" />
            </div>
            <div class="form-field">
              <label>Description</label>
              <textarea v-model="form.description" class="form-textarea" rows="3" placeholder="Description..." />
            </div>
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Type</label>
                <select v-model="form.type" class="form-select">
                  <option value="satisfaction">Satisfaction</option>
                  <option value="engagement">Engagement</option>
                  <option value="climat">Climat social</option>
                  <option value="feedback">Feedback</option>
                  <option value="autre">Autre</option>
                </select>
              </div>
              <div class="form-field flex-1">
                <label>Statut</label>
                <select v-model="form.statut" class="form-select">
                  <option value="brouillon">Brouillon</option>
                  <option value="active">Active</option>
                  <option value="terminee">Terminée</option>
                  <option value="fermee">Fermée</option>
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
.surveys-page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-heading { display: flex; align-items: flex-start; justify-content: space-between; }
.heading-icon { width: 42px; height: 42px; border-radius: var(--radius-sm); display: flex; align-items: center; justify-content: center; background: var(--primary-surface); color: var(--primary); margin-bottom: 0.5rem; }
.page-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 1.6rem; font-weight: 400; color: var(--gray-900); margin: 0; letter-spacing: -0.01em; }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.2rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem 1rem; text-align: center; }
.empty-icon { color: var(--gray-300); margin-bottom: 0.75rem; }
.empty-title { font-size: 1.05rem; font-weight: 600; color: var(--gray-700); margin: 0 0 0.25rem; }
.empty-desc { font-size: 0.88rem; color: var(--gray-400); margin: 0; max-width: 340px; }
.surveys-list { display: flex; flex-direction: column; gap: 0.75rem; }
.survey-card { display: flex; flex-direction: column; gap: 0.6rem; }
.survey-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
.survey-top-right { display: flex; align-items: center; gap: 0.5rem; }
.survey-actions { display: flex; gap: 0.3rem; opacity: 0; transition: opacity 0.15s; }
.survey-card:hover .survey-actions { opacity: 1; }
.survey-info { flex: 1; min-width: 0; }
.survey-titre { font-size: 1rem; font-weight: 600; color: var(--gray-900); margin: 0; }
.survey-desc { font-size: 0.85rem; color: var(--gray-500); margin: 0.3rem 0 0; line-height: 1.4; }
.survey-meta { display: flex; align-items: center; gap: 1.25rem; }
.meta-item { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.82rem; color: var(--gray-500); }
.type-badge { background: var(--primary-surface); color: var(--primary); padding: 0.15rem 0.6rem; border-radius: var(--radius-sm); font-weight: 600; }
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
