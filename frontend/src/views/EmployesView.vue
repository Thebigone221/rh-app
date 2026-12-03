<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { Users, UserPlus, Download, Upload, X } from '@lucide/vue'
import BaseModal from '@/components/ui/BaseModal.vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface Departement {
  id: number
  nom: string
}

interface Employe {
  id: number
  matricule: string
  nom: string
  prenom: string
  full_name: string
  email: string
  poste: string
  statut: string
  departement?: { nom: string } | null
  user?: { id: number } | null
  manager?: { id: number; name: string } | null
  derniere_evaluation?: string | null
  avatar_url?: string
}

const auth = useAuthStore()
const employes = ref<Employe[]>([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const loading = ref(true)
const search = ref('')
const statutFilter = ref('')
const page = ref(1)
const router = useRouter()
const deleting = ref<number | null>(null)

const statutOptions = [
  { value: '', label: 'Tous', color: 'var(--gray-500)' },
  { value: 'actif', label: 'Actifs', color: 'var(--success)' },
  { value: 'conge', label: 'En congé', color: 'var(--warning)' },
  { value: 'suspendu', label: 'Suspendus', color: 'var(--danger)' },
  { value: 'termine', label: 'Anciens', color: 'var(--gray-500)' },
]

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info' | 'secondary'> = {
  actif: 'success',
  conge: 'warning',
  suspendu: 'danger',
  termine: 'default',
}

const statutLabels: Record<string, string> = {
  actif: 'Actif',
  conge: 'En congé',
  suspendu: 'Suspendu',
  termine: 'Ancien',
}

async function loadEmployes() {
  loading.value = true
  try {
    const params: Record<string, string | number> = { page: page.value, per_page: 15 }
    if (search.value) params.search = search.value
    if (statutFilter.value) params.statut = statutFilter.value
    const res = await api.get('/employes', { params })
    employes.value = res.data.data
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
  loadEmployes()
}

function goToPage(p: number) {
  page.value = p
  loadEmployes()
}

let debounceTimer: ReturnType<typeof setTimeout>
watch(search, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(loadEmployes, 300)
})

onMounted(loadEmployes)

async function supprimer(emp: Employe, event: Event) {
  event.stopPropagation()
  if (!confirm(`Désactiver l'employé ${emp.full_name} ?`)) return
  deleting.value = emp.id
  try {
    await api.delete(`/employes/${emp.id}`)
    employes.value = employes.value.filter(e => e.id !== emp.id)
  } catch (e) {
    console.error(e)
    alert("Erreur lors de la désactivation")
  } finally {
    deleting.value = null
  }
}

const importModal = ref({ show: false, loading: false, file: null as File | null, result: '' })
const resultDetails = ref({ imported: 0, updated: 0, errors: [] as string[], total: 0 })

function openImport() {
  importModal.value = { show: true, loading: false, file: null, result: '' }
  resultDetails.value = { imported: 0, updated: 0, errors: [], total: 0 }
}

function closeImport() {
  importModal.value = { show: false, loading: false, file: null, result: '' }
  resultDetails.value = { imported: 0, updated: 0, errors: [], total: 0 }
  loadEmployes()
}

function onFileChange(event: Event | DragEvent) {
  let file: File | undefined
  if ('dataTransfer' in event && event.dataTransfer?.files?.length) {
    file = event.dataTransfer.files[0]
  } else {
    const target = event.target as HTMLInputElement
    file = target.files?.[0]
  }
  if (file) {
    importModal.value.file = file
    importModal.value.result = ''
    resultDetails.value = { imported: 0, updated: 0, errors: [], total: 0 }
  }
}

async function submitImport() {
  const im = importModal.value
  if (!im.file) return
  im.loading = true
  im.result = ''
  try {
    const form = new FormData()
    form.append('file', im.file as Blob)
    const res = await api.post('/import/employes', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    resultDetails.value = res.data
    if (res.data.errors?.length) {
      im.result = `${res.data.total} traité(s) - ${res.data.errors.length} erreur(s)`
    } else {
      im.result = `Import réussi : ${res.data.imported} créé(s), ${res.data.updated} mis à jour`
    }
  } catch (e: unknown) {
    im.result = (e as ApiError).response?.data?.message || "Erreur lors de l'import"
  } finally {
    im.loading = false
  }
}

async function downloadTemplate() {
  try {
    const res = await api.get('/import/employes/template', { responseType: 'blob' })
    const url = URL.createObjectURL(new Blob([res.data], { type: 'text/csv' }))
    const a = document.createElement('a')
    a.href = url
    a.download = 'import-employes-template.csv'
    a.click()
    URL.revokeObjectURL(url)
  } catch (e) {
    console.error(e)
    alert("Erreur lors du téléchargement du template")
  }
}

const inviteModal = ref({ show: false, employe: null as Employe | null, email: '', loading: false, result: '' })

function openInvite(emp: Employe, event: Event) {
  event.stopPropagation()
  inviteModal.value = { show: true, employe: emp, email: emp.email || '', loading: false, result: '' }
}

function closeInvite() {
  inviteModal.value = { show: false, employe: null, email: '', loading: false, result: '' }
}

async function sendInvite() {
  const im = inviteModal.value
  if (!im.employe || !im.email) return
  im.loading = true
  im.result = ''
  try {
    const res = await api.post(`/employes/${im.employe.id}/invite`, { email: im.email })
    im.result = `Compte créé : ${res.data.user.email} / ${res.data.user.password}`
    loadEmployes()
  } catch (e: unknown) {
    im.result = (e as ApiError).response?.data?.message || "Erreur lors de l'invitation"
  } finally {
    im.loading = false
  }
}

// Create modal
const createModal = ref(false)
const creating = ref(false)
const createError = ref('')
const departements = ref<Departement[]>([])
const createForm = ref({
  matricule: '', nom: '', prenom: '', email: '', telephone: '', poste: '',
  date_embauche: '', type_contrat: 'CDI', statut: 'actif', departement_id: null as number | null,
  salaire_base: 0, sexe: '' as string, date_naissance: '', nationalite: '', adresse: '', ville: '',
  competences: '', langues: '',
})

function openCreate() {
  createForm.value = { matricule: '', nom: '', prenom: '', email: '', telephone: '', poste: '', date_embauche: '', type_contrat: 'CDI', statut: 'actif', departement_id: null, salaire_base: 0, sexe: '', date_naissance: '', nationalite: '', adresse: '', ville: '', competences: '', langues: '' }
  createError.value = ''
  loadDepartements()
  createModal.value = true
}

async function loadDepartements() {
  try {
    const res = await api.get('/departements')
    departements.value = res.data.data || res.data
  } catch { departements.value = [] }
}

async function submitCreate() {
  createError.value = ''
  if (!createForm.value.matricule || !createForm.value.nom || !createForm.value.prenom || !createForm.value.email || !createForm.value.poste || !createForm.value.date_embauche) {
    createError.value = 'Veuillez remplir tous les champs obligatoires.'
    return
  }
  creating.value = true
  try {
    const payload = {
      ...createForm.value,
      competences: createForm.value.competences ? createForm.value.competences.split(',').map((s: string) => s.trim()) : [],
      langues: createForm.value.langues ? createForm.value.langues.split(',').map((s: string) => s.trim()) : [],
      salaire_base: Number(createForm.value.salaire_base),
    }
    await api.post('/employes', payload)
    createModal.value = false
    await loadEmployes()
  } catch (e: unknown) {
    createError.value = (e as ApiError).response?.data?.message || "Erreur lors de la création"
  } finally {
    creating.value = false
  }
}
</script>

<template>
  <div class="employes-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">
          <Users :size="24" class="title-icon" />
          Employés
        </h2>
        <p class="page-subtitle">{{ meta.total }} collaborateur(s)</p>
      </div>
      <div class="header-actions">
        <BaseButton v-if="auth.hasAnyRole(['Admin', 'RH'])" variant="secondary" size="md" @click="openImport">
          <Upload :size="15" />
          Importer
        </BaseButton>
        <BaseButton variant="primary" size="md" @click="openCreate()">
          <UserPlus :size="18" />
          Nouvel employé
        </BaseButton>
      </div>
    </div>

    <div class="filter-bar">
      <div class="statut-tabs">
        <button
          v-for="opt in statutOptions"
          :key="opt.value"
          class="statut-tab"
          :class="{ active: statutFilter === opt.value }"
          :style="statutFilter === opt.value ? { '--tab-color': opt.color } : {}"
          @click="setStatutFilter(opt.value)"
        >
          <span class="tab-dot" :style="{ background: opt.color }"></span>
          {{ opt.label }}
        </button>
      </div>
      <BaseInput
        v-model="search"
        placeholder="Rechercher par nom, email, matricule..."
        class="search-input"
      />
    </div>

    <BaseCard>
      <div v-if="loading" class="loading-state">
        <div class="spinner" />
        <span>Chargement...</span>
      </div>

      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Matricule</th>
              <th>Nom complet</th>
              <th>Email</th>
              <th>Poste</th>
              <th>Département</th>
              <th>Statut</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="emp in employes" :key="emp.id" class="clickable" @click="router.push('/employes/' + emp.id)">
              <td class="matricule">{{ emp.matricule }}</td>
              <td>
                <div class="employee-cell">
                  <img v-if="emp.avatar_url" :src="emp.avatar_url" :alt="emp.full_name" class="employee-avatar" />
                  <div v-else class="employee-avatar employee-avatar--placeholder">
                    {{ emp.prenom?.[0] }}{{ emp.nom?.[0] }}
                  </div>
                  <div class="employee-info">
                    <strong>{{ emp.full_name }}</strong>
                    <span v-if="emp.manager" class="manager-hint">{{ emp.manager.name }}</span>
                  </div>
                </div>
              </td>
              <td>{{ emp.email }}</td>
              <td>{{ emp.poste }}</td>
              <td>{{ emp.departement?.nom || '-' }}</td>
              <td>
                <BaseBadge :variant="statutColors[emp.statut] || 'default'">
                  {{ statutLabels[emp.statut] || emp.statut }}
                </BaseBadge>
              </td>
              <td class="td-actions">
                <button class="btn-action btn-edit" title="Modifier" @click.stop="router.push('/employes/' + emp.id + '/edit')">
                  Modifier
                </button>
                <button
                  v-if="auth.hasAnyRole(['Admin', 'RH'])"
                  class="btn-action btn-delete"
                  title="Désactiver"
                  :disabled="deleting === emp.id"
                  @click.stop="supprimer(emp, $event)"
                >
                  {{ deleting === emp.id ? '...' : 'Désactiver' }}
                </button>
                <button
                  v-if="auth.hasAnyRole(['Admin', 'RH']) && !emp.user"
                  class="btn-action btn-invite"
                  title="Inviter"
                  @click.stop="openInvite(emp, $event)"
                >
                  Inviter
                </button>
              </td>
            </tr>
            <tr v-if="employes.length === 0">
              <td colspan="7" class="empty-row">Aucun employé trouvé</td>
            </tr>
          </tbody>
        </table>

        <div v-if="meta.last_page > 1" class="pagination">
          <button :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)" class="page-btn">
            ‹
          </button>
          <span class="page-info">{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)" class="page-btn">
            ›
          </button>
        </div>
      </div>
    </BaseCard>
  </div>

  <Teleport to="body">
    <div v-if="importModal.show" class="modal-overlay" @click.self="closeImport">
      <div class="modal-content" style="max-width: 520px;">
        <div class="modal-header">
          <h3>Importer des employés</h3>
          <button class="modal-close" @click="closeImport"><X :size="20" /></button>
        </div>
        <div class="modal-body">
          <p style="margin:0 0 1rem;font-size:0.88rem;color:var(--gray-500);">
            Sélectionnez un fichier CSV avec les colonnes : Matricule, Nom, Prénom, Email, Poste, Département, etc.
          </p>
          <div
            class="upload-zone"
            :class="{ 'has-file': importModal.file }"
            @dragover.prevent
            @drop.prevent="onFileChange"
          >
            <input
              ref="fileInput"
              type="file"
              accept=".csv,.txt"
              class="file-input"
              @change="onFileChange"
            />
            <div class="upload-placeholder">
              <template v-if="!importModal.file">
                <Upload :size="24" class="upload-icon" />
                <span>Cliquez ou déposez un fichier CSV ici</span>
              </template>
              <span v-else class="file-name">{{ importModal.file.name }}</span>
            </div>
          </div>
          <button class="link-btn" @click="downloadTemplate" :disabled="importModal.loading">
            <Download :size="14" />
            Télécharger le modèle CSV
          </button>
          <div v-if="resultDetails.total > 0 && resultDetails.errors.length === 0" class="import-success">
            {{ resultDetails.imported }} créé(s), {{ resultDetails.updated }} mis à jour
          </div>
          <div v-if="resultDetails.errors.length > 0" class="import-errors">
            <strong>{{ resultDetails.errors.length }} erreur(s) :</strong>
            <ul>
              <li v-for="(err, i) in resultDetails.errors.slice(0, 10)" :key="i">{{ err }}</li>
              <li v-if="resultDetails.errors.length > 10">... et {{ resultDetails.errors.length - 10 }} autre(s)</li>
            </ul>
          </div>
          <div v-if="importModal.result && !resultDetails.total" class="import-error">
            {{ importModal.result }}
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-cancel" @click="closeImport">Fermer</button>
          <button
            class="btn-generate"
            :disabled="!importModal.file || importModal.loading"
            @click="submitImport"
          >
            {{ importModal.loading ? 'Importation...' : 'Importer' }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="inviteModal.show" class="modal-overlay" @click.self="closeInvite">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Inviter {{ inviteModal.employe?.full_name }}</h3>
          <button class="modal-close" @click="closeInvite"><X :size="20" /></button>
        </div>
        <div class="modal-body">
          <div class="modal-field">
            <label>Email du compte</label>
            <input v-model="inviteModal.email" type="email" placeholder="email@sonatel.sn" :disabled="inviteModal.loading" />
          </div>
          <div v-if="inviteModal.result" class="invite-result" :class="{ error: inviteModal.result.includes('Erreur') }">
            {{ inviteModal.result }}
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-cancel" @click="closeInvite">Fermer</button>
          <button class="btn-generate" @click="sendInvite" :disabled="!inviteModal.email || inviteModal.loading">
            {{ inviteModal.loading ? 'Envoi...' : 'Créer le compte' }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <!-- Modal nouvel employé -->
  <BaseModal :show="createModal" @close="createModal = false" title="Nouvel employé" size="lg">
    <div class="modal-body">
      <form @submit.prevent="submitCreate" class="create-form">
        <div class="form-grid">
          <div class="field">
            <label>Matricule *</label>
            <input v-model="createForm.matricule" required />
          </div>
          <div class="field">
            <label>Nom *</label>
            <input v-model="createForm.nom" required />
          </div>
          <div class="field">
            <label>Prénom *</label>
            <input v-model="createForm.prenom" required />
          </div>
          <div class="field">
            <label>Email *</label>
            <input v-model="createForm.email" type="email" required />
          </div>
          <div class="field">
            <label>Téléphone</label>
            <input v-model="createForm.telephone" />
          </div>
          <div class="field">
            <label>Poste *</label>
            <input v-model="createForm.poste" required />
          </div>
          <div class="field">
            <label>Département</label>
            <select v-model="createForm.departement_id">
              <option :value="null">-- Sélectionner --</option>
              <option v-for="d in departements" :key="d.id" :value="d.id">{{ d.nom }}</option>
            </select>
          </div>
          <div class="field">
            <label>Date d'embauche *</label>
            <input v-model="createForm.date_embauche" type="date" required />
          </div>
          <div class="field">
            <label>Type de contrat</label>
            <select v-model="createForm.type_contrat">
              <option value="CDI">CDI</option>
              <option value="CDD">CDD</option>
              <option value="Stage">Stage</option>
              <option value="Freelance">Freelance</option>
            </select>
          </div>
          <div class="field">
            <label>Salaire de base (FCFA)</label>
            <input v-model.number="createForm.salaire_base" type="number" min="0" />
          </div>
          <div class="field">
            <label>Statut</label>
            <select v-model="createForm.statut">
              <option value="actif">Actif</option>
              <option value="conge">En congé</option>
              <option value="suspendu">Suspendu</option>
              <option value="termine">Terminé</option>
            </select>
          </div>
          <div class="field">
            <label>Sexe</label>
            <select v-model="createForm.sexe">
              <option value="">--</option>
              <option value="M">Masculin</option>
              <option value="F">Féminin</option>
            </select>
          </div>
          <div class="field">
            <label>Date de naissance</label>
            <input v-model="createForm.date_naissance" type="date" />
          </div>
          <div class="field">
            <label>Nationalité</label>
            <input v-model="createForm.nationalite" />
          </div>
          <div class="field full">
            <label>Compétences (séparées par des virgules)</label>
            <input v-model="createForm.competences" placeholder="PHP, Laravel, MySQL, ..." />
          </div>
          <div class="field full">
            <label>Langues (séparées par des virgules)</label>
            <input v-model="createForm.langues" placeholder="Français, Anglais, ..." />
          </div>
        </div>
        <p v-if="createError" class="create-error">{{ createError }}</p>
        <div class="modal-actions">
          <BaseButton variant="ghost" @click="createModal = false" :disabled="creating">Annuler</BaseButton>
          <BaseButton variant="primary" type="submit" :disabled="creating">
            {{ creating ? 'Création...' : 'Créer' }}
          </BaseButton>
        </div>
      </form>
    </div>
  </BaseModal>
</template>

<style scoped>
.employes-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.title-icon {
  color: var(--primary);
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}

/* Filter bar */
.filter-bar {
  display: flex;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}
.statut-tabs {
  display: flex;
  gap: 0.35rem;
  background: var(--background-card);
  padding: 0.3rem;
  border-radius: var(--radius-md);
  border: 1px solid var(--gray-200);
}
.statut-tab {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.75rem;
  border: none;
  background: transparent;
  border-radius: var(--radius-md);
  font-size: 0.82rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
  white-space: nowrap;
}
.statut-tab:hover {
  color: var(--gray-900);
  background: var(--gray-50);
}
.statut-tab.active {
  background: var(--background-card);
  color: var(--gray-900);
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  font-weight: 600;
}
.tab-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  flex-shrink: 0;
}
.search-input {
  flex: 1;
  min-width: 200px;
  max-width: 350px;
  padding: 0.5rem 0.85rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  background: var(--surface-input);
  color: var(--text-primary);
  outline: none;
}
.search-input:focus { border-color: var(--primary); }

/* Table */
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.spinner {
  width: 24px;
  height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.table-wrapper {
  overflow-x: auto;
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}
thead th {
  padding: 0.75rem 1rem;
  text-align: left;
  font-weight: 600;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--gray-500);
  border-bottom: 1px solid var(--gray-200);
  white-space: nowrap;
}
tbody td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--gray-50);
  color: var(--gray-800);
  vertical-align: middle;
}
tbody tr {
  transition: background 0.15s;
}
tbody tr:hover {
  background: var(--gray-50);
}
tbody tr:last-child td {
  border-bottom: none;
}
.matricule {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-weight: 600;
  color: var(--primary);
}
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
  background: var(--primary-surface, var(--gray-100));
  color: var(--primary);
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
}
.employee-info {
  display: flex;
  flex-direction: column;
}
.manager-hint {
  display: block;
  font-size: 0.72rem;
  color: var(--gray-400);
  font-weight: 400;
  margin-top: 0.1rem;
}
.empty-row {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
}
.clickable {
  cursor: pointer;
}
.th-actions {
  width: 180px;
  text-align: center;
}
.td-actions {
  display: flex;
  gap: 0.35rem;
  justify-content: center;
}
.btn-action {
  padding: 0.3rem 0.7rem;
  border: 1px solid var(--border-color);
  border-radius: var(--radius-sm);
  font-size: 0.78rem;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
}
.btn-action:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.btn-edit {
  background: var(--background-card);
  color: var(--primary);
  border-color: var(--primary);
}
.btn-edit:hover {
  background: var(--primary);
  color: white;
}
.btn-delete {
  background: var(--background-card);
  color: var(--danger);
  border-color: var(--danger);
}
.btn-delete:hover {
  background: var(--danger);
  color: white;
}
.btn-invite {
  background: var(--background-card);
  color: var(--secondary);
  border-color: var(--secondary);
}
.btn-invite:hover {
  background: var(--secondary);
  color: white;
}

/* Pagination */
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 1rem 0 0.5rem;
  border-top: 1px solid var(--gray-100);
  margin-top: 0.5rem;
}
.page-btn {
  width: 32px;
  height: 32px;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  color: var(--gray-600);
  font-size: 1rem;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}
.page-btn:hover:not(:disabled) {
  border-color: var(--primary);
  color: var(--primary);
}
.page-btn:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.page-info {
  font-size: 0.85rem;
  color: var(--gray-500);
  font-weight: 500;
}

/* Modal */
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 90%; max-width: 440px; max-height: 85vh; overflow-y: auto; box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); }
.modal-header h3 { margin: 0; font-size: 1.05rem; color: var(--gray-900); }
.modal-close { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 0; display: flex; }
.modal-close:hover { color: var(--gray-900); }
.modal-body { padding: 1.25rem 1.5rem; }
.modal-field { margin-bottom: 1rem; }
.modal-field label { display: block; font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.3rem; font-weight: 500; }
.modal-field input { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; box-sizing: border-box; font-family: inherit; }
.modal-field input:focus { outline: none; border-color: var(--primary); }
.invite-result { padding: 0.75rem; background: var(--success-light); border-radius: var(--radius-md); font-size: 0.85rem; color: var(--success); word-break: break-all; }
.invite-result.error { background: var(--danger-light); color: var(--danger); }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-color); }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; color: var(--text-secondary); font-family: inherit; }
.btn-generate { padding: 0.5rem 1.25rem; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; font-family: "Bricolage Grotesque", sans-serif; }
.btn-generate:hover:not(:disabled) { background: var(--primary-dark); }
.btn-generate:disabled { opacity: 0.6; cursor: not-allowed; }
.header-actions { display: flex; gap: 0.5rem; }
.upload-zone { border: 2px dashed var(--gray-300); border-radius: var(--radius-md); padding: 1.5rem; text-align: center; cursor: pointer; transition: all 0.15s; margin-bottom: 0.75rem; display: flex; flex-direction: column; align-items: center; gap: 0.5rem; }
.upload-zone:hover { border-color: var(--primary); background: var(--gray-50); }
.upload-zone.has-file { border-color: var(--success); background: var(--success-light); }
.file-input { display: none; }
.upload-icon { color: var(--gray-400); }
.upload-placeholder { color: var(--gray-500); font-size: 0.9rem; }
.file-name { font-weight: 600; color: var(--gray-800); }
.link-btn { background: none; border: none; color: var(--primary); cursor: pointer; font-size: 0.85rem; padding: 0; text-decoration: underline; font-family: inherit; display: inline-flex; align-items: center; gap: 0.3rem; }
.link-btn:disabled { opacity: 0.5; cursor: not-allowed; }
.import-success { margin-top: 0.75rem; padding: 0.75rem; background: var(--success-light); border-radius: var(--radius-md); color: var(--success); font-size: 0.88rem; }
.import-errors { margin-top: 0.75rem; padding: 0.75rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.85rem; }
.import-errors ul { margin: 0.4rem 0 0; padding-left: 1.2rem; }
.import-errors li { margin-bottom: 0.2rem; }
.import-error { margin-top: 0.75rem; padding: 0.75rem; background: var(--danger-light); border-radius: var(--radius-md); color: var(--danger); font-size: 0.88rem; }

.create-form { display: flex; flex-direction: column; gap: 1rem; }
.create-form .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.create-form .field { display: flex; flex-direction: column; }
.create-form .field.full { grid-column: span 2; }
.create-form label { font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.create-form input, .create-form select { width: 100%; padding: 0.5rem 0.65rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.85rem; font-family: inherit; box-sizing: border-box; }
.create-form input:focus, .create-form select:focus { outline: none; border-color: var(--primary); }
.create-error { color: var(--danger); text-align: center; font-size: 0.88rem; }
.modal-actions { display: flex; justify-content: flex-end; gap: 0.75rem; }
</style>
