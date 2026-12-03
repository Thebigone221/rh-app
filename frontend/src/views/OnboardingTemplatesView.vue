<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { LayoutTemplate, Plus, Edit3, Trash2 } from '@lucide/vue'

interface OnboardingTemplate {
  id: number
  titre: string
  description: string | null
  etapes: { titre: string; description?: string; duree_jours?: number }[]
  departement: string | null
  est_actif: boolean
  created_at: string
}

const templates = ref<OnboardingTemplate[]>([])
const loading = ref(false)
const showForm = ref(false)
const editing = ref<OnboardingTemplate | null>(null)
const form = ref({ titre: '', description: '', departement: '', etapes: [{ titre: '', description: '', duree_jours: 1 }], est_actif: true })
const saving = ref(false)

async function fetchTemplates() {
  loading.value = true
  try {
    const response = await api.get('/onboarding-templates')
    templates.value = response.data.data
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editing.value = null
  form.value = { titre: '', description: '', departement: '', etapes: [{ titre: '', description: '', duree_jours: 1 }], est_actif: true }
  showForm.value = true
}

function openEdit(t: OnboardingTemplate) {
  editing.value = t
  form.value = {
    titre: t.titre,
    description: t.description || '',
    departement: t.departement || '',
    etapes: t.etapes.length > 0 ? t.etapes.map(e => ({ titre: e.titre, description: e.description || '', duree_jours: e.duree_jours || 1 })) : [{ titre: '', description: '', duree_jours: 1 }],
    est_actif: t.est_actif,
  }
  showForm.value = true
}

function addEtape() {
  form.value.etapes.push({ titre: '', description: '', duree_jours: 1 })
}

function removeEtape(index: number) {
  form.value.etapes.splice(index, 1)
}

async function save() {
  saving.value = true
  try {
    if (editing.value) {
      await api.put(`/onboarding-templates/${editing.value.id}`, form.value)
    } else {
      await api.post('/onboarding-templates', form.value)
    }
    showForm.value = false
    await fetchTemplates()
  } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce template ?')) return
  await api.delete(`/onboarding-templates/${id}`)
  await fetchTemplates()
}

onMounted(fetchTemplates)
</script>

<template>
  <div class="templates-page">
    <div class="page-header">
      <div class="header-left">
        <LayoutTemplate :size="24" />
        <h1>Templates Onboarding</h1>
      </div>
      <button class="btn-primary" @click="openCreate">
        <Plus :size="16" />
        Nouveau template
      </button>
    </div>

    <div v-if="!showForm" class="templates-grid">
      <div v-if="loading" class="loading">Chargement...</div>
      <div v-else-if="templates.length === 0" class="empty">Aucun template</div>
      <div v-for="t in templates" :key="t.id" class="template-card">
        <div class="card-header">
          <h3>{{ t.titre }}</h3>
          <div class="card-actions">
            <button @click="openEdit(t)" title="Modifier"><Edit3 :size="14" /></button>
            <button @click="remove(t.id)" title="Supprimer"><Trash2 :size="14" /></button>
          </div>
        </div>
        <p v-if="t.description" class="card-desc">{{ t.description }}</p>
        <div class="card-meta">
          <span v-if="t.departement">{{ t.departement }}</span>
          <span class="badge" :class="t.est_actif ? 'active' : 'inactive'">{{ t.est_actif ? 'Actif' : 'Inactif' }}</span>
          <span>{{ t.etapes.length }} étapes</span>
        </div>
        <div class="etapes-list">
          <div v-for="(e, i) in t.etapes" :key="i" class="etape">
            <span class="etape-num">{{ i + 1 }}</span>
            <div class="etape-info">
              <strong>{{ e.titre }}</strong>
              <span v-if="e.description">{{ e.description }}</span>
            </div>
            <span v-if="e.duree_jours" class="etape-duree">{{ e.duree_jours }}j</span>
          </div>
        </div>
      </div>
    </div>

    <div v-if="showForm" class="form-card">
      <h2>{{ editing ? 'Modifier' : 'Nouveau' }} template</h2>
      <div class="form-group">
        <label>Titre</label>
        <input v-model="form.titre" type="text" required />
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea v-model="form.description" rows="2"></textarea>
      </div>
      <div class="form-group">
        <label>Département (optionnel)</label>
        <input v-model="form.departement" type="text" />
      </div>
      <div class="form-group">
        <label>
          <input v-model="form.est_actif" type="checkbox" />
          Actif
        </label>
      </div>
      <div class="etapes-section">
        <div class="etapes-header">
          <h3>Étapes</h3>
          <button class="btn-sm" @click="addEtape">+ Ajouter</button>
        </div>
        <div v-for="(e, i) in form.etapes" :key="i" class="etape-form">
          <div class="etape-form-row">
            <input v-model="e.titre" placeholder="Titre de l'étape" />
            <input v-model="e.duree_jours" type="number" min="0" placeholder="Jours" class="duree-input" />
            <button v-if="form.etapes.length > 1" @click="removeEtape(i)" class="btn-remove">×</button>
          </div>
          <textarea v-model="e.description" placeholder="Description (optionnelle)" rows="1"></textarea>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn-secondary" @click="showForm = false">Annuler</button>
        <button class="btn-primary" @click="save" :disabled="saving || !form.titre">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.templates-page { max-width: 900px; }
.page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem; }
.header-left { display: flex; align-items: center; gap: 0.75rem; }
.header-left h1 { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); margin: 0; }

.templates-grid { display: flex; flex-direction: column; gap: 1rem; }
.template-card { background: var(--background-card); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 1.25rem; }
.card-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 0.5rem; }
.card-header h3 { font-size: 1.05rem; font-weight: 600; margin: 0; }
.card-actions { display: flex; gap: 0.25rem; }
.card-actions button { background: transparent; border: none; color: var(--gray-400); cursor: pointer; padding: 0.25rem; border-radius: var(--radius-md); }
.card-actions button:hover { background: var(--gray-100); color: var(--gray-700); }
.card-desc { font-size: 0.85rem; color: var(--gray-600); margin-bottom: 0.75rem; }
.card-meta { display: flex; gap: 1rem; font-size: 0.8rem; color: var(--gray-500); margin-bottom: 1rem; }
.badge { padding: 2px 8px; border-radius: var(--radius-md); font-size: 0.7rem; font-weight: 600; }
.badge.active { background: var(--success-light); color: var(--success); }
.badge.inactive { background: var(--gray-100); color: var(--gray-500); }
.etapes-list { display: flex; flex-direction: column; gap: 4px; }
.etape { display: flex; align-items: flex-start; gap: 0.75rem; padding: 0.5rem; background: var(--gray-50); border-radius: var(--radius-sm); }
.etape-num { width: 22px; height: 22px; border-radius: 50%; background: var(--secondary); color: white; font-size: 0.7rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px; }
.etape-info { flex: 1; font-size: 0.8rem; }
.etape-info strong { display: block; color: var(--gray-800); }
.etape-info span { color: var(--gray-500); }
.etape-duree { font-size: 0.7rem; color: var(--gray-400); white-space: nowrap; }

.form-card { background: var(--background-card); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 1.5rem; max-width: 700px; }
.form-card h2 { font-size: 1.15rem; font-weight: 600; margin-bottom: 1.25rem; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-size: 0.85rem; font-weight: 500; margin-bottom: 0.35rem; color: var(--gray-700); }
.form-group input[type="text"], .form-group textarea { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-size: 0.85rem; }
.form-group input[type="checkbox"] { margin-right: 0.5rem; }

.etapes-section { margin: 1rem 0; }
.etapes-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem; }
.etapes-header h3 { font-size: 0.95rem; font-weight: 600; margin: 0; }
.etape-form { padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius-sm); margin-bottom: 0.5rem; }
.etape-form-row { display: flex; gap: 0.5rem; margin-bottom: 0.5rem; }
.etape-form-row input { flex: 1; padding: 0.4rem 0.6rem; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-size: 0.8rem; }
.duree-input { max-width: 80px !important; }
.etape-form textarea { width: 100%; padding: 0.4rem 0.6rem; border: 1px solid var(--gray-300); border-radius: var(--radius-sm); font-size: 0.8rem; resize: vertical; }
.btn-remove { background: transparent; border: none; color: var(--danger); cursor: pointer; font-size: 1.2rem; padding: 0 0.25rem; }

.form-actions { display: flex; gap: 0.75rem; justify-content: flex-end; margin-top: 1.5rem; }
.loading, .empty { text-align: center; padding: 2rem; color: var(--gray-500); }

.btn-primary { display: inline-flex; align-items: center; gap: 0.4rem; background: var(--secondary); color: white; border: none; padding: 0.5rem 1rem; border-radius: var(--radius-sm); font-size: 0.85rem; cursor: pointer; font-weight: 500; transition: background var(--transition); }
.btn-primary:hover { background: var(--info); }
.btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
.btn-secondary { display: inline-flex; align-items: center; gap: 0.4rem; background: var(--gray-100); color: var(--gray-700); border: 1px solid var(--gray-300); padding: 0.5rem 1rem; border-radius: var(--radius-sm); font-size: 0.85rem; cursor: pointer; }
.btn-sm { background: transparent; border: 1px solid var(--gray-300); color: var(--gray-600); padding: 0.25rem 0.5rem; border-radius: var(--radius-sm); font-size: 0.8rem; cursor: pointer; }
</style>
