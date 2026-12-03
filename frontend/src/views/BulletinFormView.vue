<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const router = useRouter()

const employes = ref<{ id: number; full_name: string; matricule: string; salaire_base: number }[]>([])
const loading = ref(false)
const success = ref('')
const error = ref('')

const form = ref({
  employe_id: '',
  mois: new Date().getMonth() + 1,
  annee: new Date().getFullYear(),
  salaire_base: 0,
  primes: [] as { libelle: string; montant: number }[],
  deductions: [] as { libelle: string; montant: number }[],
  net_a_payer: 0,
  date_generation: new Date().toISOString().split('T')[0],
})

onMounted(async () => {
  try {
    const res = await api.get('/employes', { params: { per_page: 200 } })
    employes.value = res.data.data
  } catch (e) {
    console.error(e)
  }
})

function onEmployeChange() {
  const emp = employes.value.find(e => e.id === Number(form.value.employe_id))
  if (emp) {
    form.value.salaire_base = emp.salaire_base
    recalculerNet()
  }
}

function recalculerNet() {
  const totalPrimes = form.value.primes.reduce((s, p) => s + (Number(p.montant) || 0), 0)
  const totalDeductions = form.value.deductions.reduce((s, d) => s + (Number(d.montant) || 0), 0)
  form.value.net_a_payer = Math.max(0, (Number(form.value.salaire_base) || 0) + totalPrimes - totalDeductions)
}

function addPrime() { form.value.primes.push({ libelle: '', montant: 0 }) }
function removePrime(i: number) { form.value.primes.splice(i, 1); recalculerNet() }
function addDeduction() { form.value.deductions.push({ libelle: '', montant: 0 }) }
function removeDeduction(i: number) { form.value.deductions.splice(i, 1); recalculerNet() }

async function submit() {
  error.value = ''
  success.value = ''
  loading.value = true
  try {
    const primesObj: Record<string, number> = {}
    form.value.primes.forEach(p => { if (p.libelle) primesObj[p.libelle] = Number(p.montant) || 0 })
    const deductionsObj: Record<string, number> = {}
    form.value.deductions.forEach(d => { if (d.libelle) deductionsObj[d.libelle] = Number(d.montant) || 0 })

    await api.post('/bulletins', {
      employe_id: Number(form.value.employe_id),
      mois: Number(form.value.mois),
      annee: Number(form.value.annee),
      salaire_base: Number(form.value.salaire_base),
      primes: Object.keys(primesObj).length ? primesObj : null,
      deductions: Object.keys(deductionsObj).length ? deductionsObj : null,
      net_a_payer: Number(form.value.net_a_payer),
      date_generation: form.value.date_generation,
    })
    success.value = 'Bulletin créé avec succès !'
    setTimeout(() => router.push('/bulletins'), 1500)
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    error.value = err.response?.data?.message || "Erreur lors de la création"
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="bulletin-form-page">
    <div class="page-heading">
      <h2 class="page-title">Nouveau Bulletin de Paie</h2>
    </div>

    <BaseCard v-if="success" class="success-card">
      <p>{{ success }}</p>
    </BaseCard>

    <BaseCard v-else>
      <form @submit.prevent="submit" class="bulletin-form">
        <div class="form-grid">
          <div class="field">
            <label>Employé <span class="required">*</span></label>
            <select v-model="form.employe_id" @change="onEmployeChange" required>
              <option value="">-- Sélectionner --</option>
              <option v-for="emp in employes" :key="emp.id" :value="emp.id">
                {{ emp.full_name }} ({{ emp.matricule }})
              </option>
            </select>
          </div>
          <div class="field">
            <label>Mois <span class="required">*</span></label>
            <select v-model.number="form.mois">
              <option v-for="m in 12" :key="m" :value="m">{{ String(m).padStart(2, '0') }}</option>
            </select>
          </div>
          <div class="field">
            <label>Année <span class="required">*</span></label>
            <input v-model.number="form.annee" type="number" min="2020" :max="new Date().getFullYear()" />
          </div>
          <div class="field">
            <label>Salaire de base (FCFA) <span class="required">*</span></label>
            <input v-model.number="form.salaire_base" type="number" min="0" step="1000" @input="recalculerNet" />
          </div>
          <div class="field">
            <label>Date de génération</label>
            <input v-model="form.date_generation" type="date" />
          </div>
        </div>

        <div class="section-block">
          <div class="section-header">
            <h3>Primes</h3>
            <BaseButton variant="secondary" size="sm" @click="addPrime">+ Ajouter</BaseButton>
          </div>
          <div v-for="(p, i) in form.primes" :key="i" class="ligne">
            <input v-model="p.libelle" placeholder="Libellé (ex: Prime de rendement)" @input="recalculerNet" />
            <input v-model.number="p.montant" type="number" min="0" step="100" placeholder="Montant" @input="recalculerNet" />
            <button type="button" class="btn-remove" @click="removePrime(i)">&times;</button>
          </div>
        </div>

        <div class="section-block">
          <div class="section-header">
            <h3>Déductions</h3>
            <BaseButton variant="secondary" size="sm" @click="addDeduction">+ Ajouter</BaseButton>
          </div>
          <div v-for="(d, i) in form.deductions" :key="i" class="ligne">
            <input v-model="d.libelle" placeholder="Libellé (ex: CNSS, IPM)" @input="recalculerNet" />
            <input v-model.number="d.montant" type="number" min="0" step="100" placeholder="Montant" @input="recalculerNet" />
            <button type="button" class="btn-remove" @click="removeDeduction(i)">&times;</button>
          </div>
        </div>

        <div class="net-section">
          <span class="net-label">NET À PAYER</span>
          <span class="net-value">{{ Number(form.net_a_payer).toLocaleString('fr-FR') }} FCFA</span>
        </div>

        <p v-if="error" class="error">{{ error }}</p>

        <div class="form-actions">
          <BaseButton variant="secondary" @click="router.push('/bulletins')">Annuler</BaseButton>
          <BaseButton variant="primary" type="submit" :disabled="loading || !form.employe_id">
            {{ loading ? 'Création...' : 'Créer le bulletin' }}
          </BaseButton>
        </div>
      </form>
    </BaseCard>
  </div>
</template>

<style scoped>
.bulletin-form-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.success-card { background: var(--success-light); color: var(--success); text-align: center; padding: 2rem; font-weight: 600; }
.bulletin-form { display: flex; flex-direction: column; gap: 1.25rem; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
.field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.field .required { color: var(--danger); }
.field select, .field input { width: 100%; padding: 0.55rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.field select:focus, .field input:focus { outline: none; border-color: var(--primary); }
.section-block { border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 1rem; background: var(--gray-50); }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; }
.section-header h3 { margin: 0; font-size: 0.95rem; color: var(--gray-700); }
.ligne { display: flex; gap: 0.5rem; margin-bottom: 0.5rem; align-items: center; }
.ligne input { flex: 1; padding: 0.45rem 0.6rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.85rem; font-family: inherit; background: var(--surface-input); color: var(--text-primary); }
.ligne input:focus { outline: none; border-color: var(--primary); }
.ligne input[type="number"] { max-width: 140px; }
.btn-remove { background: none; border: none; color: var(--danger); font-size: 1.3rem; cursor: pointer; padding: 0 0.25rem; line-height: 1; }
.net-section { background: var(--primary); color: white; padding: 0.85rem 1.25rem; border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; }
.net-label { font-size: 1rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
.net-value { font-size: 1.4rem; font-weight: 700; }
.error { color: var(--danger); text-align: center; }
.form-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
