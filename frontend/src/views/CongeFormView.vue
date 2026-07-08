<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'

const router = useRouter()

const form = ref({
  employe_id: null as number | null,
  type: 'annuel' as string,
  date_debut: '',
  date_fin: '',
  motif: '',
})

const employes = ref<any[]>([])
const loading = ref(false)
const error = ref('')

async function loadEmployes() {
  try {
    const res = await api.get('/employes', { params: { per_page: 100 } })
    employes.value = res.data.data
  } catch (e) {
    console.error(e)
  }
}

loadEmployes()

async function submit() {
  error.value = ''
  loading.value = true
  try {
    await api.post('/conges', form.value)
    router.push('/conges')
  } catch (e: any) {
    error.value = e.response?.data?.message || "Erreur lors de la création du congé"
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="form-container">
    <h1>Nouvelle demande de congé</h1>
    <form @submit.prevent="submit" class="form-card">
      <div class="form-group">
        <label>Employé *</label>
        <select v-model="form.employe_id" required>
          <option value="" disabled>Sélectionner un employé</option>
          <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }} - {{ e.matricule }}</option>
        </select>
      </div>
      <div class="form-group">
        <label>Type de congé *</label>
        <select v-model="form.type" required>
          <option value="annuel">Annuel</option>
          <option value="maladie">Maladie</option>
          <option value="maternite">Maternité</option>
          <option value="exceptionnel">Exceptionnel</option>
          <option value="sans_solde">Sans solde</option>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Date de début *</label>
          <input v-model="form.date_debut" type="date" required />
        </div>
        <div class="form-group">
          <label>Date de fin *</label>
          <input v-model="form.date_fin" type="date" required />
        </div>
      </div>
      <div class="form-group">
        <label>Motif</label>
        <textarea v-model="form.motif" rows="3" placeholder="Raison de la demande..."></textarea>
      </div>
      <p v-if="error" class="error">{{ error }}</p>
      <div class="actions">
        <button type="button" @click="router.back()" class="btn-cancel">Annuler</button>
        <button type="submit" :disabled="loading" class="btn-save">
          {{ loading ? 'Envoi...' : 'Soumettre la demande' }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.form-container { max-width: 600px; margin: 0 auto; }
h1 { color: #1a237e; margin-bottom: 1.5rem; }
.form-card { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.form-group { margin-bottom: 1rem; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
label { display: block; font-size: 0.85rem; color: #555; margin-bottom: 0.3rem; font-weight: 500; }
input, select, textarea { width: 100%; padding: 0.6rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.95rem; }
input:focus, select:focus, textarea:focus { outline: none; border-color: #1a237e; }
.error { color: #d32f2f; margin: 1rem 0; text-align: center; }
.actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }
.btn-cancel { padding: 0.6rem 1.5rem; background: white; color: #666; border: 1px solid #ddd; border-radius: 6px; cursor: pointer; }
.btn-save { padding: 0.6rem 1.5rem; background: #1a237e; color: white; border: none; border-radius: 6px; cursor: pointer; }
.btn-save:disabled { opacity: 0.7; }
</style>
