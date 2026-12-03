<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Search, FileText, FolderOpen, Trash2, File, Award, BookOpen, ClipboardList, Plus } from '@lucide/vue'

const auth = useAuthStore()
const canManage = computed(() => auth.hasAnyRole(['Admin', 'RH']))

interface EmployeSource {
  id: number
  full_name: string
}

interface Document {
  id: number
  nom: string
  extension: string | null
  categorie: string
  employe?: { id: number; full_name: string } | null
  employe_id: number
  created_at: string
  taille: string | null
}

const documents = ref<Document[]>([])
const employes = ref<{ id: number; full_name: string }[]>([])
const loading = ref(true)
const activeTab = ref<string>('all')
const searchQuery = ref('')
const showForm = ref(false)
const editing = ref<Document | null>(null)
const form = ref({ nom: '', categorie: 'Contrat', employe_id: '' as string | number, taille: '', extension: '.pdf' })
const saving = ref(false)

const tabs = computed(() => {
  const cats = ['all', 'Contrat', 'Bulletin', 'Administratif', 'Formation']
  const counts: Record<string, number> = { all: documents.value.length }
  cats.slice(1).forEach(c => { counts[c] = documents.value.filter(d => d.categorie === c).length })
  return cats.map(key => ({
    key,
    label: key === 'all' ? 'Tous' : key,
    icon: key === 'all' ? File : key === 'Contrat' ? ClipboardList : key === 'Bulletin' ? Award : key === 'Administratif' ? FolderOpen : BookOpen,
    count: counts[key] || 0,
  }))
})

const filteredDocuments = computed(() => {
  let list = documents.value
  if (activeTab.value !== 'all') list = list.filter(d => d.categorie === activeTab.value)
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase()
    list = list.filter(d => d.nom.toLowerCase().includes(q) || (d.employe?.full_name || '').toLowerCase().includes(q))
  }
  return list
})

const typeBadgeMap: Record<string, 'danger' | 'warning' | 'info' | 'success' | 'default'> = {
  Contrat: 'danger', Bulletin: 'warning', Administratif: 'info', Formation: 'success',
}

onMounted(async () => {
  try {
    const [docRes, empRes] = await Promise.allSettled([
      api.get('/documents'),
      api.get('/employes'),
    ])
    if (docRes.status === 'fulfilled') documents.value = docRes.value.data.data ?? docRes.value.data ?? []
    if (empRes.status === 'fulfilled') {
      employes.value = (empRes.value.data.data ?? empRes.value.data).map((e: EmployeSource) => ({ id: e.id, full_name: e.full_name }))
    }
  } catch {
    documents.value = []
  } finally {
    loading.value = false
  }
})

function openCreate() {
  editing.value = null
  form.value = { nom: '', categorie: 'Contrat', employe_id: '', taille: '', extension: '.pdf' }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (payload.employe_id === '') payload.employe_id = null
    if (payload.taille === '') payload.taille = null
    if (editing.value) {
      await api.put(`/documents/${editing.value.id}`, payload)
    } else {
      await api.post('/documents', payload)
    }
    showForm.value = false
    const res = await api.get('/documents')
    documents.value = res.data.data ?? res.data ?? []
  } catch { /* noop */ }
  finally { saving.value = false }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce document ?')) return
  try {
    await api.delete(`/documents/${id}`)
    documents.value = documents.value.filter(d => d.id !== id)
  } catch { /* noop */ }
}

function formatDate(dateStr: string) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('fr-FR')
}
</script>

<template>
  <div class="documents-view">
    <header class="page-header">
      <div>
        <h1 class="page-title">Documents</h1>
        <p class="page-subtitle">Gestion électronique des documents</p>
      </div>
      <div class="header-actions">
        <BaseButton v-if="canManage" variant="primary" @click="openCreate">
          <Plus :size="18" /> Nouveau document
        </BaseButton>
      </div>
    </header>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <div class="category-tabs">
        <button v-for="tab in tabs" :key="tab.key" class="tab-btn" :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
          <component :is="tab.icon" :size="16" />
          {{ tab.label }}
          <span class="tab-count">{{ tab.count }}</span>
        </button>
      </div>

      <BaseCard class="documents-table-card">
        <div class="table-header">
          <h3 class="table-title">
            {{ tabs.find(t => t.key === activeTab)?.label || 'Tous' }}
            <span class="table-count">({{ filteredDocuments.length }} documents)</span>
          </h3>
          <div class="search-box">
            <Search :size="16" class="search-icon" />
            <input v-model="searchQuery" type="text" placeholder="Rechercher un document..." class="search-input" />
          </div>
        </div>

        <div class="table-wrapper">
          <table class="documents-table">
            <thead>
              <tr>
                <th>Nom du fichier</th>
                <th>Type</th>
                <th>Employé</th>
                <th>Date</th>
                <th>Taille</th>
                <th class="actions-col">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="doc in filteredDocuments" :key="doc.id" class="doc-row">
                <td>
                  <div class="file-info">
                    <div class="file-icon icon-doc"><FileText :size="18" /></div>
                    <div>
                      <span class="file-name">{{ doc.nom }}</span>
                      <span class="file-ext">{{ doc.extension || '' }}</span>
                    </div>
                  </div>
                </td>
                <td><BaseBadge :variant="typeBadgeMap[doc.categorie] || 'default'">{{ doc.categorie }}</BaseBadge></td>
                <td><span class="employee-name">{{ doc.employe?.full_name || '-' }}</span></td>
                <td><span class="date-text">{{ formatDate(doc.created_at) }}</span></td>
                <td><span class="size-text">{{ doc.taille || '-' }}</span></td>
                <td class="actions-col">
                  <div class="row-actions">
                    <button v-if="canManage" class="action-btn delete-btn" title="Supprimer" @click="remove(doc.id)"><Trash2 :size="16" /></button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <div v-if="filteredDocuments.length === 0" class="empty-state">
            <FolderOpen :size="48" class="empty-icon" />
            <p class="empty-text">Aucun document trouvé</p>
            <p class="empty-sub">Créez un nouveau document</p>
          </div>
        </div>
      </BaseCard>
    </template>

    <BaseModal :show="showForm" :title="'Nouveau document'" @close="showForm = false">
      <div class="form-fields">
        <BaseInput v-model="form.nom" label="Nom du document" placeholder="Ex: Contrat_Amir" required />
        <div class="field-group">
          <label class="input-label">Catégorie</label>
          <select v-model="form.categorie" class="base-select">
            <option value="Contrat">Contrat</option>
            <option value="Bulletin">Bulletin</option>
            <option value="Administratif">Administratif</option>
            <option value="Formation">Formation</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Employé</label>
          <select v-model="form.employe_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <BaseInput v-model="form.extension" label="Extension" placeholder="Ex: .pdf" />
        <BaseInput v-model="form.taille" label="Taille" placeholder="Ex: 245 Ko" />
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
.documents-view { display: flex; flex-direction: column; gap: 1rem; }
.page-header { display: flex; justify-content: space-between; align-items: flex-start; }
.page-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 2rem; color: var(--gray-900); margin: 0; }
.page-subtitle { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.95rem; color: var(--gray-500); margin: 0.25rem 0 0; }
.header-actions { display: flex; gap: 0.75rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.category-tabs { display: flex; gap: 0.5rem; flex-wrap: wrap; }
.tab-btn { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.85rem; font-weight: 500; padding: 0.5rem 1rem; border-radius: var(--radius-md); border: 1px solid var(--gray-200); background: var(--background-card); color: var(--gray-600); cursor: pointer; display: flex; align-items: center; gap: 0.4rem; transition: all 0.2s; }
.tab-btn:hover { border-color: var(--primary); color: var(--primary); }
.tab-btn.active { background: var(--primary); color: white; border-color: var(--primary); }
.tab-count { font-size: 0.75rem; background: rgba(0, 0, 0, 0.08); border-radius: var(--radius-md); padding: 0.1rem 0.45rem; font-weight: 600; }
.tab-btn.active .tab-count { background: rgba(255, 255, 255, 0.25); }
.documents-table-card { padding: 0 !important; overflow: hidden; }
.table-header { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--gray-100); }
.table-title { font-family: "Bricolage Grotesque", sans-serif; font-size: 1rem; font-weight: 600; color: var(--text-primary); margin: 0; }
.table-count { font-weight: 400; color: var(--text-muted); }
.search-box { position: relative; display: flex; align-items: center; }
.search-icon { position: absolute; left: 0.75rem; color: var(--gray-400); pointer-events: none; }
.search-input { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.85rem; padding: 0.5rem 0.75rem 0.5rem 2.25rem; border: 1px solid var(--gray-300); border-radius: var(--radius-md); outline: none; width: 260px; transition: border-color 0.2s; background: var(--surface-input); color: var(--gray-900); }
.search-input:focus { border-color: var(--primary); }
.table-wrapper { overflow-x: auto; }
.documents-table { width: 100%; border-collapse: collapse; font-family: "Bricolage Grotesque", sans-serif; }
.documents-table th { text-align: left; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.04em; padding: 0.75rem 1.5rem; border-bottom: 1px solid var(--gray-100); }
.documents-table td { padding: 0.85rem 1.5rem; border-bottom: 1px solid var(--gray-50); vertical-align: middle; }
.doc-row { transition: background 0.15s; }
.doc-row:hover { background: var(--surface-hover); }
.actions-col { text-align: right; }
.file-info { display: flex; align-items: center; gap: 0.75rem; }
.file-icon { width: 36px; height: 36px; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.icon-doc { background: var(--danger-light); color: var(--primary); }
.file-name { font-weight: 600; color: var(--text-primary); font-size: 0.88rem; display: block; }
.file-ext { font-size: 0.75rem; color: var(--text-muted); }
.employee-name { font-weight: 500; color: var(--gray-700); font-size: 0.85rem; }
.date-text { color: var(--text-secondary); font-size: 0.85rem; }
.size-text { color: var(--text-secondary); font-size: 0.85rem; }
.row-actions { display: flex; gap: 0.4rem; justify-content: flex-end; }
.action-btn { width: 32px; height: 32px; border-radius: var(--radius-md); border: 1px solid var(--gray-200); background: var(--background-card); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s; color: var(--gray-500); }
.action-btn:hover { border-color: transparent; }
.download-btn:hover { background: var(--info-light); color: var(--info); }
.delete-btn:hover { background: var(--danger-light); color: var(--danger); }
.empty-state { text-align: center; padding: 3rem 1.5rem; }
.empty-icon { color: var(--gray-300); margin-bottom: 1rem; }
.empty-text { font-family: "Bricolage Grotesque", sans-serif; font-size: 1rem; font-weight: 600; color: var(--text-secondary); margin: 0 0 0.25rem; }
.empty-sub { font-family: "Bricolage Grotesque", sans-serif; font-size: 0.85rem; color: var(--text-muted); margin: 0; }
.form-fields { display: flex; flex-direction: column; gap: 1rem; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.base-select { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); transition: border-color 0.15s, box-shadow 0.15s; outline: none; background: var(--surface-input); cursor: pointer; }
.base-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
</style>
