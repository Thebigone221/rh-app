<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Edit3, Trash2, Link, Unlink } from '@lucide/vue'

interface Skill {
  id: number
  nom: string
  categorie: string
  description: string | null
  employes?: { id: number; full_name: string; pivot: { niveau: string; certifie: boolean } }[]
}

const skills = ref<Skill[]>([])
const categories = ref<string[]>([])
const loading = ref(true)
const showForm = ref(false)
const editing = ref<Skill | null>(null)
const form = ref({ nom: '', categorie: '', description: '' })
const saving = ref(false)

const showAttach = ref(false)
const attachForm = ref({ employe_id: '' as string | number, skill_id: '' as string | number, niveau: 'intermediaire', certifie: false })
const employes = ref<{ id: number; full_name: string }[]>([])

const niveauColors: Record<string, 'default' | 'info' | 'warning' | 'success'> = {
  debutant: 'default', intermediaire: 'info', avance: 'warning', expert: 'success',
}

async function fetch() {
  loading.value = true
  try {
    const [sRes, cRes, eRes] = await Promise.allSettled([
      api.get('/skills'),
      api.get('/skills/categories'),
      api.get('/employes'),
    ])
    if (sRes.status === 'fulfilled') skills.value = sRes.value.data.data ?? []
    if (cRes.status === 'fulfilled') categories.value = cRes.value.data ?? []
    if (eRes.status === 'fulfilled') employes.value = (eRes.value.data.data ?? eRes.value.data).map((e: { id: number; full_name: string }) => ({ id: e.id, full_name: e.full_name }))
  } finally { loading.value = false }
}

onMounted(fetch)

function openCreate() { editing.value = null; form.value = { nom: '', categorie: '', description: '' }; showForm.value = true }
function openEdit(s: Skill) { editing.value = s; form.value = { nom: s.nom, categorie: s.categorie, description: s.description || '' }; showForm.value = true }

async function save() {
  saving.value = true
  try {
    if (editing.value) await api.put(`/skills/${editing.value.id}`, form.value)
    else await api.post('/skills', form.value)
    showForm.value = false; await fetch()
  } catch { /* noop */ }
  finally { saving.value = false }
}

async function remove(id: number) {
  if (!confirm('Supprimer cette compétence ?')) return
  try { await api.delete(`/skills/${id}`); await fetch() } catch { /* noop */ }
}

async function attachSkill() {
  try {
    await api.post('/skills/attach', attachForm.value)
    showAttach.value = false; await fetch()
  } catch { /* noop */ }
}

async function detachSkill(skillId: number, empId: number) {
  try {
    await api.post('/skills/detach', { employe_id: empId, skill_id: skillId })
    await fetch()
  } catch { /* noop */ }
}

function groupedSkills() {
  const map: Record<string, Skill[]> = {}
  skills.value.forEach(s => {
    const cat = s.categorie
    if (!map[cat]) map[cat] = []
    map[cat]!.push(s)
  })
  return map
}
</script>

<template>
  <div class="skills-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Compétences & Skills</h2>
        <p class="page-subtitle">{{ skills.length }} compétence(s) dans {{ categories.length }} catégorie(s)</p>
      </div>
      <div class="header-actions">
        <BaseButton variant="outline" @click="showAttach = true"><Link :size="15" /> Assigner</BaseButton>
        <BaseButton variant="primary" @click="openCreate"><Plus :size="16" /> Nouvelle compétence</BaseButton>
      </div>
    </div>

    <div v-if="loading" class="loading-state"><div class="spinner" /> <span>Chargement...</span></div>

    <template v-else>
      <div v-for="(skls, cat) in groupedSkills()" :key="cat" class="category-section">
        <h3 class="category-title">{{ cat }}</h3>
        <div class="skill-cards">
          <BaseCard v-for="s in skls" :key="s.id" class="skill-card">
            <div class="skill-header">
              <strong class="skill-name">{{ s.nom }}</strong>
              <div class="skill-actions">
                <button class="btn-icon" @click="openEdit(s)" title="Modifier"><Edit3 :size="14" /></button>
                <button class="btn-icon btn-icon-danger" @click="remove(s.id)" title="Supprimer"><Trash2 :size="14" /></button>
              </div>
            </div>
            <p v-if="s.description" class="skill-desc">{{ s.description }}</p>
            <div v-if="s.employes?.length" class="skill-employes">
              <div v-for="emp in (s.employes as any[])" :key="emp.id" class="skill-employe">
                <span class="emp-name">{{ emp.full_name }}</span>
                <BaseBadge :variant="niveauColors[emp.pivot.niveau] || 'default'" size="sm">{{ emp.pivot.niveau }}</BaseBadge>
                <span v-if="emp.pivot.certifie" class="certified-badge" title="Certifié">✓</span>
                <button class="btn-detach" @click="detachSkill(s.id, emp.id)" title="Retirer"><Unlink :size="12" /></button>
              </div>
            </div>
            <div v-else class="no-employes">Aucun employé assigné</div>
          </BaseCard>
        </div>
      </div>
    </template>

    <BaseModal :show="showForm" :title="editing ? 'Modifier' : 'Nouvelle compétence'" @close="showForm = false">
      <div class="form-fields">
        <BaseInput v-model="form.nom" label="Nom" required />
        <BaseInput v-model="form.categorie" label="Catégorie" placeholder="Ex: Technique, Management, Langue" list="cat-list" required />
        <datalist id="cat-list"><option v-for="c in categories" :key="c" :value="c" /></datalist>
        <div class="field-group">
          <label class="input-label">Description</label>
          <textarea v-model="form.description" class="base-textarea" rows="2" placeholder="Description optionnelle"></textarea>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.nom">{{ saving ? '...' : 'Enregistrer' }}</BaseButton>
      </template>
    </BaseModal>

    <BaseModal :show="showAttach" title="Assigner une compétence" @close="showAttach = false">
      <div class="form-fields">
        <div class="field-group">
          <label class="input-label">Employé</label>
          <select v-model="attachForm.employe_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Compétence</label>
          <select v-model="attachForm.skill_id" class="base-select">
            <option value="">- Sélectionner -</option>
            <option v-for="s in skills" :key="s.id" :value="s.id">{{ s.nom }} ({{ s.categorie }})</option>
          </select>
        </div>
        <div class="field-group">
          <label class="input-label">Niveau</label>
          <select v-model="attachForm.niveau" class="base-select">
            <option value="debutant">Débutant</option>
            <option value="intermediaire">Intermédiaire</option>
            <option value="avance">Avancé</option>
            <option value="expert">Expert</option>
          </select>
        </div>
        <label class="checkbox-label">
          <input type="checkbox" v-model="attachForm.certifie" /> Certifié
        </label>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showAttach = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="attachSkill" :disabled="!attachForm.employe_id || !attachForm.skill_id">Assigner</BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.skills-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.header-actions { display: flex; gap: 0.5rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.category-section { margin-bottom: 0.5rem; }
.category-title { font-size: 1.05rem; font-weight: 600; color: var(--gray-800); margin-bottom: 0.75rem; padding-left: 0.25rem; border-left: 3px solid var(--primary); padding-left: 0.75rem; }
.skill-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 0.75rem; }
.skill-card { padding: 1rem; }
.skill-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem; }
.skill-name { font-size: 0.95rem; }
.skill-desc { font-size: 0.82rem; color: var(--gray-500); margin-bottom: 0.5rem; }
.skill-actions { display: flex; gap: 0.25rem; }
.btn-icon { border: none; background: none; cursor: pointer; padding: 0.3rem; border-radius: var(--radius-md); color: var(--gray-500); }
.btn-icon:hover { background: var(--gray-100); color: var(--gray-700); }
.btn-icon-danger:hover { background: var(--danger-light); color: var(--danger); }
.skill-employes { display: flex; flex-direction: column; gap: 0.35rem; margin-top: 0.5rem; }
.skill-employe { display: flex; align-items: center; gap: 0.5rem; padding: 0.35rem 0.5rem; background: var(--gray-50); border-radius: var(--radius-md); font-size: 0.83rem; }
.emp-name { flex: 1; font-weight: 500; }
.certified-badge { color: var(--success); font-weight: 700; font-size: 0.85rem; }
.btn-detach { border: none; background: none; cursor: pointer; color: var(--gray-400); padding: 0.2rem; border-radius: var(--radius-md); }
.btn-detach:hover { color: var(--danger); }
.no-employes { font-size: 0.8rem; color: var(--gray-400); margin-top: 0.5rem; }
.form-fields { display: flex; flex-direction: column; gap: 1rem; }
.field-group { display: flex; flex-direction: column; gap: 0.3rem; }
.input-label { font-size: 0.83rem; font-weight: 600; color: var(--gray-700); }
.base-select, .base-textarea { padding: 0.6rem 0.8rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.88rem; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); outline: none; background: var(--surface-input); }
.base-select:focus, .base-textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.base-textarea { resize: vertical; min-height: 60px; }
.checkbox-label { display: flex; align-items: center; gap: 0.4rem; font-size: 0.88rem; cursor: pointer; }
</style>
