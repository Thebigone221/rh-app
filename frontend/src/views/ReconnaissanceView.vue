<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Star, Send, Trash2, Award, Heart, Lightbulb, Crown, Smile } from '@lucide/vue'

interface Reconnaissance {
  id: number
  emetteur: { id: number; name: string }
  destinataire: { id: number; full_name: string }
  message: string
  badge: string
  created_at: string
}

interface Badge {
  code: string
  label: string
  icon: string
  description: string
}

const items = ref<Reconnaissance[]>([])
const badges = ref<Badge[]>([])
const employes = ref<{ id: number; full_name: string }[]>([])
const loading = ref(true)
const showForm = ref(false)
const form = ref({ destinataire_id: '' as string | number, message: '', badge: 'superstar' })
const saving = ref(false)

const badgeIcons: Record<string, typeof Star> = {
  superstar: Star, innovation: Lightbulb, team_spirit: Heart,
  leadership: Crown, client_satisfaction: Smile,
}

const badgeColors: Record<string, string> = {
  superstar: 'var(--warning)', innovation: 'var(--primary)', team_spirit: 'var(--danger)',
  leadership: 'var(--info)', client_satisfaction: 'var(--success)',
}

const recognitionsByEmploye = computed(() => {
  const map: Record<string, { employe: string; count: number; badges: string[] }> = {}
  items.value.forEach(r => {
    const key = r.destinataire.full_name
    if (!map[key]) map[key] = { employe: key, count: 0, badges: [] }
    map[key].count++
    if (!map[key].badges.includes(r.badge)) map[key].badges.push(r.badge)
  })
  return Object.values(map).sort((a, b) => b.count - a.count)
})

onMounted(async () => {
  try {
    const [recRes, badgeRes, empRes] = await Promise.all([
      api.get('/reconnaissances'),
      api.get('/reconnaissances/badges'),
      api.get('/employes'),
    ])
    items.value = recRes.data.data ?? []
    badges.value = badgeRes.data ?? []
    employes.value = (empRes.data.data ?? empRes.data).map((e: { id: number; full_name: string }) => ({ id: e.id, full_name: e.full_name }))
  } catch { /* noop */ }
  finally { loading.value = false }
})

async function submit() {
  saving.value = true
  try {
    const res = await api.post('/reconnaissances', form.value)
    items.value.unshift(res.data)
    showForm.value = false
    form.value = { destinataire_id: '', message: '', badge: 'superstar' }
  } catch { /* noop */ }
  finally { saving.value = false }
}

async function remove(id: number) {
  if (!confirm('Supprimer cette reconnaissance ?')) return
  try {
    await api.delete(`/reconnaissances/${id}`)
    items.value = items.value.filter(r => r.id !== id)
  } catch { /* noop */ }
}

function timeAgo(date: string) {
  const diff = Date.now() - new Date(date).getTime()
  const mins = Math.floor(diff / 60000)
  if (mins < 1) return 'À l\'instant'
  if (mins < 60) return `Il y a ${mins} min`
  const hrs = Math.floor(mins / 60)
  if (hrs < 24) return `Il y a ${hrs}h`
  const days = Math.floor(hrs / 24)
  if (days < 7) return `Il y a ${days}j`
  return new Date(date).toLocaleDateString('fr-FR')
}
</script>

<template>
  <div class="recognition-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Reconnaissances</h2>
        <p class="page-subtitle">Valorisez vos collaborateurs</p>
      </div>
      <BaseButton variant="primary" @click="showForm = true">
        <Send :size="16" /> Envoyer une reconnaissance
      </BaseButton>
    </div>

    <div class="stats-row">
      <BaseCard class="stat-card">
        <div class="stat-value">{{ items.length }}</div>
        <div class="stat-label">Reconnaissances</div>
      </BaseCard>
      <BaseCard class="stat-card">
        <div class="stat-value">{{ recognitionsByEmploye.length }}</div>
        <div class="stat-label">Employés reconnus</div>
      </BaseCard>
      <BaseCard class="stat-card">
        <div class="stat-value">{{ badges.length }}</div>
        <div class="stat-label">Badges disponibles</div>
      </BaseCard>
    </div>

    <div class="top-recognized">
      <h3 class="section-title">🏆 Top des employés reconnus</h3>
      <div class="top-list">
        <div v-for="(item, i) in recognitionsByEmploye.slice(0, 5)" :key="item.employe" class="top-item">
          <span class="top-rank">#{{ i + 1 }}</span>
          <span class="top-name">{{ item.employe }}</span>
          <span class="top-count">{{ item.count }} reconnaissance(s)</span>
          <span v-for="b in item.badges" :key="b" class="top-badge">{{ b }}</span>
        </div>
      </div>
    </div>

    <div v-if="loading" class="loading-state"><div class="spinner" /> <span>Chargement...</span></div>

    <div v-else class="feed">
      <div v-for="r in items" :key="r.id" class="recognition-card">
        <div class="card-badge" :style="{ background: 'color-mix(in srgb, ' + badgeColors[r.badge] + ' 12%, transparent)', color: badgeColors[r.badge], borderColor: 'color-mix(in srgb, ' + badgeColors[r.badge] + ' 40%, transparent)' }">
          <component :is="badgeIcons[r.badge] || Star" :size="20" />
          <span>{{ badges.find(b => b.code === r.badge)?.label || r.badge }}</span>
        </div>
        <div class="card-body">
          <div class="card-header">
            <strong>{{ r.emetteur?.name || 'Quelqu\'un' }}</strong>
            <span class="card-arrow">→</span>
            <strong>{{ r.destinataire?.full_name }}</strong>
          </div>
          <p class="card-message">"{{ r.message }}"</p>
          <div class="card-footer">
            <span class="card-time">{{ timeAgo(r.created_at) }}</span>
            <button class="btn-delete" @click="remove(r.id)" title="Supprimer"><Trash2 :size="13" /></button>
          </div>
        </div>
      </div>
      <div v-if="items.length === 0" class="empty-state">
        <Award :size="48" class="empty-icon" />
        <p>Aucune reconnaissance pour le moment. Soyez le premier à en envoyer une !</p>
      </div>
    </div>

    <BaseModal :show="showForm" title="Envoyer une reconnaissance" @close="showForm = false">
      <div class="form-fields">
        <div class="badge-selector">
          <label class="input-label">Badge</label>
          <div class="badge-options">
            <button v-for="b in badges" :key="b.code" class="badge-option" :class="{ selected: form.badge === b.code }"
              :style="{ borderColor: form.badge === b.code ? badgeColors[b.code] : 'var(--gray-200)' }"
              @click="form.badge = b.code">
              <span class="badge-emoji">{{ b.icon }}</span>
              <span class="badge-label">{{ b.label }}</span>
            </button>
          </div>
        </div>
        <div class="field-group">
          <label class="input-label">Employé <span class="required">*</span></label>
          <select v-model="form.destinataire_id" class="base-select">
            <option value="">-- Sélectionner --</option>
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Message <span class="required">*</span></label>
          <textarea v-model="form.message" class="base-textarea" rows="3" placeholder="Dites pourquoi vous reconnaissez cette personne..."></textarea>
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
.recognition-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.stat-card { padding: 1rem; display: flex; flex-direction: column; align-items: center; gap: 0.25rem; }
.stat-value { font-size: 2rem; font-weight: 800; color: var(--gray-900); }
.stat-label { font-size: 0.82rem; color: var(--gray-500); }
.section-title { font-size: 1rem; font-weight: 600; color: var(--gray-800); margin-bottom: 0.75rem; }
.top-list { display: flex; flex-direction: column; gap: 0.5rem; }
.top-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; background: var(--gray-50); border-radius: var(--radius-md); }
.top-rank { font-weight: 800; font-size: 0.85rem; color: var(--primary); min-width: 24px; }
.top-name { font-weight: 600; flex: 1; }
.top-count { font-size: 0.8rem; color: var(--gray-500); }
.top-badge { font-size: 0.72rem; padding: 0.15rem 0.4rem; background: var(--gray-100); border-radius: var(--radius-md); }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.feed { display: flex; flex-direction: column; gap: 0.75rem; }
.recognition-card { display: flex; gap: 1rem; background: var(--background-card); border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1rem; transition: box-shadow 0.15s; }
.recognition-card:hover { box-shadow: var(--shadow-sm); }
.card-badge { display: flex; align-items: center; gap: 0.4rem; padding: 0.35rem 0.7rem; border-radius: var(--radius-md); font-size: 0.78rem; font-weight: 600; border: 1px solid; white-space: nowrap; align-self: flex-start; }
.card-body { flex: 1; min-width: 0; }
.card-header { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; font-size: 0.9rem; }
.card-arrow { color: var(--gray-400); }
.card-message { font-style: italic; color: var(--gray-700); margin: 0 0 0.5rem; font-size: 0.88rem; }
.card-footer { display: flex; align-items: center; justify-content: space-between; }
.card-time { font-size: 0.78rem; color: var(--gray-400); }
.btn-delete { border: none; background: none; color: var(--gray-400); cursor: pointer; padding: 0.25rem; border-radius: var(--radius-md); }
.btn-delete:hover { background: var(--danger-light); color: var(--danger); }
.empty-state { text-align: center; padding: 3rem; color: var(--gray-400); }
.empty-icon { color: var(--gray-300); margin-bottom: 1rem; }
.form-fields { display: flex; flex-direction: column; gap: 1rem; }
.badge-selector { display: flex; flex-direction: column; gap: 0.5rem; }
.badge-options { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.badge-option { display: flex; align-items: center; gap: 0.4rem; padding: 0.5rem 0.75rem; border: 2px solid var(--gray-200); border-radius: var(--radius-md); background: var(--background-card); cursor: pointer; transition: all 0.15s; font-family: inherit; font-size: 0.82rem; }
.badge-option:hover { border-color: var(--primary); }
.badge-option.selected { border-color: var(--primary); background: var(--primary-surface); }
.badge-emoji { font-size: 1.2rem; }
.badge-label { font-weight: 600; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.required { color: var(--danger); }
.base-select, .base-textarea { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); outline: none; background: var(--surface-input); }
.base-select:focus, .base-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.base-textarea { resize: vertical; min-height: 60px; width: 100%; box-sizing: border-box; }
</style>
