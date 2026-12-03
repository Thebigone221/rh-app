<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { MessageSquare, Plus, Edit3, Trash2, Clock, User, X, CalendarClock, Users } from '@lucide/vue'

const auth = useAuthStore()

interface Communication {
  id: number
  titre: string
  message: string
  type: string
  destinataires: string[] | null
  statut: string
  priorite: string
  date_envoi: string | null
  cree_par: number
  createur: { id: number; name: string } | null
  created_at: string
}

const communications = ref<Communication[]>([])
const loading = ref(true)
const search = ref('')
const filterType = ref('')
const showModal = ref(false)
const editingId = ref<number | null>(null)
const saving = ref(false)

const roleOptions = [
  { value: 'Admin', label: 'Administrateurs' },
  { value: 'RH', label: 'Ressources Humaines' },
  { value: 'Manager', label: 'Managers' },
  { value: 'Employe', label: 'Employés' },
]

const form = ref({
  titre: '',
  message: '',
  type: 'annonce',
  destinataires: [] as string[],
  statut: 'brouillon',
  priorite: 'normale',
  date_envoi: '',
})

const typeOptions = [
  { value: 'annonce', label: 'Annonce' },
  { value: 'newsletter', label: 'Newsletter' },
  { value: 'alerte', label: 'Alerte' },
  { value: 'info', label: 'Information' },
]

const filtered = computed(() => {
  return communications.value.filter(c => {
    const matchSearch = !search.value ||
      c.titre?.toLowerCase().includes(search.value.toLowerCase()) ||
      c.message?.toLowerCase().includes(search.value.toLowerCase())
    const matchType = !filterType.value || c.type === filterType.value
    return matchSearch && matchType
  })
})

const canManage = auth.hasAnyRole(['Admin', 'RH'])

function toggleDestinataire(role: string) {
  const idx = form.value.destinataires.indexOf(role)
  if (idx >= 0) {
    form.value.destinataires.splice(idx, 1)
  } else {
    form.value.destinataires.push(role)
  }
}

function formatDestinataires(dest: string[] | null): string {
  if (!dest || dest.length === 0) return 'Tous'
  return dest.join(', ')
}

onMounted(() => fetch())

async function fetch() {
  loading.value = true
  try {
    const res = await api.get('/communications')
    communications.value = res.data.data || res.data
  } catch {
    communications.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.value = { titre: '', message: '', type: 'annonce', destinataires: [], statut: 'brouillon', priorite: 'normale', date_envoi: '' }
  showModal.value = true
}

function openEdit(c: Communication) {
  editingId.value = c.id
  form.value = {
    titre: c.titre,
    message: c.message,
    type: c.type,
    destinataires: c.destinataires ?? [],
    statut: c.statut,
    priorite: c.priorite || 'normale',
    date_envoi: c.date_envoi ? c.date_envoi.substring(0, 16) : '',
  }
  showModal.value = true
}

async function save() {
  if (saving.value) return
  saving.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.date_envoi) delete payload.date_envoi
    if (editingId.value) {
      await api.put(`/communications/${editingId.value}`, payload)
    } else {
      await api.post('/communications', payload)
    }
    showModal.value = false
    await fetch()
  } catch { /* noop */ }
  saving.value = false
}

async function remove(id: number) {
  if (!confirm('Supprimer cette communication ?')) return
  try {
    await api.delete(`/communications/${id}`)
    communications.value = communications.value.filter(c => c.id !== id)
  } catch { /* noop */ }
}

function formatDate(d: string) {
  return new Date(d).toLocaleDateString('fr-FR', {
    day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit',
  })
}

function truncate(text: string, max: number): string {
  if (!text || text.length <= max) return text || ''
  return text.substring(0, max) + '...'
}
</script>

<template>
  <div class="communication-page">
    <div class="page-heading">
      <div>
        <div class="page-title-row">
          <MessageSquare :size="22" class="page-icon" />
          <h2 class="page-title">Communication</h2>
        </div>
        <p class="page-subtitle">Communications internes · {{ communications.length }} publication(s)</p>
      </div>
      <BaseButton v-if="canManage" variant="primary" @click="openCreate">
        <Plus :size="16" /> Nouvelle communication
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <div class="toolbar">
        <input v-model="search" type="text" class="search-input" placeholder="Rechercher par titre ou contenu..." />
        <select v-model="filterType" class="filter-select">
          <option value="">Tous les types</option>
          <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
        </select>
      </div>

      <div v-if="filtered.length === 0" class="empty-state">
        <MessageSquare :size="40" class="empty-icon" />
        <p>Aucune communication trouvée</p>
      </div>

      <div v-else class="comm-grid">
        <div v-for="c in filtered" :key="c.id" class="comm-card-wrapper">
          <BaseCard>
            <div class="comm-header">
              <BaseBadge :variant="c.type === 'alerte' ? 'danger' : c.type === 'newsletter' ? 'success' : c.type === 'info' ? 'info' : 'default'">
                {{ c.type }}
              </BaseBadge>
              <div v-if="canManage" class="comm-actions">
                <button class="icon-btn" title="Modifier" @click="openEdit(c)"><Edit3 :size="14" /></button>
                <button class="icon-btn danger" title="Supprimer" @click="remove(c.id)"><Trash2 :size="14" /></button>
              </div>
            </div>
            <h3 class="comm-title">{{ c.titre }}</h3>
            <p class="comm-message">{{ truncate(c.message, 180) }}</p>
            <div class="comm-footer">
              <div class="comm-meta">
                <span class="meta-item"><User :size="13" /> {{ c.createur?.name || 'Anonyme' }}</span>
                <span class="meta-item"><Clock :size="13" /> {{ formatDate(c.created_at) }}</span>
                <span class="meta-item"><Users :size="13" /> {{ formatDestinataires(c.destinataires) }}</span>
              </div>
              <div class="comm-badges">
                <BaseBadge v-if="c.priorite === 'haute'" variant="danger">Haute</BaseBadge>
                <BaseBadge v-if="c.statut === 'envoye'" variant="success">Envoyé</BaseBadge>
                <BaseBadge v-else-if="c.statut === 'programme'" variant="warning">Programmé</BaseBadge>
                <BaseBadge v-else variant="default">Brouillon</BaseBadge>
                <span v-if="c.date_envoi && c.statut === 'programme'" class="meta-item schedule-hint">
                  <CalendarClock :size="13" /> {{ formatDate(c.date_envoi) }}
                </span>
              </div>
            </div>
          </BaseCard>
        </div>
      </div>
    </template>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-container">
          <div class="modal-header">
            <h3>{{ editingId ? 'Modifier' : 'Nouvelle' }} communication</h3>
            <button class="icon-btn" @click="showModal = false"><X :size="18" /></button>
          </div>
          <div class="modal-body">
            <label class="form-label">Titre</label>
            <input v-model="form.titre" type="text" class="form-input" placeholder="Titre de la communication" id="comm-titre" />

            <label class="form-label">Message</label>
            <textarea v-model="form.message" class="form-textarea" rows="5" placeholder="Votre message..." id="comm-message" />

            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Type</label>
                <select v-model="form.type" class="form-select">
                  <option v-for="opt in typeOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Priorité</label>
                <select v-model="form.priorite" class="form-select">
                  <option value="basse">Basse</option>
                  <option value="normale">Normale</option>
                  <option value="haute">Haute</option>
                </select>
              </div>
            </div>

            <label class="form-label">Destinataires</label>
            <div class="checkbox-group">
              <label v-for="role in roleOptions" :key="role.value" class="checkbox-item">
                <input type="checkbox" :checked="form.destinataires.includes(role.value)" @change="toggleDestinataire(role.value)" />
                <span>{{ role.label }}</span>
              </label>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Statut</label>
                <select v-model="form.statut" class="form-select">
                  <option value="brouillon">Brouillon</option>
                  <option value="envoye">Envoyer maintenant</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Programmer (optionnel)</label>
                <input v-model="form.date_envoi" type="datetime-local" class="form-input" />
              </div>
            </div>
            <p v-if="form.statut === 'envoye' && form.date_envoi" class="form-hint">
              La communication sera programmée à la date choisie
            </p>
          </div>
          <div class="modal-footer">
            <BaseButton variant="secondary" @click="showModal = false">Annuler</BaseButton>
            <BaseButton variant="primary" :disabled="saving" @click="save">{{ saving ? 'Envoi en cours...' : (editingId ? 'Enregistrer' : 'Créer') }}</BaseButton>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<style scoped>
.communication-page {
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
.toolbar {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.search-input {
  flex: 1;
  padding: 0.6rem 0.85rem;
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
.filter-select {
  padding: 0.55rem 0.7rem;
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
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-400);
}
.empty-icon { opacity: 0.4; }
.comm-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
  gap: 1rem;
}
@media (max-width: 768px) {
  .comm-grid { grid-template-columns: 1fr; }
}
.comm-card-wrapper :deep(.base-card) {
  padding: 1.25rem;
  display: flex;
  flex-direction: column;
  gap: 0.65rem;
}
.comm-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.comm-actions {
  display: flex;
  gap: 0.3rem;
  opacity: 0;
  transition: opacity var(--transition);
}
.comm-card-wrapper:hover .comm-actions { opacity: 1; }
.icon-btn {
  background: none;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  padding: 0.3rem;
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
.comm-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
  line-height: 1.3;
}
.comm-message {
  font-size: 0.88rem;
  color: var(--gray-600);
  line-height: 1.55;
  margin: 0;
}
.comm-footer {
  margin-top: 0.25rem;
  padding-top: 0.65rem;
  border-top: 1px solid var(--gray-100);
}
.comm-meta {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}
.comm-badges {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  flex-wrap: wrap;
  margin-top: 0.3rem;
}
.schedule-hint {
  font-size: 0.72rem;
  color: var(--warning);
}
.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  font-size: 0.78rem;
  color: var(--gray-500);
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
.form-hint { font-size: 0.78rem; color: var(--gray-500); margin: 0; }
.checkbox-group {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.checkbox-item {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.83rem;
  color: var(--gray-700);
  cursor: pointer;
  padding: 0.35rem 0.6rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  transition: all var(--transition);
}
.checkbox-item:has(input:checked) {
  border-color: var(--primary);
  background: var(--primary-surface);
  color: var(--primary);
}
.checkbox-item input { accent-color: var(--primary); }
.form-row {
  display: flex;
  gap: 0.75rem;
}
.form-group {
  flex: 1;
}
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  margin-top: 1.25rem;
  padding-top: 1rem;
  border-top: 1px solid var(--gray-100);
}
</style>
