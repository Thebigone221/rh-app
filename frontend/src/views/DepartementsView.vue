<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Plus, Edit3, Trash2, Building2, X } from '@lucide/vue'

interface Departement {
  id: number
  nom: string
  description: string | null
  employes_count?: number
  responsable?: { id: number; name: string; email?: string; avatar_url?: string } | null
}

interface UserItem {
  id: number
  name: string
  email: string
  avatar_url?: string
}

interface EmployeSource {
  id: number
  full_name: string
  email: string
}

const deps = ref<Departement[]>([])
const users = ref<UserItem[]>([])
const loading = ref(true)
const showModal = ref(false)
const editing = ref<Departement | null>(null)
const form = ref({ nom: '', description: '', responsable_id: '' as string | number })
const saving = ref(false)

async function fetch() {
  loading.value = true
  try {
    const res = await api.get('/departements')
    deps.value = res.data.data ?? res.data
  } finally {
    loading.value = false
  }
}

async function fetchUsers() {
  try {
    const res = await api.get('/employes', { params: { per_page: 100 } })
    users.value = (res.data.data ?? res.data ?? []).map((e: EmployeSource) => ({ id: e.id, name: e.full_name, email: e.email }))
  } catch {
    users.value = []
  }
}

function openCreate() {
  editing.value = null
  form.value = { nom: '', description: '', responsable_id: '' }
  showModal.value = true
}

function openEdit(d: Departement) {
  editing.value = d
  form.value = {
    nom: d.nom,
    description: d.description || '',
    responsable_id: d.responsable?.id ?? '',
  }
  showModal.value = true
}

async function save() {
  saving.value = true
  try {
    const payload = {
      nom: form.value.nom,
      description: form.value.description || null,
      responsable_id: form.value.responsable_id ? Number(form.value.responsable_id) : null,
    }
    if (editing.value) {
      await api.put(`/departements/${editing.value.id}`, payload)
    } else {
      await api.post('/departements', payload)
    }
    showModal.value = false
    await fetch()
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    alert(err.response?.data?.message || "Erreur")
  } finally {
    saving.value = false
  }
}

async function remove(d: Departement) {
  const msg = d.employes_count && d.employes_count > 0
    ? `Supprimer "${d.nom}" (${d.employes_count} employé(s) seront orphelins) ?`
    : `Supprimer "${d.nom}" ?`
  if (!confirm(msg)) return
  try {
    await api.delete(`/departements/${d.id}`)
    await fetch()
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    alert(err.response?.data?.message || "Erreur")
  }
}

onMounted(async () => {
  await Promise.all([fetch(), fetchUsers()])
})
</script>

<template>
  <div class="departements-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">
          <Building2 :size="24" class="title-icon" />
          Départements
        </h2>
        <p class="page-subtitle">
          {{ deps.length }} département(s) ·
          {{ deps.reduce((s, d) => s + (d.employes_count || 0), 0) }} employé(s)
        </p>
      </div>
      <BaseButton variant="primary" @click="openCreate">
        <Plus :size="18" />
        Nouveau
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <div v-else class="dep-grid">
      <div v-for="d in deps" :key="d.id" class="dep-card">
        <div class="dep-header">
          <div class="dep-name-row">
            <h3>{{ d.nom }}</h3>
            <span class="dep-count-badge">{{ d.employes_count ?? 0 }} employé(s)</span>
          </div>
          <div class="dep-actions">
            <button class="icon-btn" @click="openEdit(d)" title="Modifier"><Edit3 :size="14" /></button>
            <button class="icon-btn danger" @click="remove(d)" title="Supprimer"><Trash2 :size="14" /></button>
          </div>
        </div>
        <p v-if="d.description" class="dep-desc">{{ d.description }}</p>
          <div v-if="d.responsable" class="dep-responsable">
            <div class="respo-avatar">
              <img v-if="d.responsable.avatar_url" :src="d.responsable.avatar_url" :alt="d.responsable.name" class="respo-avatar-img" />
              <span v-else>{{ d.responsable.name.charAt(0).toUpperCase() }}</span>
            </div>
          <div class="respo-info">
            <span class="respo-name">{{ d.responsable.name }}</span>
            <span class="respo-label">Responsable</span>
          </div>
        </div>
        <div v-else class="dep-responsable absent">
          <span class="respo-label">Aucun responsable</span>
        </div>
      </div>
      <div v-if="deps.length === 0" class="empty-state">Aucun département</div>
    </div>

    <Teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-content">
          <div class="modal-header">
            <h3>{{ editing ? 'Modifier' : 'Nouveau' }} département</h3>
            <button class="modal-close" @click="showModal = false"><X :size="20" /></button>
          </div>
          <div class="modal-body">
            <div class="field">
              <label>Nom <span class="required">*</span></label>
              <input v-model="form.nom" placeholder="Ex: Informatique" />
            </div>
            <div class="field">
              <label>Description</label>
              <textarea v-model="form.description" rows="2" placeholder="Optionnelle"></textarea>
            </div>
            <div class="field">
              <label>Responsable</label>
              <select v-model="form.responsable_id">
                <option value="">-- Aucun --</option>
                <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-cancel" @click="showModal = false">Annuler</button>
            <button class="btn-generate" @click="save" :disabled="saving || !form.nom">
              {{ saving ? '...' : 'Enregistrer' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.departements-page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); display: flex; align-items: center; gap: 0.5rem; }
.title-icon { color: var(--primary); }
.page-subtitle { font-size: 0.88rem; color: var(--gray-500); margin-top: 0.25rem; }

.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.dep-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1rem; }
.dep-card { background: var(--background-card); border-radius: var(--radius-md); padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid var(--gray-100); }
.dep-header { display: flex; justify-content: space-between; align-items: flex-start; }
.dep-name-row { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
.dep-name-row h3 { margin: 0; font-size: 1rem; color: var(--primary); }
.dep-count-badge { font-size: 0.72rem; color: var(--gray-500); background: var(--gray-50); padding: 0.15rem 0.5rem; border-radius: var(--radius-md); white-space: nowrap; }
.dep-actions { display: flex; gap: 0.25rem; }
.icon-btn { background: none; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.3rem; cursor: pointer; color: var(--gray-500); display: flex; }
.icon-btn:hover { background: var(--gray-50); color: var(--primary); }
.icon-btn.danger:hover { color: var(--danger); border-color: var(--danger); }
.dep-desc { color: var(--gray-600); font-size: 0.85rem; margin: 0.5rem 0; }

.dep-responsable { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.75rem; padding: 0.5rem 0.75rem; background: var(--primary-surface); border-radius: var(--radius-md); border: 1px solid rgba(var(--primary-r), 0.2); }
.dep-responsable.absent { background: var(--gray-50); border-color: var(--gray-100); }
.respo-avatar { width: 28px; height: 28px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.75rem; flex-shrink: 0; overflow: hidden; }
.respo-avatar-img { width: 100%; height: 100%; object-fit: cover; }
.respo-info { display: flex; flex-direction: column; }
.respo-name { font-weight: 600; font-size: 0.82rem; color: var(--gray-800); }
.respo-label { font-size: 0.72rem; color: var(--gray-400); }

.empty-state { grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--gray-400); }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 90%; max-width: 480px; box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.05rem; color: var(--gray-900); }
.modal-close { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 0; display: flex; }
.modal-close:hover { color: var(--gray-900); }
.modal-body { padding: 1.25rem 1.5rem; }
.field { margin-bottom: 1rem; }
.field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.field .required { color: var(--danger); }
.field input, .field select, .field textarea { width: 100%; padding: 0.55rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; box-sizing: border-box; }
.field input:focus, .field select:focus, .field textarea:focus { outline: none; border-color: var(--primary); }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-light); }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.88rem; color: var(--text-secondary); font-family: inherit; }
.btn-generate { padding: 0.5rem 1.25rem; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.88rem; font-family: inherit; }
.btn-generate:hover:not(:disabled) { background: var(--primary-dark); }
.btn-generate:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
