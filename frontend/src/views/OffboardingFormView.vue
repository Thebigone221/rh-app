<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

const router = useRouter()

const employes = ref<{ id: number; full_name: string; matricule: string }[]>([])
const saving = ref(false)
const error = ref('')
const success = ref('')

const form = ref({
  employe_id: '',
  type: '',
  statut: 'planifie',
  date_depart: '',
  motif: '',
  notes: '',
})

const typeOptions = [
  'Démission', 'Licenciement', 'Retraite', 'Fin de CDD', 'Fin de période d\'essai', 'Rupture conventionnelle', 'Mutation', 'Décès', 'Autre',
]

onMounted(async () => {
  try {
    const empRes = await api.get('/employes', { params: { per_page: 200 } })
    employes.value = empRes.data.data
  } catch (e) { console.error(e) }
})

async function submit() {
  error.value = ''
  saving.value = true
  try {
    await api.post('/offboardings', {
      employe_id: Number(form.value.employe_id),
      type: form.value.type || null,
      statut: form.value.statut,
      date_depart: form.value.date_depart || null,
      motif: form.value.motif || null,
      notes: form.value.notes || null,
    })
    success.value = 'Offboarding créé !'
    setTimeout(() => router.push('/offboardings'), 1200)
  } catch (e: unknown) {
    error.value = (e as ApiError).response?.data?.message || "Erreur"
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="form-page">
    <div class="page-heading">
      <h2 class="page-title">Nouvel Offboarding</h2>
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
            <label>Type de départ</label>
            <select v-model="form.type">
              <option value="">-- Sélectionner --</option>
              <option v-for="t in typeOptions" :key="t" :value="t">{{ t }}</option>
            </select>
          </div>
          <div class="field">
            <label>Date de départ</label>
            <input v-model="form.date_depart" type="date" />
          </div>
          <div class="field">
            <label>Statut</label>
            <select v-model="form.statut">
              <option value="planifie">Planifié</option>
              <option value="en_cours">En cours</option>
              <option value="termine">Terminé</option>
              <option value="annule">Annulé</option>
            </select>
          </div>
        </div>
        <div class="field">
          <label>Motif</label>
          <textarea v-model="form.motif" rows="2" placeholder="Raison du départ..."></textarea>
        </div>
        <div class="field">
          <label>Notes internes</label>
          <textarea v-model="form.notes" rows="2" placeholder="Notes..."></textarea>
        </div>
        <p v-if="error" class="error-msg">{{ error }}</p>
        <div class="form-actions">
          <BaseButton variant="secondary" @click="router.push('/offboardings')">Annuler</BaseButton>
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
.error-msg { color: var(--danger); text-align: center; }
.form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
