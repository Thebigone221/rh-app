<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import { Plus, Briefcase, Pencil, Trash2 } from '@lucide/vue'

interface Departement {
  id: number
  nom: string
  description?: string
  responsable?: { id: number; name: string; full_name?: string; avatar_url?: string }
  employes_count?: number
}

const services = ref<Departement[]>([])
const loading = ref(true)
const showForm = ref(false)
const editing = ref<Departement | null>(null)
const form = ref({ nom: '', description: '' })
const saving = ref(false)

const stats = computed(() => [
  { label: 'Total services', value: services.value.length },
  { label: 'Total employés', value: services.value.reduce((s, d) => s + (d.employes_count || 0), 0) },
])

async function fetchServices() {
  loading.value = true
  try {
    const res = await api.get('/departements')
    services.value = res.data.data ?? res.data
  } catch {
    services.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = { nom: '', description: '' }
  showForm.value = true
}

function openEdit(d: Departement) {
  editing.value = d
  form.value = { nom: d.nom, description: d.description || '' }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    if (editing.value) {
      await api.put(`/departements/${editing.value.id}`, form.value)
    } else {
      await api.post('/departements', form.value)
    }
    showForm.value = false
    await fetchServices()
  } catch { /* noop */ }
  finally { saving.value = false }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce service ?')) return
  try {
    await api.delete(`/departements/${id}`)
    await fetchServices()
  } catch { /* noop */ }
}

function stringToColor(str: string): string {
  const palette = ['var(--danger)', 'var(--warning)', 'var(--info)', 'var(--success)', 'var(--primary)', 'var(--primary-light)']
  let hash = 0
  for (let i = 0; i < str.length; i++) hash = str.charCodeAt(i) + ((hash << 5) - hash)
  return palette[Math.abs(hash) % palette.length]!
}

onMounted(fetchServices)
</script>

<template>
  <div class="services-view">
    <header class="page-header">
      <div>
        <h1 class="page-title">Services</h1>
        <p class="page-subtitle">Gestion des services et départements</p>
      </div>
      <BaseButton variant="primary" @click="openCreate">
        <Plus :size="18" /> Nouveau service
      </BaseButton>
    </header>

    <div class="stats-row">
      <BaseStatCard v-for="stat in stats" :key="stat.label" :title="stat.label" :value="stat.value" icon="users" variant="primary" />
    </div>

    <div class="service-cards-row">
      <BaseCard v-for="service in services" :key="service.id" class="service-overview-card">
        <div class="overview-header">
          <div class="overview-icon" :style="{ background: 'color-mix(in srgb, ' + stringToColor(service.nom) + ' 12%, transparent)', color: stringToColor(service.nom) }">
            <Briefcase :size="22" />
          </div>
          <div class="overview-info">
            <h3 class="overview-name">{{ service.nom }}</h3>
            <p class="overview-desc">{{ service.description || '-' }}</p>
          </div>
        </div>
        <div class="overview-stats">
          <div class="overview-stat">
            <span class="overview-stat-value">{{ service.employes_count || 0 }}</span>
            <span class="overview-stat-label">Employés</span>
          </div>
          <div class="overview-stat">
            <span class="overview-stat-value">{{ service.responsable?.name || service.responsable?.full_name || '-' }}</span>
            <span class="overview-stat-label">Responsable</span>
          </div>
        </div>
      </BaseCard>
    </div>

    <BaseCard class="services-table-card">
      <div class="table-header">
        <h3 class="table-title">Liste des services</h3>
      </div>
      <div class="table-wrapper">
        <table class="services-table">
          <thead>
            <tr>
              <th>Service</th>
              <th>Description</th>
              <th>Responsable</th>
              <th>Employés</th>
              <th class="actions-col">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="service in services" :key="service.id" class="service-row">
              <td>
                <div class="service-name-cell">
                  <div class="service-dot" :style="{ background: stringToColor(service.nom) }"></div>
                  <span class="service-name-text">{{ service.nom }}</span>
                </div>
              </td>
              <td><span class="service-desc-text">{{ service.description || '-' }}</span></td>
              <td>
                <div class="responsible-cell">
                  <img v-if="service.responsable?.avatar_url" :src="service.responsable.avatar_url" :alt="service.responsable?.name || service.responsable?.full_name" class="responsible-avatar-img" />
                  <div v-else class="responsible-avatar" :style="{ background: stringToColor(service.responsable?.name || service.responsable?.full_name || '?') }">
                    {{ (service.responsable?.name?.[0] || service.responsable?.full_name?.[0] || '?').toUpperCase() }}
                  </div>
                  <span class="responsible-name">{{ service.responsable?.name || service.responsable?.full_name || '-' }}</span>
                </div>
              </td>
              <td><span class="employee-count-badge">{{ service.employes_count || 0 }}</span></td>
              <td class="actions-col">
                <div class="row-actions">
                  <button class="action-btn edit-btn" title="Modifier" @click="openEdit(service)"><Pencil :size="15" /></button>
                  <button class="action-btn delete-btn" title="Supprimer" @click="remove(service.id)"><Trash2 :size="15" /></button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <div v-if="!loading && services.length === 0" class="empty-state">
          <p class="empty-text">Aucun service trouvé</p>
        </div>
      </div>
    </BaseCard>

    <BaseModal :show="showForm" :title="editing ? 'Modifier le service' : 'Nouveau service'" @close="showForm = false">
      <div class="form-fields">
        <BaseInput v-model="form.nom" label="Nom du service" placeholder="Ex: Ressources Humaines" required />
        <div class="field-group">
          <label class="input-label">Description</label>
          <textarea v-model="form.description" class="base-textarea" rows="3" placeholder="Description du service"></textarea>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.nom">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.services-view { display: flex; flex-direction: column; gap: 1rem; }
.page-header { display: flex; justify-content: space-between; align-items: flex-start; }
.page-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 2rem; color: var(--text-primary); margin: 0; }
.page-subtitle { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.95rem; color: var(--text-secondary); margin: 0.25rem 0 0; }
.stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; margin-bottom: 0.5rem; }
.service-cards-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.25rem; }
.service-overview-card { border: 1px solid var(--border-light); transition: box-shadow 0.2s, transform 0.2s; }
.service-overview-card:hover { box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); transform: translateY(-2px); }
.overview-header { display: flex; gap: 0.85rem; margin-bottom: 1rem; }
.overview-icon { width: 44px; height: 44px; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.overview-name { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.95rem; font-weight: 700; color: var(--text-primary); margin: 0 0 0.2rem; }
.overview-desc { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.78rem; color: var(--text-secondary); margin: 0; line-height: 1.45; }
.overview-stats { display: flex; gap: 1.5rem; padding-top: 0.75rem; border-top: 1px solid var(--border-light); }
.overview-stat { display: flex; flex-direction: column; }
.overview-stat-value { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.95rem; font-weight: 700; color: var(--text-primary); }
.overview-stat-label { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.72rem; color: var(--text-muted); font-weight: 500; }
.services-table-card { padding: 0 !important; overflow: hidden; box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); }
.table-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.table-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 1rem; font-weight: 600; color: var(--text-primary); margin: 0; }
.table-wrapper { overflow-x: auto; }
.services-table { width: 100%; border-collapse: collapse; font-family: "Bricolage Grotesque", sans-serif; }
.services-table th { text-align: left; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; padding: 0.75rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.services-table td { padding: 0.85rem 1.5rem; border-bottom: 1px solid var(--border-light); vertical-align: middle; }
.service-row { transition: background 0.15s; }
.service-row:hover { background: var(--surface-hover); }
.actions-col { text-align: right; }
.service-name-cell { display: flex; align-items: center; gap: 0.65rem; }
.service-dot { width: 10px; height: 10px; border-radius: var(--radius-sm); flex-shrink: 0; }
.service-name-text { font-weight: 600; color: var(--text-primary); font-size: 0.88rem; }
.service-desc-text { color: var(--text-secondary); font-size: 0.83rem; max-width: 280px; display: block; }
.responsible-cell { display: flex; align-items: center; gap: 0.5rem; }
.responsible-avatar { width: 28px; height: 28px; border-radius: 50%; color: var(--primary-foreground); font-family: "Bricolage Grotesque", sans-serif; font-size: 0.72rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden; }
.responsible-avatar-img { width: 28px; height: 28px; border-radius: 50%; object-fit: cover; flex-shrink: 0; }
.responsible-name { font-weight: 500; color: var(--gray-700); font-size: 0.85rem; }
.employee-count-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 26px; padding: 0 0.5rem; border-radius: var(--radius-md); background: var(--gray-100); font-weight: 600; font-size: 0.83rem; color: var(--gray-700); }
.row-actions { display: flex; gap: 0.4rem; justify-content: flex-end; }
.action-btn { width: 32px; height: 32px; border-radius: var(--radius-md); border: 1px solid var(--gray-200); background: var(--background-card); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; color: var(--text-secondary); }
.action-btn:hover { border-color: transparent; }
.edit-btn:hover { background: var(--info-light); color: var(--info); }
.delete-btn:hover { background: var(--danger-light); color: var(--primary); }
.empty-state { text-align: center; padding: 2rem; color: var(--gray-400); }
.form-fields { display: flex; flex-direction: column; gap: 1rem; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.base-textarea { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); outline: none; resize: vertical; min-height: 60px; }
.base-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
@media (max-width: 1024px) { .stats-row, .service-cards-row { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 640px) { .stats-row, .service-cards-row { grid-template-columns: 1fr; } }
</style>
