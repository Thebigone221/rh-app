<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Route, Star, TrendingUp, ArrowRight, Plus, Edit3, Trash2, X } from '@lucide/vue'

interface Talent {
  id: number
  nom: string
  prenom: string
  full_name: string
  poste: string
  potentiel: string
  departement?: string
  avatar_url?: string
}

interface CarrierePlan {
  id: number
  employe_id: number
  employe: { id: number; full_name: string }
  poste_actuel: string
  poste_cible: string
  statut: string
  date_debut: string
  date_fin_prevue: string | null
  objectifs: string[]
  createur: { id: number; name: string }
}

interface EmployeOption {
  id: number
  full_name: string
  poste: string
}

const talents = ref<Talent[]>([])
const carrierePlans = ref<CarrierePlan[]>([])
const employes = ref<EmployeOption[]>([])
const loading = ref(true)
const showModal = ref(false)
const editingId = ref<number | null>(null)

const form = ref({
  employe_id: null as number | null,
  poste_actuel: '',
  poste_cible: '',
  statut: 'brouillon',
  date_debut: '',
  date_fin_prevue: '',
  objectifs_text: '',
})

const potentielColors: Record<string, 'success' | 'warning' | 'info' | 'danger'> = {
  eleve: 'success',
  moyen: 'warning',
  elevated: 'info',
  en_developpement: 'danger',
}

const potentielLabels: Record<string, string> = {
  eleve: 'Élevé',
  moyen: 'Moyen',
  elevated: 'Élevé',
  en_developpement: 'En développement',
}

const planStatutColors: Record<string, 'default' | 'success' | 'warning' | 'info' | 'danger'> = {
  brouillon: 'default',
  en_cours: 'info',
  termine: 'success',
  abandonne: 'danger',
}

const planStatutLabels: Record<string, string> = {
  brouillon: 'Brouillon',
  en_cours: 'En cours',
  termine: 'Terminé',
  abandonne: 'Abandonné',
}

function formatDate(d: string) {
  if (!d) return ''
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
}

onMounted(load)

async function load() {
  loading.value = true
  try {
    const [talRes, planRes, empRes] = await Promise.allSettled([
      api.get('/talents'),
      api.get('/career-plans?per_page=999'),
      api.get('/employes?per_page=999'),
    ])
    talents.value = talRes.status === 'fulfilled' ? (talRes.value.data.data ?? talRes.value.data ?? []) : []
    carrierePlans.value = planRes.status === 'fulfilled' ? (planRes.value.data.data ?? planRes.value.data ?? []) : []
    const emps = empRes.status === 'fulfilled' ? (empRes.value.data.data ?? empRes.value.data ?? []) : []
    employes.value = emps.map((e: { id: number; full_name?: string; name?: string; poste?: string }) => ({ id: e.id, full_name: e.full_name || e.name || '', poste: e.poste || '' }))
  } catch {
    talents.value = []
    carrierePlans.value = []
    employes.value = []
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.value = { employe_id: null, poste_actuel: '', poste_cible: '', statut: 'brouillon', date_debut: '', date_fin_prevue: '', objectifs_text: '' }
  showModal.value = true
}

function openEdit(p: CarrierePlan) {
  editingId.value = p.id
  form.value = {
    employe_id: p.employe_id,
    poste_actuel: p.poste_actuel,
    poste_cible: p.poste_cible,
    statut: p.statut,
    date_debut: p.date_debut.substring(0, 10),
    date_fin_prevue: p.date_fin_prevue ? p.date_fin_prevue.substring(0, 10) : '',
    objectifs_text: (p.objectifs || []).join('\n'),
  }
  showModal.value = true
}

function onEmployeChange() {
  const emp = employes.value.find(e => e.id === form.value.employe_id)
  if (emp && !editingId.value) {
    if (!form.value.poste_actuel) form.value.poste_actuel = emp.poste
  }
}

async function save() {
  try {
    const payload: Record<string, unknown> = {
      ...form.value,
      objectifs: form.value.objectifs_text ? form.value.objectifs_text.split('\n').filter(Boolean) : [],
    }
    payload.objectifs_text = undefined
    if (!payload.date_fin_prevue) { payload.date_fin_prevue = undefined }

    if (editingId.value) {
      await api.put(`/career-plans/${editingId.value}`, payload)
    } else {
      await api.post('/career-plans', payload)
    }
    showModal.value = false
    await load()
  } catch { /* noop */ }
}

async function remove(id: number) {
  if (!confirm('Supprimer ce plan de carrière ?')) return
  try {
    await api.delete(`/career-plans/${id}`)
    carrierePlans.value = carrierePlans.value.filter(p => p.id !== id)
  } catch { /* noop */ }
}

function canEdit(p: CarrierePlan): boolean {
  return p.statut !== 'termine'
}
</script>

<template>
  <div class="talent-page">
    <div class="page-heading">
      <div>
        <div class="heading-icon"><Route :size="20" /></div>
        <h2 class="page-title">Talents & Carrière</h2>
        <p class="page-subtitle">Gestion des talents et plans de carrière</p>
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <section class="section">
        <h3 class="section-title"><Star :size="18" /> Talents identifiés</h3>
        <div v-if="talents.length === 0" class="empty-state">
          <TrendingUp :size="40" class="empty-icon" />
          <p class="empty-title">Aucun talent identifié</p>
          <p class="empty-desc">Les talents seront ajoutés au fur et à mesure des évaluations.</p>
        </div>
        <div v-else class="talents-grid">
          <BaseCard v-for="t in talents" :key="t.id" class="talent-card">
            <div class="talent-header">
              <div class="talent-avatar">
                <img v-if="t.avatar_url" :src="t.avatar_url" :alt="t.full_name" class="talent-avatar-img" />
                <span v-else>{{ t.prenom?.charAt(0) }}{{ t.nom?.charAt(0) }}</span>
              </div>
              <div class="talent-info">
                <p class="talent-name">{{ t.full_name }}</p>
                <p class="talent-poste">{{ t.poste }}</p>
              </div>
            </div>
            <div class="talent-footer">
              <BaseBadge :variant="potentielColors[t.potentiel] || 'default'">
                {{ potentielLabels[t.potentiel] || t.potentiel }}
              </BaseBadge>
              <span v-if="t.departement" class="talent-dept">{{ t.departement }}</span>
            </div>
          </BaseCard>
        </div>
      </section>

      <section class="section">
        <div class="section-header">
          <h3 class="section-title"><Route :size="18" /> Plans de carrière</h3>
          <BaseButton variant="primary" size="sm" @click="openCreate">
            <Plus :size="14" /> Nouveau plan
          </BaseButton>
        </div>

        <div v-if="carrierePlans.length === 0" class="empty-state">
          <Route :size="40" class="empty-icon" />
          <p class="empty-title">Aucun plan de carrière</p>
          <p class="empty-desc">Créez des plans de carrière pour accompagner l'évolution de vos collaborateurs.</p>
        </div>

        <div v-else class="plans-list">
          <BaseCard v-for="p in carrierePlans" :key="p.id" class="plan-card">
            <div class="plan-top">
              <div class="plan-identity">
                <p class="plan-name">{{ p.employe?.full_name }}</p>
                <span class="plan-date">{{ formatDate(p.date_debut) }}</span>
              </div>
              <div class="plan-top-right">
                <BaseBadge :variant="planStatutColors[p.statut] || 'default'">
                  {{ planStatutLabels[p.statut] || p.statut }}
                </BaseBadge>
                <div class="plan-actions">
                  <button v-if="canEdit(p)" class="icon-btn" title="Modifier" @click="openEdit(p)"><Edit3 :size="14" /></button>
                  <button class="icon-btn danger" title="Supprimer" @click="remove(p.id)"><Trash2 :size="14" /></button>
                </div>
              </div>
            </div>
            <div class="plan-path">
              <span class="path-step">{{ p.poste_actuel }}</span>
              <ArrowRight :size="16" class="path-arrow" />
              <span class="path-step target">{{ p.poste_cible }}</span>
            </div>
            <div v-if="p.objectifs?.length" class="plan-objectifs">
              <div v-for="(obj, i) in p.objectifs" :key="i" class="objectif-item">{{ obj }}</div>
            </div>
            <div v-if="p.date_fin_prevue" class="plan-fin">Fin prévue : {{ formatDate(p.date_fin_prevue) }}</div>
          </BaseCard>
        </div>
      </section>
    </template>

    <teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-content">
          <div class="modal-header">
            <h3>{{ editingId ? 'Modifier' : 'Nouveau' }} plan de carrière</h3>
            <button class="modal-close" @click="showModal = false"><X :size="20" /></button>
          </div>
          <div class="modal-body">
            <div class="form-field">
              <label>Employé</label>
              <select v-model="form.employe_id" class="form-select" @change="onEmployeChange">
                <option :value="null" disabled>Sélectionner un employé</option>
                <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} - {{ e.poste }}</option>
              </select>
            </div>
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Poste actuel</label>
                <input v-model="form.poste_actuel" class="form-input" placeholder="Intitulé du poste actuel" />
              </div>
              <div class="form-field flex-1">
                <label>Poste cible</label>
                <input v-model="form.poste_cible" class="form-input" placeholder="Poste visé" />
              </div>
            </div>
            <div class="form-row">
              <div class="form-field flex-1">
                <label>Date début</label>
                <input v-model="form.date_debut" type="date" class="form-input" />
              </div>
              <div class="form-field flex-1">
                <label>Date fin prévue</label>
                <input v-model="form.date_fin_prevue" type="date" class="form-input" />
              </div>
              <div class="form-field flex-1">
                <label>Statut</label>
                <select v-model="form.statut" class="form-select">
                  <option value="brouillon">Brouillon</option>
                  <option value="en_cours">En cours</option>
                  <option value="termine">Terminé</option>
                  <option value="abandonne">Abandonné</option>
                </select>
              </div>
            </div>
            <div class="form-field">
              <label>Objectifs (un par ligne)</label>
              <textarea v-model="form.objectifs_text" class="form-textarea" rows="4" placeholder="Saisissez les objectifs, un par ligne..." />
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-cancel" @click="showModal = false">Annuler</button>
            <button class="btn-save" @click="save">{{ editingId ? 'Enregistrer' : 'Créer' }}</button>
          </div>
        </div>
      </div>
    </teleport>
  </div>
</template>

<style scoped>
.talent-page { display: flex; flex-direction: column; gap: 1.5rem; }
.page-heading { display: flex; align-items: flex-start; justify-content: space-between; }
.heading-icon {
  width: 42px; height: 42px; border-radius: var(--radius-sm);
  display: flex; align-items: center; justify-content: center;
  background: var(--primary-surface); color: var(--primary); margin-bottom: 0.5rem;
}
.page-title {
  font-family: "Bricolage Grotesque", sans-serif; font-size: 1.6rem;
  font-weight: 400; color: var(--gray-900); margin: 0; letter-spacing: -0.01em;
}
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.2rem; }
.section { display: flex; flex-direction: column; gap: 0.85rem; }
.section-header { display: flex; align-items: center; justify-content: space-between; }
.section-title { display: flex; align-items: center; gap: 0.5rem; font-size: 1.05rem; font-weight: 600; color: var(--gray-800); margin: 0; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 2.5rem 1rem; text-align: center; }
.empty-icon { color: var(--gray-300); margin-bottom: 0.75rem; }
.empty-title { font-size: 1rem; font-weight: 600; color: var(--gray-700); margin: 0 0 0.25rem; }
.empty-desc { font-size: 0.85rem; color: var(--gray-400); margin: 0; max-width: 340px; }
.talents-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
.talent-card { display: flex; flex-direction: column; gap: 0.85rem; }
.talent-header { display: flex; align-items: center; gap: 0.75rem; }
.talent-avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--primary-surface); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.85rem; flex-shrink: 0; overflow: hidden; }
.talent-avatar-img { width: 100%; height: 100%; object-fit: cover; }
.talent-info { flex: 1; min-width: 0; }
.talent-name { font-size: 0.95rem; font-weight: 600; color: var(--gray-900); margin: 0; }
.talent-poste { font-size: 0.82rem; color: var(--gray-500); margin: 0.1rem 0 0; }
.talent-footer { display: flex; align-items: center; justify-content: space-between; }
.talent-dept { font-size: 0.78rem; color: var(--gray-400); }
.plans-list { display: flex; flex-direction: column; gap: 0.75rem; }
.plan-card { display: flex; flex-direction: column; gap: 0.6rem; }
.plan-top { display: flex; align-items: flex-start; justify-content: space-between; }
.plan-top-right { display: flex; align-items: center; gap: 0.5rem; }
.plan-actions { display: flex; gap: 0.2rem; opacity: 0; transition: opacity 0.15s; }
.plan-card:hover .plan-actions { opacity: 1; }
.plan-identity { display: flex; flex-direction: column; }
.plan-name { font-size: 0.95rem; font-weight: 600; color: var(--gray-900); margin: 0; }
.plan-date { font-size: 0.78rem; color: var(--gray-400); margin-top: 0.15rem; }
.plan-path { display: flex; align-items: center; gap: 0.6rem; }
.path-step { padding: 0.3rem 0.75rem; background: var(--gray-100); border-radius: var(--radius-sm); font-size: 0.82rem; font-weight: 500; color: var(--gray-700); }
.path-step.target { background: var(--primary-surface); color: var(--primary); font-weight: 600; }
.path-arrow { color: var(--gray-400); flex-shrink: 0; }
.plan-objectifs { display: flex; flex-direction: column; gap: 0.25rem; }
.objectif-item { font-size: 0.82rem; color: var(--gray-600); padding-left: 1rem; position: relative; }
.objectif-item::before { content: ''; position: absolute; left: 0; top: 0.45rem; width: 5px; height: 5px; border-radius: 50%; background: var(--primary); }
.plan-fin { font-size: 0.78rem; color: var(--gray-400); }

.icon-btn {
  background: none; border: 1px solid var(--gray-200); border-radius: var(--radius-sm);
  padding: 0.3rem; cursor: pointer; color: var(--gray-500);
  display: flex; align-items: center; justify-content: center;
  transition: all var(--transition);
}
.icon-btn:hover { background: var(--primary-surface); color: var(--primary); border-color: var(--primary); }
.icon-btn.danger:hover { background: var(--danger-light); color: var(--danger); border-color: var(--danger); }

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 600px; max-width: 95vw; max-height: 90vh; overflow-y: auto; box-shadow: 0 8px 30px rgba(0,0,0,.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--gray-900); }
.modal-close { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 4px; border-radius: var(--radius-md); }
.modal-close:hover { background: var(--gray-50); color: var(--gray-800); }
.modal-body { padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.85rem; }
.form-field label { display: block; font-size: 0.8rem; font-weight: 600; color: var(--gray-700); margin-bottom: 0.25rem; }
.form-input, .form-select, .form-textarea {
  width: 100%; padding: 0.5rem 0.75rem; border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm); font-size: 0.88rem; font-family: inherit;
  color: var(--text-primary); background: var(--surface-input); transition: border-color var(--transition); box-sizing: border-box;
}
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
