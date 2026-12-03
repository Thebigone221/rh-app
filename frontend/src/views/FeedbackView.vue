<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { MessageSquare, Send, Trash2, Star } from '@lucide/vue'

interface Feedback {
  id: number
  emetteur: { id: number; name: string }
  destinataire: { id: number; full_name: string }
  message: string
  note: number | null
  type: string
  created_at: string
}

const items = ref<Feedback[]>([])
const employes = ref<{ id: number; full_name: string }[]>([])
const loading = ref(true)
const showForm = ref(false)
const form = ref({ destinataire_id: '' as string | number, message: '', note: '' as string | number, type: 'continu' })
const saving = ref(false)
const filterType = ref('')
const stats = ref({ moyenne: null as number | null, total: 0, par_type: {} as Record<string, number> })

const filteredItems = computed(() => {
  if (!filterType.value) return items.value
  return items.value.filter(f => f.type === filterType.value)
})

onMounted(async () => {
  try {
    const [fRes, eRes, sRes] = await Promise.allSettled([
      api.get('/feedbacks'),
      api.get('/employes'),
      api.get('/feedbacks/stats'),
    ])
    if (fRes.status === 'fulfilled') items.value = fRes.value.data.data ?? []
    if (eRes.status === 'fulfilled') employes.value = (eRes.value.data.data ?? eRes.value.data).map((e: { id: number; full_name: string }) => ({ id: e.id, full_name: e.full_name }))
    if (sRes.status === 'fulfilled') stats.value = sRes.value.data
  } finally { loading.value = false }
})

async function submit() {
  saving.value = true
  try {
    const payload = { ...form.value, note: form.value.note === '' ? null : form.value.note }
    const res = await api.post('/feedbacks', payload)
    items.value.unshift(res.data)
    showForm.value = false
    form.value = { destinataire_id: '', message: '', note: '', type: 'continu' }
  } catch { /* noop */ }
  finally { saving.value = false }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce feedback ?')) return
  try { await api.delete(`/feedbacks/${id}`); items.value = items.value.filter(f => f.id !== id) } catch { /* noop */ }
}

function timeAgo(date: string) {
  const diff = Date.now() - new Date(date).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return 'À l\'instant'
  if (mins < 60) return `Il y a ${mins} min`
  const hrs = Math.floor(mins / 60)
  if (hrs < 24) return `Il y a ${hrs}h`
  return new Date(date).toLocaleDateString('fr-FR')
}
</script>

<template>
  <div class="feedback-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Feedback continu</h2>
        <p class="page-subtitle">{{ stats.total }} feedback(s) • Moyenne {{ stats.moyenne || ' - ' }}/5</p>
      </div>
      <BaseButton variant="primary" @click="showForm = true">
        <Send :size="16" /> Donner un feedback
      </BaseButton>
    </div>

    <div class="stats-row">
      <BaseCard class="stat-card">
        <div class="stat-value">{{ stats.total }}</div>
        <div class="stat-label">Total feedbacks</div>
      </BaseCard>
      <BaseCard class="stat-card">
        <div class="stat-value">{{ stats.moyenne || ' - ' }}</div>
        <div class="stat-label">Note moyenne /5</div>
      </BaseCard>
      <BaseCard class="stat-card">
        <div class="stat-value">{{ Object.keys(stats.par_type).length }}</div>
        <div class="stat-label">Types de feedback</div>
      </BaseCard>
    </div>

    <div class="filter-bar">
      <select v-model="filterType" class="filter-select">
        <option value="">Tous les types</option>
        <option value="continu">Continu</option>
        <option value="1_1">1:1</option>
        <option value="360">360°</option>
      </select>
    </div>

    <div v-if="loading" class="loading-state"><div class="spinner" /> <span>Chargement...</span></div>

    <div v-else class="feed">
      <div v-for="f in filteredItems" :key="f.id" class="feedback-card">
        <div class="card-main">
          <div class="card-header">
            <span class="from-name">{{ f.emetteur?.name || '?' }}</span>
            <span class="arrow">→</span>
            <span class="to-name">{{ f.destinataire?.full_name }}</span>
            <BaseBadge size="sm" :variant="f.type === '360' ? 'info' : f.type === '1_1' ? 'warning' : 'default'">
              {{ f.type === '360' ? '360°' : f.type === '1_1' ? '1:1' : 'Continu' }}
            </BaseBadge>
          </div>
          <p class="card-message">{{ f.message }}</p>
          <div class="card-notes">
            <span v-if="f.note" class="note-stars">
              <Star v-for="i in 5" :key="i" :size="14" :class="{ filled: i <= (f.note || 0) }" />
              {{ f.note }}/5
            </span>
          </div>
          <div class="card-footer">
            <span class="card-time">{{ timeAgo(f.created_at) }}</span>
            <button class="btn-delete" @click="remove(f.id)"><Trash2 :size="13" /></button>
          </div>
        </div>
      </div>
      <div v-if="filteredItems.length === 0" class="empty-state">
        <MessageSquare :size="48" class="empty-icon" />
        <p>Aucun feedback trouvé</p>
      </div>
    </div>

    <BaseModal :show="showForm" title="Donner un feedback" @close="showForm = false">
      <div class="form-fields">
        <div class="field-group">
          <label class="input-label">Type</label>
          <select v-model="form.type" class="base-select">
            <option value="continu">Continu</option>
            <option value="1_1">1:1</option>
            <option value="360">360°</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Destinataire <span class="required">*</span></label>
          <select v-model="form.destinataire_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Note (1-5)</label>
          <select v-model="form.note" class="base-select">
            <option value="">- Pas de note -</option>
            <option v-for="n in 5" :key="n" :value="n">{{ n }} étoile(s)</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Message <span class="required">*</span></label>
          <textarea v-model="form.message" class="base-textarea" rows="3" placeholder="Votre feedback..."></textarea>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="submit" :disabled="saving || !form.destinataire_id || !form.message">
          {{ saving ? 'Envoi...' : 'Envoyer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.feedback-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.stat-card { padding: 1rem; display: flex; flex-direction: column; align-items: center; gap: 0.25rem; }
.stat-value { font-size: 2rem; font-weight: 800; color: var(--gray-900); }
.stat-label { font-size: 0.82rem; color: var(--gray-500); }
.filter-bar { display: flex; }
.filter-select { padding: 0.5rem 0.75rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.85rem; font-family: inherit; color: var(--gray-800); background: var(--surface-input); outline: none; cursor: pointer; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.feed { display: flex; flex-direction: column; gap: 0.75rem; }
.feedback-card { background: var(--background-card); border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 1rem; }
.card-header { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; flex-wrap: wrap; }
.from-name { font-weight: 700; color: var(--gray-800); }
.arrow { color: var(--gray-400); }
.to-name { font-weight: 600; color: var(--primary); }
.card-message { color: var(--gray-700); margin: 0 0 0.5rem; font-size: 0.88rem; line-height: 1.4; }
.card-notes { margin-bottom: 0.5rem; }
.note-stars { display: inline-flex; align-items: center; gap: 0.2rem; font-size: 0.8rem; color: var(--gray-500); }
.note-stars .filled { color: var(--warning); fill: var(--warning); }
.card-footer { display: flex; align-items: center; justify-content: space-between; }
.card-time { font-size: 0.78rem; color: var(--gray-400); }
.btn-delete { border: none; background: none; color: var(--gray-400); cursor: pointer; padding: 0.25rem; border-radius: var(--radius-md); }
.btn-delete:hover { background: var(--danger-light); color: var(--danger); }
.empty-state { text-align: center; padding: 3rem; color: var(--gray-400); }
.empty-icon { color: var(--gray-300); margin-bottom: 1rem; }
.form-fields { display: flex; flex-direction: column; gap: 1rem; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.required { color: var(--danger); }
.base-select, .base-textarea { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); outline: none; background: var(--surface-input); }
.base-select:focus, .base-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.base-textarea { resize: vertical; min-height: 60px; }
</style>
