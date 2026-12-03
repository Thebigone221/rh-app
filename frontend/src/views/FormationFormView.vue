<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import api from '@/services/api'
import BaseButton from '@/components/ui/BaseButton.vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

const router = useRouter()
const route = useRoute()
const isEdit = !!route.params.id

const form = ref({
  titre: '',
  description: '',
  formateur: '',
  type: 'interne',
  date_debut: '',
  date_fin: '',
  duree_heures: null as number | null,
  statut: 'planifiee',
  cout: null as number | null,
  lieu: '',
  employes: [] as number[],
})

const saving = ref(false)
const error = ref('')

async function load() {
  if (!isEdit) return
  try {
    const res = await api.get(`/formations/${route.params.id}`)
    const f = res.data.data || res.data
    form.value = {
      titre: f.titre || '',
      description: f.description || '',
      formateur: f.formateur || '',
      type: f.type || 'interne',
      date_debut: f.date_debut || '',
      date_fin: f.date_fin || '',
      duree_heures: f.duree_heures,
      statut: f.statut || 'planifiee',
      cout: f.cout,
      lieu: f.lieu || '',
      employes: (f.employes || []).map((e: { id: number }) => e.id),
    }
  } catch (e) {
    console.error(e)
  }
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.date_fin) payload.date_fin = null
    if (isEdit) {
      await api.put(`/formations/${route.params.id}`, payload)
    } else {
      await api.post('/formations', payload)
    }
    router.push('/formations')
  } catch (e: unknown) {
    error.value = (e as ApiError).response?.data?.message || "Erreur lors de l'enregistrement"
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="form-page">
    <div class="page-heading">
      <h2 class="page-title">{{ isEdit ? 'Modifier' : 'Nouvelle' }} formation</h2>
    </div>

    <div class="form-card">
      <div class="form-grid">
        <div class="field">
          <label>Titre *</label>
          <input v-model="form.titre" type="text" required />
        </div>
        <div class="field">
          <label>Type</label>
          <select v-model="form.type">
            <option value="interne">Interne</option>
            <option value="externe">Externe</option>
            <option value="en_ligne">En ligne</option>
          </select>
        </div>
        <div class="field">
          <label>Formateur</label>
          <input v-model="form.formateur" type="text" />
        </div>
        <div class="field">
          <label>Lieu</label>
          <input v-model="form.lieu" type="text" />
        </div>
        <div class="field">
          <label>Date début *</label>
          <input v-model="form.date_debut" type="date" required />
        </div>
        <div class="field">
          <label>Date fin</label>
          <input v-model="form.date_fin" type="date" />
        </div>
        <div class="field">
          <label>Durée (heures)</label>
          <input v-model.number="form.duree_heures" type="number" min="1" />
        </div>
        <div class="field">
          <label>Coût (FCFA)</label>
          <input v-model.number="form.cout" type="number" min="0" />
        </div>
        <div class="field">
          <label>Statut</label>
          <select v-model="form.statut">
            <option value="planifiee">Planifiée</option>
            <option value="en_cours">En cours</option>
            <option value="terminee">Terminée</option>
            <option value="annulee">Annulée</option>
          </select>
        </div>
      </div>
      <div class="field field-full">
        <label>Description</label>
        <textarea v-model="form.description" rows="3"></textarea>
      </div>

      <div v-if="error" class="form-error">{{ error }}</div>

      <div class="form-actions">
        <button class="btn-cancel" @click="router.push('/formations')">Annuler</button>
        <BaseButton variant="primary" size="md" :disabled="saving || !form.titre || !form.date_debut" @click="save">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </div>
    </div>
  </div>
</template>

<style scoped>
.form-page { max-width: 800px; }
.page-heading { margin-bottom: 1.5rem; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--text-primary); }
.form-card { background: var(--background-card); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.field { display: flex; flex-direction: column; gap: 0.3rem; }
.field-full { grid-column: 1 / -1; margin-top: 0.5rem; }
label { font-size: 0.85rem; font-weight: 500; color: var(--text-secondary); }
input, select, textarea { padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; background: var(--surface-input); color: var(--text-primary); }
input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); }
.form-error { margin-top: 1rem; padding: 0.75rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.88rem; }
.form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; color: var(--text-secondary); font-family: inherit; }
</style>
