<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { ArrowLeft, Calendar } from '@lucide/vue'

const router = useRouter()
const route = useRoute()
const auth = useAuthStore()

interface EmployeOption {
  id: number
  prenom: string
  nom: string
}

const form = ref({
  employe_id: route.query.employe_id || auth.user?.employe_id || '',
  type_conge: 'Congé payé',
  date_debut: '',
  date_fin: '',
  motif: '',
})

const employes = ref<EmployeOption[]>([])
const error = ref('')
const submitting = ref(false)

const duree = computed(() => {
  if (!form.value.date_debut || !form.value.date_fin) return 0
  const d1 = new Date(form.value.date_debut)
  const d2 = new Date(form.value.date_fin)
  const diff = Math.ceil((d2.getTime() - d1.getTime()) / (1000 * 60 * 60 * 24)) + 1
  return diff > 0 ? diff : 0
})

onMounted(async () => {
  try {
    const res = await api.get('/employes')
    employes.value = res.data.data ?? res.data ?? []
  } catch { /* noop */ }
})

async function submitForm() {
  if (!form.value.employe_id || !form.value.date_debut || !form.value.date_fin) {
    error.value = 'Veuillez remplir tous les champs obligatoires'
    return
  }
  submitting.value = true
  error.value = ''
  try {
    await api.post('/conges', form.value)
    router.push('/conges')
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    error.value = err.response?.data?.message || 'Erreur lors de la création'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="page">
    <div class="page-header">
      <button class="back-btn" @click="router.push('/conges')"><ArrowLeft :size="18" /></button>
      <div>
        <h1>Nouveau congé</h1>
        <p class="subtitle">Formulaire de demande de congé</p>
      </div>
    </div>

    <BaseCard class="form-card">
      <form @submit.prevent="submitForm" class="form">
        <div v-if="error" class="form-error">{{ error }}</div>

        <div class="field">
          <label>Employé <span class="required">*</span></label>
          <select v-model="form.employe_id" required>
            <option value="" disabled>Sélectionnez un employé</option>
            <option v-for="emp in employes" :key="emp.id" :value="emp.id">
              {{ emp.prenom }} {{ emp.nom }}
            </option>
          </select>
        </div>

        <div class="field">
          <label>Type de congé</label>
          <select v-model="form.type_conge">
            <option>Congé payé</option>
            <option>Congé maladie</option>
            <option>Congé maternité</option>
            <option>Congé sans solde</option>
            <option>Congé exceptionnel</option>
          </select>
        </div>

        <div class="row">
          <div class="field">
            <label>Date de début <span class="required">*</span></label>
            <input v-model="form.date_debut" type="date" required />
          </div>
          <div class="field">
            <label>Date de fin <span class="required">*</span></label>
            <input v-model="form.date_fin" type="date" required />
          </div>
        </div>

        <div class="duree-badge" v-if="duree > 0">
          <Calendar :size="14" /> {{ duree }} jour{{ duree > 1 ? 's' : '' }}
        </div>

        <div class="field">
          <label>Motif</label>
          <textarea v-model="form.motif" rows="3" placeholder="Raison du congé..." />
        </div>

        <div class="actions">
          <BaseButton variant="outline" @click="router.push('/conges')">Annuler</BaseButton>
          <BaseButton variant="primary" type="submit" :loading="submitting">Enregistrer</BaseButton>
        </div>
      </form>
    </BaseCard>
  </div>
</template>

<style scoped>
.page { max-width: 640px; margin: 0 auto; padding: 2rem 1.5rem; }
.page-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.5rem; }
.back-btn { background: none; border: 1px solid var(--gray-200); border-radius: var(--radius-md); padding: 0.4rem; cursor: pointer; color: var(--gray-600); display: flex; }
.back-btn:hover { border-color: var(--primary); color: var(--primary); }
h1 { font-size: 1.4rem; font-weight: 700; color: var(--text-primary); margin: 0; font-family: "Bricolage Grotesque", sans-serif; }
.subtitle { font-size: 0.85rem; color: var(--text-secondary); margin: 0.2rem 0 0; }
.form-card { padding: 1.5rem; }
.form { display: flex; flex-direction: column; gap: 1.1rem; }
.field { display: flex; flex-direction: column; gap: 0.35rem; }
.field label { font-size: 0.84rem; font-weight: 600; color: var(--gray-700); }
.required { color: var(--danger); }
.field select, .field input, .field textarea { padding: 0.6rem 0.75rem; border: 1px solid var(--gray-300); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; background: var(--surface-input); color: var(--text-primary); outline: none; transition: border-color 0.2s; }
.field select:focus, .field input:focus, .field textarea:focus { border-color: var(--primary); }
.field textarea { resize: vertical; min-height: 70px; }
.row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.duree-badge { display: inline-flex; align-items: center; gap: 0.4rem; background: var(--gray-50); padding: 0.35rem 0.75rem; border-radius: var(--radius-md); font-size: 0.85rem; color: var(--gray-700); font-weight: 500; }
.form-error { padding: 0.65rem; background: var(--danger-light); color: var(--danger); border-radius: var(--radius-md); font-size: 0.85rem; text-align: center; }
.actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem; }
</style>
