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
  employe_id: null as number | null,
  titre: '',
  description: '',
  categorie: 'performance',
  statut: 'en_cours',
  date_debut: '',
  date_fin: '',
})

const keyResults = ref([{ titre: '', valeur_cible: null as number | null, valeur_actuelle: 0, unite: 'pourcentage', poids: 1 }])
const employes = ref<{ id: number; full_name: string }[]>([])
const saving = ref(false)
const error = ref('')

async function load() {
  try {
    const empRes = await api.get('/employes?per_page=200')
    employes.value = empRes.data.data
  } catch {}
  if (!isEdit) return
  try {
    const res = await api.get(`/objectifs/${route.params.id}`)
    const o = res.data.data || res.data
    form.value = {
      employe_id: o.employe_id,
      titre: o.titre || '',
      description: o.description || '',
      categorie: o.categorie || 'performance',
      statut: o.statut || 'en_cours',
      date_debut: o.date_debut || '',
      date_fin: o.date_fin || '',
    }
    if (o.key_results?.length) {
      keyResults.value = o.key_results.map((kr: { titre: string; valeur_cible: number | null; valeur_actuelle: number; unite: string; poids: number }) => ({
        titre: kr.titre,
        valeur_cible: kr.valeur_cible,
        valeur_actuelle: kr.valeur_actuelle || 0,
        unite: kr.unite || 'pourcentage',
        poids: kr.poids || 1,
      }))
    }
  } catch (e) { console.error(e) }
}

function addKeyResult() {
  keyResults.value.push({ titre: '', valeur_cible: null, valeur_actuelle: 0, unite: 'pourcentage', poids: 1 })
}

function removeKeyResult(i: number) {
  keyResults.value.splice(i, 1)
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    const payload: Record<string, unknown> = { ...form.value }
    if (!payload.date_fin) payload.date_fin = null
    payload.key_results = keyResults.value.map(kr => ({
      ...kr,
      valeur_actuelle: kr.valeur_actuelle || 0,
    }))

    if (isEdit) {
      await api.put(`/objectifs/${route.params.id}`, payload)
    } else {
      await api.post('/objectifs', payload)
    }
    router.push('/objectifs')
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
      <h2 class="page-title">{{ isEdit ? 'Modifier' : 'Nouvel' }} objectif</h2>
    </div>

    <div class="form-card">
      <div class="form-grid">
        <div class="field field-full">
          <label>Employé *</label>
          <select v-model="form.employe_id" required :disabled="isEdit">
            <option v-for="e in employes" :key="e.id" :value="e.id">{{ e.full_name }}</option>
          </select>
        </div>
        <div class="field field-full">
          <label>Titre *</label>
          <input v-model="form.titre" type="text" required />
        </div>
        <div class="field">
          <label>Catégorie</label>
          <select v-model="form.categorie">
            <option value="performance">Performance</option>
            <option value="formation">Formation</option>
            <option value="personnel">Personnel</option>
          </select>
        </div>
        <div class="field">
          <label>Statut</label>
          <select v-model="form.statut">
            <option value="en_cours">En cours</option>
            <option value="atteint">Atteint</option>
            <option value="partiellement">Partiellement atteint</option>
            <option value="non_atteint">Non atteint</option>
          </select>
        </div>
        <div class="field">
          <label>Date début *</label>
          <input v-model="form.date_debut" type="date" required />
        </div>
        <div class="field">
          <label>Date fin</label>
          <input v-model="form.date_fin" type="date" />
        </div>
        <div class="field field-full">
          <label>Description</label>
          <textarea v-model="form.description" rows="2"></textarea>
        </div>
      </div>

      <div class="kr-section">
        <h3>Résultats clés (Key Results)</h3>
        <div v-for="(kr, i) in keyResults" :key="i" class="kr-row">
          <input v-model="kr.titre" placeholder="Titre du KR" class="kr-input" />
          <input v-model.number="kr.valeur_cible" type="number" min="0" placeholder="Cible" class="kr-num" />
          <select v-model="kr.unite" class="kr-unit">
            <option value="pourcentage">%</option>
            <option value="montant">FCFA</option>
            <option value="nombre">Nb</option>
          </select>
          <input v-model.number="kr.poids" type="number" min="1" placeholder="Poids" class="kr-num" />
          <button class="kr-remove" @click="removeKeyResult(i)" :disabled="keyResults.length <= 1">&times;</button>
        </div>
        <button class="btn-add-kr" @click="addKeyResult">+ Ajouter un KR</button>
      </div>

      <div v-if="error" class="form-error">{{ error }}</div>

      <div class="form-actions">
        <button class="btn-cancel" @click="router.push('/objectifs')">Annuler</button>
        <BaseButton variant="primary" size="md" :disabled="saving || !form.titre || !form.employe_id || !form.date_debut" @click="save">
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
.field-full { grid-column: 1 / -1; }
label { font-size: 0.85rem; font-weight: 500; color: var(--text-secondary); }
input, select, textarea { padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; background: var(--surface-input); color: var(--text-primary); }
input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); }
.kr-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid var(--border-color); }
.kr-section h3 { font-size: 1rem; color: var(--text-primary); margin: 0 0 0.75rem; }
.kr-row { display: flex; gap: 0.5rem; align-items: center; margin-bottom: 0.5rem; }
.kr-input { flex: 1; }
.kr-num { width: 80px; }
.kr-unit { width: 100px; }
.kr-remove { background: none; border: 1px solid var(--border-color); border-radius: var(--radius-md); cursor: pointer; font-size: 1.1rem; color: var(--text-muted); width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; }
.kr-remove:hover { border-color: var(--danger); color: var(--danger); }
.btn-add-kr { background: none; border: 1px dashed var(--border-color); border-radius: var(--radius-md); padding: 0.4rem 1rem; cursor: pointer; font-size: 0.85rem; color: var(--primary); font-family: inherit; }
.btn-add-kr:hover { border-color: var(--primary); }
.form-error { margin-top: 1rem; padding: 0.75rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.88rem; }
.form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; color: var(--text-secondary); font-family: inherit; }
</style>
