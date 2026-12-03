<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

interface Template {
  id: number
  titre: string
  etapes: { titre: string; description?: string; duree_jours?: number }[]
}

const router = useRouter()

const employes = ref<{ id: number; full_name: string; matricule: string }[]>([])
const templates = ref<Template[]>([])
const saving = ref(false)
const error = ref('')
const success = ref('')

const form = ref({
  employe_id: '',
  template_id: '',
  etapes: [] as { titre: string; description?: string; duree_jours?: number }[],
  date_debut: '',
  date_fin: '',
  statut: 'en_attente',
  notes: '',
})

onMounted(async () => {
  try {
    const [empRes, tmplRes] = await Promise.all([
      api.get('/employes', { params: { per_page: 200 } }),
      api.get('/onboarding-templates'),
    ])
    employes.value = empRes.data.data
    templates.value = tmplRes.data.data
  } catch (e) {
    console.error(e)
  }
})

function onTemplateChange() {
  const t = templates.value.find(t => t.id === Number(form.value.template_id))
  if (t) {
    form.value.etapes = t.etapes.map(e => ({ titre: e.titre, description: e.description || '', duree_jours: e.duree_jours || 1 }))
  }
}

async function submit() {
  error.value = ''
  success.value = ''
  saving.value = true
  try {
    const payload = {
      employe_id: Number(form.value.employe_id),
      template_id: form.value.template_id ? Number(form.value.template_id) : null,
      statut: form.value.statut,
      etapes: form.value.etapes,
      date_debut: form.value.date_debut || null,
      date_fin: form.value.date_fin || null,
      notes: form.value.notes || null,
    }
    await api.post('/onboardings', payload)
    success.value = 'Onboarding créé !'
    setTimeout(() => router.push('/onboardings'), 1200)
  } catch (e) {
    error.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message || "Erreur"
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="form-page">
    <div class="page-heading">
      <h2 class="page-title">Nouvel Onboarding</h2>
    </div>
    <BaseCard v-if="success" class="success-card">{{ success }}</BaseCard>
    <BaseCard v-else>
      <form @submit.prevent="submit" class="form">
        <div class="form-grid">
          <div class="field">
            <label>Employé <span class="required">*</span></label>
            <select v-model="form.employe_id" required>
              <option value="">-- Sélectionner --</option>
              <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} ({{ e.matricule }})</option>
            </select>
          </div>
          <div class="field">
            <label>Template</label>
            <select v-model="form.template_id" @change="onTemplateChange">
              <option value="">-- Aucun --</option>
              <option v-for="t in templates" :key="t.id" :value="t.id">{{ t.titre }}</option>
            </select>
          </div>
          <div class="field">
            <label>Date début</label>
            <input v-model="form.date_debut" type="date" />
          </div>
          <div class="field">
            <label>Date fin</label>
            <input v-model="form.date_fin" type="date" />
          </div>
          <div class="field">
            <label>Statut</label>
            <select v-model="form.statut">
              <option value="en_attente">En attente</option>
              <option value="en_cours">En cours</option>
              <option value="termine">Terminé</option>
              <option value="annule">Annulé</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label>Notes</label>
          <textarea v-model="form.notes" rows="2" placeholder="Notes internes..."></textarea>
        </div>

        <div v-if="form.etapes.length" class="etapes-preview">
          <h3>Étapes ({{ form.etapes.length }})</h3>
          <div v-for="(et, i) in form.etapes" :key="i" class="etape-row">
            <span class="etape-idx">{{ i + 1 }}</span>
            <span class="etape-label">{{ et.titre }}</span>
            <span v-if="et.duree_jours" class="etape-duree">{{ et.duree_jours }}j</span>
          </div>
        </div>

        <p v-if="error" class="error-msg">{{ error }}</p>
        <div class="form-actions">
          <BaseButton variant="secondary" @click="router.push('/onboardings')">Annuler</BaseButton>
          <BaseButton variant="primary" type="submit" :disabled="saving || !form.employe_id">
            {{ saving ? 'Création...' : 'Créer' }}
          </BaseButton>
        </div>
      </form>
    </BaseCard>
  </div>
</template>

<style scoped>
.form-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.success-card { background: var(--success-light); color: var(--success); text-align: center; padding: 2rem; font-weight: 600; }
.form { display: flex; flex-direction: column; gap: 1.25rem; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
.field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.field .required { color: var(--danger); }
.field select, .field input, .field textarea { width: 100%; padding: 0.55rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.field select:focus, .field input:focus, .field textarea:focus { outline: none; border-color: var(--primary); }
.etapes-preview { border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 1rem; background: var(--gray-50); }
.etapes-preview h3 { margin: 0 0 0.5rem; font-size: 0.9rem; color: var(--gray-700); }
.etape-row { display: flex; align-items: center; gap: 0.5rem; padding: 0.3rem 0; font-size: 0.85rem; }
.etape-idx { width: 22px; height: 22px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 700; flex-shrink: 0; }
.etape-label { flex: 1; color: var(--gray-800); }
.etape-duree { color: var(--gray-500); font-size: 0.78rem; }
.error-msg { color: var(--danger); text-align: center; }
.form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
