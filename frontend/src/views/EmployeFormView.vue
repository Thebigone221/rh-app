<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/services/api'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface Departement {
  id: number
  nom: string
}

const route = useRoute()
const router = useRouter()
const isEdit = !!route.params.id

const form = ref({
  matricule: '',
  nom: '',
  prenom: '',
  email: '',
  telephone: '',
  poste: '',
  date_embauche: '',
  type_contrat: 'CDI',
  statut: 'actif',
  departement_id: null as number | null,
  salaire_base: 0,
  sexe: '' as string,
  date_naissance: '',
  nationalite: '',
  adresse: '',
  ville: '',
  pays: '',
  competences: '',
  langues: '',
})

const departements = ref<Departement[]>([])
const loading = ref(false)
const error = ref('')

onMounted(async () => {
  try {
    const res = await api.get('/departements')
    departements.value = res.data.data || res.data
  } catch { /* ignore */ }

  if (isEdit) {
    const res = await api.get(`/employes/${route.params.id}`)
    const emp = res.data.data
    form.value = {
      matricule: emp.matricule || '',
      nom: emp.nom || '',
      prenom: emp.prenom || '',
      email: emp.email || '',
      telephone: emp.telephone || '',
      poste: emp.poste || '',
      date_embauche: emp.date_embauche || '',
      type_contrat: emp.type_contrat || 'CDI',
      statut: emp.statut || 'actif',
      departement_id: emp.departement?.id || null,
      salaire_base: emp.salaire_base || 0,
      sexe: emp.sexe || '',
      date_naissance: emp.date_naissance || '',
      nationalite: emp.nationalite || '',
      adresse: emp.adresse || '',
      ville: emp.ville || '',
      pays: emp.pays || '',
      competences: emp.competences?.join(', ') || '',
      langues: emp.langues?.join(', ') || '',
    }
  }
})

async function submit() {
  error.value = ''
  loading.value = true
  const payload = {
    ...form.value,
    competences: form.value.competences ? form.value.competences.split(',').map((s: string) => s.trim()) : [],
    langues: form.value.langues ? form.value.langues.split(',').map((s: string) => s.trim()) : [],
    salaire_base: Number(form.value.salaire_base),
  }
  try {
    if (isEdit) {
      await api.put(`/employes/${route.params.id}`, payload)
    } else {
      await api.post('/employes', payload)
    }
    router.push('/employes')
  } catch (e: unknown) {
    error.value = (e as ApiError).response?.data?.message || 'Erreur lors de la sauvegarde'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="form-container">
    <h1>{{ isEdit ? 'Modifier' : 'Ajouter' }} un employé</h1>
    <form @submit.prevent="submit" class="form-card">
      <div class="form-grid">
        <div class="field">
          <label>Matricule *</label>
          <input v-model="form.matricule" required />
        </div>
        <div class="field">
          <label>Nom *</label>
          <input v-model="form.nom" required />
        </div>
        <div class="field">
          <label>Prénom *</label>
          <input v-model="form.prenom" required />
        </div>
        <div class="field">
          <label>Email *</label>
          <input v-model="form.email" type="email" required />
        </div>
        <div class="field">
          <label>Téléphone</label>
          <input v-model="form.telephone" />
        </div>
        <div class="field">
          <label>Poste *</label>
          <input v-model="form.poste" required />
        </div>
        <div class="field">
          <label>Département</label>
          <select v-model="form.departement_id">
            <option :value="null">-- Sélectionner --</option>
            <option v-for="d in departements" :key="d.id" :value="d.id">{{ d.nom }}</option>
          </select>
        </div>
        <div class="field">
          <label>Date d'embauche *</label>
          <input v-model="form.date_embauche" type="date" required />
        </div>
        <div class="field">
          <label>Type de contrat</label>
          <select v-model="form.type_contrat">
            <option value="CDI">CDI</option>
            <option value="CDD">CDD</option>
            <option value="Stage">Stage</option>
            <option value="Freelance">Freelance</option>
          </select>
        </div>
        <div class="field">
          <label>Salaire de base (FCFA)</label>
          <input v-model="form.salaire_base" type="number" min="0" />
        </div>
        <div class="field">
          <label>Statut</label>
          <select v-model="form.statut">
            <option value="actif">Actif</option>
            <option value="conge">En congé</option>
            <option value="suspendu">Suspendu</option>
            <option value="termine">Terminé</option>
          </select>
        </div>
        <div class="field">
          <label>Sexe</label>
          <select v-model="form.sexe">
            <option value="">--</option>
            <option value="M">Masculin</option>
            <option value="F">Féminin</option>
          </select>
        </div>
        <div class="field">
          <label>Date de naissance</label>
          <input v-model="form.date_naissance" type="date" />
        </div>
        <div class="field">
          <label>Nationalité</label>
          <input v-model="form.nationalite" />
        </div>
        <div class="field full">
          <label>Compétences (séparées par des virgules)</label>
          <input v-model="form.competences" placeholder="PHP, Laravel, MySQL, ..." />
        </div>
        <div class="field full">
          <label>Langues (séparées par des virgules)</label>
          <input v-model="form.langues" placeholder="Français, Anglais, ..." />
        </div>
      </div>
      <p v-if="error" class="error">{{ error }}</p>
      <div class="actions">
        <button type="button" @click="router.back()" class="btn-cancel">Annuler</button>
        <button type="submit" :disabled="loading" class="btn-save">
          {{ loading ? 'Enregistrement...' : (isEdit ? 'Modifier' : 'Créer') }}
        </button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.form-container { max-width: 800px; margin: 0 auto; }
h1 { color: var(--text-primary); margin-bottom: 1.5rem; }
.form-card { background: var(--background-card); padding: 2rem; border-radius: var(--radius-md); box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.field { display: flex; flex-direction: column; }
.field.full { grid-column: span 2; }
label { font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.3rem; font-weight: 500; }
input, select { padding: 0.6rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.95rem; background: var(--surface-input); color: var(--text-primary); }
input:focus, select:focus { outline: none; border-color: var(--primary); }
.error { color: var(--danger); margin: 1rem 0; text-align: center; }
.actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem; }
.btn-cancel { padding: 0.6rem 1.5rem; background: var(--background-card); color: var(--text-secondary); border: 1px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; font-family: inherit; }
.btn-save { padding: 0.6rem 1.5rem; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-family: inherit; }
.btn-save:disabled { opacity: 0.7; }
</style>
