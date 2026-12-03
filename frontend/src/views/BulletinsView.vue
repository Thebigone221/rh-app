<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Download, Trash2, Search } from '@lucide/vue'

const auth = useAuthStore()

interface Bulletin {
  id: number
  employe: { id: number; full_name: string; matricule: string; avatar_url?: string } | null
  mois: number
  annee: number
  salaire_base: number
  net_a_payer: number
  statut: string
  date_generation: string
}

interface PrimeLine { libelle: string; montant: number }
interface DeductionLine { libelle: string; montant: number }

const bulletins = ref<Bulletin[]>([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const search = ref('')
const statutFilter = ref('')
const page = ref(1)
const deleting = ref<number | null>(null)
const canCreate = auth.hasAnyRole(['Admin', 'RH'])

// Modal state
const showModal = ref(false)
const saving = ref(false)
const modalError = ref('')
const employes = ref<{ id: number; full_name: string; matricule: string; salaire_base: number }[]>([])
const form = ref({
  employe_id: '',
  mois: new Date().getMonth() + 1,
  annee: new Date().getFullYear(),
  salaire_base: 0,
  primes: [] as PrimeLine[],
  deductions: [] as DeductionLine[],
  net_a_payer: 0,
  date_generation: new Date().toISOString().split('T')[0],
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

async function loadEmployes() {
  try {
    const res = await api.get('/employes', { params: { per_page: 200 } })
    employes.value = res.data.data
  } catch { employes.value = [] }
}

function openModal() {
  form.value = {
    employe_id: '',
    mois: new Date().getMonth() + 1,
    annee: new Date().getFullYear(),
    salaire_base: 0,
    primes: [],
    deductions: [],
    net_a_payer: 0,
    date_generation: new Date().toISOString().split('T')[0],
  }
  modalError.value = ''
  loadEmployes()
  showModal.value = true
}

async function submit() {
  modalError.value = ''
  if (!form.value.employe_id) {
    modalError.value = 'Veuillez sélectionner un employé.'
    return
  }
  saving.value = true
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
    showModal.value = false
    await load()
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    modalError.value = err.response?.data?.message || "Erreur lors de la création"
  } finally {
    saving.value = false
  }
}

const statutLabels: Record<string, string> = {
  genere: 'Généré',
  envoye: 'Envoyé',
  paye: 'Payé',
}

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'info'> = {
  genere: 'warning',
  envoye: 'info',
  paye: 'success',
}

const statutOptions = [
  { value: '', label: 'Tous' },
  { value: 'genere', label: 'Généré' },
  { value: 'envoye', label: 'Envoyé' },
  { value: 'paye', label: 'Payé' },
]

async function load() {
  loading.value = true
  try {
    const params: Record<string, string | number> = { page: page.value, per_page: 15 }
    if (search.value) params.search = search.value
    if (statutFilter.value) params.statut = statutFilter.value
    const res = await api.get('/bulletins', { params })
    bulletins.value = res.data.data
    meta.value = {
      current_page: res.data.meta?.current_page ?? res.data.current_page ?? 1,
      last_page: res.data.meta?.last_page ?? res.data.last_page ?? 1,
      total: res.data.meta?.total ?? res.data.total ?? 0,
    }
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

function setStatutFilter(value: string) {
  statutFilter.value = value
  page.value = 1
  load()
}

function goToPage(p: number) {
  page.value = p
  load()
}

let debounceTimer: ReturnType<typeof setTimeout>
watch(search, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(load, 300)
})

onMounted(load)

function downloadPdf(id: number) {
  window.open(`/api/bulletins/${id}/pdf`, '_blank')
}

async function supprimer(b: Bulletin) {
  if (!confirm(`Supprimer le bulletin de ${b.employe?.full_name || 'N/A'} pour ${String(b.mois).padStart(2, '0')}/${b.annee} ?`)) return
  deleting.value = b.id
  try {
    await api.delete(`/bulletins/${b.id}`)
    bulletins.value = bulletins.value.filter(x => x.id !== b.id)
  } catch (e) {
    console.error(e)
    alert("Erreur lors de la suppression")
  } finally {
    deleting.value = null
  }
}

function formatMoney(v: number | string | null | undefined): string {
  return Number(v || 0).toLocaleString('fr-FR') + ' FCFA'
}
</script>

<template>
  <div class="bulletins-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Bulletins de Paie</h2>
        <p class="page-subtitle">{{ meta.total }} bulletin(s)</p>
      </div>
      <BaseButton v-if="canCreate" variant="primary" @click="openModal()">
        <Plus :size="18" />
        Nouveau bulletin
      </BaseButton>
    </div>

    <div class="filter-bar">
      <div class="statut-tabs">
        <button
          v-for="opt in statutOptions"
          :key="opt.value"
          class="statut-tab"
          :class="{ active: statutFilter === opt.value }"
          @click="setStatutFilter(opt.value)"
        >
          {{ opt.label }}
        </button>
      </div>
      <div class="search-wrapper">
        <Search :size="15" class="search-icon" />
        <input v-model="search" placeholder="Rechercher par employé, matricule..." class="search-input" />
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <BaseCard v-else>
      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Employé</th>
              <th>Matricule</th>
              <th>Période</th>
              <th>Salaire Base</th>
              <th>Net à Payer</th>
              <th>Statut</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="b in bulletins" :key="b.id">
              <td>
                <div class="employee-cell">
                  <img v-if="b.employe?.avatar_url" :src="b.employe.avatar_url" :alt="b.employe?.full_name" class="employee-avatar" />
                  <div v-else class="employee-avatar employee-avatar--placeholder">
                    {{ b.employe?.full_name?.split(' ').map((w: string) => w[0]).slice(0, 2).join('') }}
                  </div>
                  <strong>{{ b.employe?.full_name || '-' }}</strong>
                </div>
              </td>
              <td class="matricule">{{ b.employe?.matricule || '-' }}</td>
              <td>{{ String(b.mois).padStart(2, '0') }}/{{ b.annee }}</td>
              <td>{{ formatMoney(b.salaire_base) }}</td>
              <td class="net-cell">{{ formatMoney(b.net_a_payer) }}</td>
              <td>
                <BaseBadge :variant="statutColors[b.statut] || 'default'">
                  {{ statutLabels[b.statut] || b.statut }}
                </BaseBadge>
              </td>
              <td class="td-actions">
                <button class="btn-action btn-pdf" title="PDF" @click="downloadPdf(b.id)">
                  <Download :size="14" />
                </button>
                <button v-if="canCreate" class="btn-action btn-delete" title="Supprimer" :disabled="deleting === b.id" @click="supprimer(b)">
                  <Trash2 :size="14" />
                </button>
              </td>
            </tr>
            <tr v-if="bulletins.length === 0">
              <td colspan="7" class="empty-row">Aucun bulletin de paie</td>
            </tr>
          </tbody>
        </table>

        <div v-if="meta.last_page > 1" class="pagination">
          <button :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)" class="page-btn">‹</button>
          <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)" class="page-btn">›</button>
        </div>
      </div>
    </BaseCard>

    <!-- Modal nouveau bulletin -->
    <BaseModal :show="showModal" @close="showModal = false" title="Nouveau bulletin de paie" size="lg">
      <div class="modal-body">
        <form @submit.prevent="submit" class="modal-form">
          <div class="form-row">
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

          <p v-if="modalError" class="error">{{ modalError }}</p>

          <div class="modal-actions">
            <BaseButton variant="ghost" @click="showModal = false" :disabled="saving">Annuler</BaseButton>
            <BaseButton variant="primary" type="submit" :disabled="saving || !form.employe_id">
              {{ saving ? 'Création...' : 'Créer le bulletin' }}
            </BaseButton>
          </div>
        </form>
      </div>
    </BaseModal>
  </div>
</template>

<style scoped>
.bulletins-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }

.filter-bar { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
.statut-tabs { display: flex; gap: 0.25rem; background: var(--background-card); padding: 0.3rem; border-radius: var(--radius-md); border: 1px solid var(--gray-200); }
.statut-tab { padding: 0.35rem 0.7rem; border: none; background: transparent; border-radius: var(--radius-md); font-size: 0.82rem; font-weight: 500; color: var(--gray-600); cursor: pointer; transition: all 0.15s; font-family: inherit; white-space: nowrap; }
.statut-tab:hover { color: var(--gray-900); background: var(--gray-50); }
.statut-tab.active { background: var(--background-card); color: var(--gray-900); box-shadow: 0 1px 3px rgba(0,0,0,0.1); font-weight: 600; }
.search-wrapper { position: relative; flex: 1; max-width: 300px; }
.search-icon { position: absolute; left: 0.7rem; top: 50%; transform: translateY(-50%); color: var(--gray-400); }
.search-input { width: 100%; padding: 0.45rem 0.7rem 0.45rem 2rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.search-input:focus { outline: none; border-color: var(--primary); }

.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
thead th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--gray-500); border-bottom: 2px solid var(--gray-100); white-space: nowrap; }
tbody td { padding: 0.7rem 1rem; border-bottom: 1px solid var(--gray-50); color: var(--gray-800); }
tbody tr { transition: background 0.15s; }
tbody tr:hover { background: var(--gray-50); }
tbody tr:last-child td { border-bottom: none; }
.matricule { font-family: "Spline Sans Mono", "Consolas", monospace; font-weight: 600; color: var(--primary); }
.net-cell { font-weight: 700; color: var(--gray-900); }
.employee-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}
.employee-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  object-fit: cover;
  flex-shrink: 0;
}
.employee-avatar--placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-surface);
  color: var(--primary);
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
}
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
.th-actions { width: 90px; text-align: center; }
.td-actions { display: flex; gap: 0.35rem; justify-content: center; }
.btn-action { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid var(--gray-200); border-radius: var(--radius-md); background: var(--background-card); cursor: pointer; color: var(--gray-500); transition: all 0.15s; }
.btn-action:hover { border-color: var(--primary); color: var(--primary); }
.btn-action.btn-delete:hover { border-color: var(--danger); color: var(--danger); }
.btn-action:disabled { opacity: 0.4; cursor: not-allowed; }

.pagination { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 1rem 0 0.25rem; border-top: 1px solid var(--gray-100); margin-top: 0.5rem; }
.page-btn { width: 32px; height: 32px; border: 1px solid var(--gray-200); border-radius: var(--radius-md); background: var(--background-card); color: var(--gray-600); font-size: 1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.15s; }
.page-btn:hover:not(:disabled) { border-color: var(--primary); color: var(--primary); }
.page-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.page-info { font-size: 0.85rem; color: var(--gray-500); font-weight: 500; }

.modal-body { min-width: 600px; }
.modal-form { display: flex; flex-direction: column; gap: 1.25rem; }
.modal-form .field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.modal-form .field .required { color: var(--danger); }
.modal-form .field select, .modal-form .field input { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; background: var(--surface-input); color: var(--text-primary); }
.modal-form .field select:focus, .modal-form .field input:focus { outline: none; border-color: var(--primary); }
.modal-form .form-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
.modal-form .section-block { border: 1px solid var(--gray-100); border-radius: var(--radius-md); padding: 1rem; background: var(--gray-50); }
.modal-form .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; }
.modal-form .section-header h3 { margin: 0; font-size: 0.9rem; color: var(--gray-700); }
.modal-form .ligne { display: flex; gap: 0.5rem; margin-bottom: 0.5rem; align-items: center; }
.modal-form .ligne input { flex: 1; padding: 0.4rem 0.55rem; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); font-size: 0.82rem; font-family: inherit; background: var(--surface-input); color: var(--text-primary); }
.modal-form .ligne input:focus { outline: none; border-color: var(--primary); }
.modal-form .ligne input[type="number"] { max-width: 120px; }
.modal-form .btn-remove { background: none; border: none; color: var(--danger); font-size: 1.2rem; cursor: pointer; padding: 0 0.25rem; line-height: 1; }
.modal-form .net-section { background: var(--primary); color: white; padding: 0.75rem 1rem; border-radius: var(--radius-md); display: flex; justify-content: space-between; align-items: center; }
.modal-form .net-label { font-size: 0.9rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
.modal-form .net-value { font-size: 1.25rem; font-weight: 700; }
.modal-form .error { color: var(--danger); text-align: center; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
