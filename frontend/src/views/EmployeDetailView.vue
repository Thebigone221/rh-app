<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import {
  FileSignature, ScrollText, Award, FileText, FileX2,
  AlertTriangle, TrendingUp, ArrowUpRight, ShieldAlert,
  Download, X,
} from '@lucide/vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface Contrat {
  id: number
  type: string
  date_debut: string
  date_fin?: string | null
  duree?: number | null
  salaire?: number | string | null
}

interface Evaluation {
  id: number
  date: string
  score: number
  commentaires?: string | null
}

interface Conge {
  id: number
  type: string
  date_debut: string
  date_fin: string
  duree: number
  statut: string
}

interface Bulletin {
  id: number
  mois: number
  annee: number
  net_a_payer: number | string
  statut: string
}

interface Prediction {
  id: number
  type_prediction: string
  valeur: number
  niveau_confidence: number
  facteurs_risque?: string[]
}

interface EmployeDetail {
  id: number
  full_name: string
  prenom: string
  nom: string
  avatar_url?: string | null
  poste: string
  departement?: { nom: string } | null
  statut: string
  matricule: string
  email: string
  telephone?: string | null
  date_naissance?: string | null
  sexe?: string | null
  nationalite?: string | null
  date_embauche: string
  type_contrat: string
  salaire_base?: number | null
  competences?: string[] | null
  contrats?: Contrat[]
  evaluations?: Evaluation[]
  conges?: Conge[]
  bulletins?: Bulletin[]
  predictions?: Prediction[]
  score_turnover: number | null
  score_performance: number | null
}

interface CareerPlan {
  id: number
  statut: string
  date_debut: string
  date_fin_prevue?: string | null
  poste_actuel: string
  poste_cible: string
  objectifs?: string[]
}

interface CongeBalance {
  solde_annuel: number
  jours_acquis: number
  jours_acquis_annuel: number
  jours_pris: number
  jours_pris_annuel: number
  jours_reportes: number
  solde_exceptionnel: number
  bonus_anciennete: number
  enfant_a_charge: number
}

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const employe = ref<EmployeDetail | null>(null)
const loading = ref(true)
const activeTab = ref<'infos' | 'contrats' | 'evaluations' | 'conges' | 'bulletins' | 'ia' | 'documents' | 'carriere'>('infos')
const carrierePlans = ref<CareerPlan[]>([])

const canUseIA = computed(() => auth.hasAnyRole(['Admin', 'RH']))
const canManageDocs = computed(() => auth.hasAnyRole(['Admin', 'RH']))

const documentTypes = [
  { id: 'contrat-travail',    icon: FileSignature,  title: 'Contrat de Travail',     desc: "Contrat d'embauche complet",                                        requiresMotif: false },
  { id: 'attestation-travail', icon: ScrollText,     title: 'Attestation de Travail',  desc: 'Justificatif demploi actuel',                                      requiresMotif: false },
  { id: 'certificat-emploi',   icon: Award,          title: 'Certificat dEmploi',      desc: 'Délivré en fin de contrat',                                        requiresMotif: false },
  { id: 'lettre-embauche',     icon: FileText,       title: "Lettre d'Embauche",       desc: 'Offre formelle de recrutement',                                    requiresMotif: false },
  { id: 'lettre-fin-contrat',  icon: FileX2,         title: 'Lettre de Fin de Contrat', desc: 'Notification de rupture de contrat',                               requiresMotif: true },
  { id: 'lettre-avertissement',icon: AlertTriangle,  title: "Lettre d'Avertissement",   desc: 'Rappel à lordre',                                                  requiresMotif: true },
  { id: 'lettre-promotion',    icon: TrendingUp,     title: 'Lettre de Promotion',      desc: 'Notification de changement de grade',                               requiresMotif: true },
  { id: 'lettre-mutation',     icon: ArrowUpRight,   title: 'Lettre de Mutation',       desc: 'Changement de poste ou de lieu',                                    requiresMotif: true },
  { id: 'lettre-disciplinaire',icon: ShieldAlert,    title: 'Lettre Disciplinaire',     desc: 'Sanction ou mesure disciplinaire',                                  requiresMotif: true },
]

const docModal = ref({ show: false, type: '', title: '', motif: '', loading: false })
const extraFields = ref<Record<string, string>>({})
const congeBalance = ref<CongeBalance | null>(null)
const enfantCount = ref(0)
const savingEnfant = ref(false)
const enfantMsg = ref('')
const enfantOk = ref(false)

async function saveEnfant() {
  if (!employe.value) return
  savingEnfant.value = true
  enfantMsg.value = ''
  try {
    await api.patch('/conges/balance/enfant', { employe_id: employe.value.id, enfant_a_charge: enfantCount.value })
    enfantMsg.value = 'Mis à jour'
    enfantOk.value = true
    congeBalance.value!.enfant_a_charge = enfantCount.value
  } catch (e: unknown) {
    enfantMsg.value = (e as ApiError).response?.data?.message || 'Erreur'
    enfantOk.value = false
  } finally {
    savingEnfant.value = false
  }
}

async function loadCareerPlans() {
  try {
    const res = await api.get('/career-plans', { params: { employe_id: route.params.id, per_page: 999 } })
    carrierePlans.value = res.data.data ?? res.data ?? []
  } catch {
    carrierePlans.value = []
  }
}

async function loadCongeBalance() {
  try {
    const res = await api.get('/conges/balance', { params: { employe_id: route.params.id } })
    congeBalance.value = Array.isArray(res.data) ? res.data[0] : res.data.data?.[0] ?? res.data
    enfantCount.value = congeBalance.value?.enfant_a_charge ?? 0
  } catch {
    congeBalance.value = null
  }
}

onMounted(async () => {
  try {
    const res = await api.get(`/employes/${route.params.id}`)
    employe.value = res.data.data
    loadCongeBalance()
    loadCareerPlans()
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function predictTurnover() {
  if (!employe.value) return
  try {
    const res = await api.post('/ia/predict/turnover', { employe_id: employe.value.id })
    employe.value.score_turnover = res.data.valeur
  } catch (e) {
    console.error(e)
  }
}

async function predictPerformance() {
  if (!employe.value) return
  try {
    const res = await api.post('/ia/predict/performance', { employe_id: employe.value.id })
    employe.value.score_performance = res.data.valeur
  } catch (e) {
    console.error(e)
  }
}

function openDocModal(doc: { id: string; title: string }) {
  docModal.value = { show: true, type: doc.id, title: doc.title, motif: '', loading: false }
  extraFields.value = {}
}

function closeDocModal() {
  docModal.value = { show: false, type: '', title: '', motif: '', loading: false }
  extraFields.value = {}
}

async function downloadDocument() {
  if (!employe.value) return
  const doc = docModal.value
  doc.loading = true
  try {
    const params: Record<string, string> = {}
    if (doc.motif) params.motif = doc.motif
    Object.entries(extraFields.value).forEach(([k, v]) => { if (v) params[k] = v })
    const res = await api.get(`/employes/${employe.value.id}/documents/${doc.type}`, { params, responseType: 'blob' })
    const url = window.URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }))
    const a = document.createElement('a')
    a.href = url
    a.download = `${doc.type}-${employe.value.matricule}.pdf`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)
    closeDocModal()
  } catch (e) {
    console.error(e)
  } finally {
    doc.loading = false
  }
}

async function downloadDirect(typeId: string) {
  if (!employe.value) return
  try {
    const res = await api.get(`/employes/${employe.value.id}/documents/${typeId}`, { responseType: 'blob' })
    const url = window.URL.createObjectURL(new Blob([res.data], { type: 'application/pdf' }))
    const a = document.createElement('a')
    a.href = url
    a.download = `${typeId}-${employe.value.matricule}.pdf`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)
  } catch (e) {
    console.error(e)
  }
}

async function supprimer() {
  if (!employe.value) return
  if (!confirm(`Supprimer l'employé ${employe.value.full_name} ? Cette action le désactive définitivement.`)) return
  try {
    await api.delete(`/employes/${employe.value.id}`)
    router.push('/employes')
  } catch (e) {
    console.error(e)
    alert("Erreur lors de la suppression")
  }
}

function getDocVariant(id: string): string {
  if (id.includes('avertissement') || id.includes('disciplinaire')) return 'warning'
  if (id.includes('promotion')) return 'success'
  if (id.includes('mutation')) return 'info'
  if (id.includes('fin-contrat')) return 'danger'
  return 'default'
}
</script>

<template>
  <div class="detail">
    <div v-if="loading" class="loading">Chargement...</div>
    <template v-else-if="employe">
      <div class="header-card">
        <div class="avatar">
          <img v-if="employe.avatar_url" :src="employe.avatar_url" :alt="employe.full_name" class="avatar-img-detail" />
          <span v-else>{{ employe.prenom[0] }}{{ employe.nom[0] }}</span>
        </div>
        <div class="header-info">
          <h1>{{ employe.full_name }}</h1>
          <p class="subtitle">{{ employe.poste }} · {{ employe.departement?.nom || 'Sans département' }}</p>
          <span :class="'badge badge-' + employe.statut">{{ employe.statut }}</span>
        </div>
        <div class="header-actions">
          <button class="btn-action btn-edit" @click="router.push('/employes/' + employe.id + '/edit')">Modifier</button>
          <button v-if="auth.hasAnyRole(['Admin', 'RH'])" class="btn-action btn-delete" @click="supprimer">Supprimer</button>
        </div>
      </div>

      <div class="score-bar" v-if="employe.score_turnover !== null">
        <div class="score-item">
          <span>Risque Turnover: {{ (employe.score_turnover * 100).toFixed(0) }}%</span>
          <div class="bar"><div class="fill" :style="{ width: (employe.score_turnover * 100) + '%', background: employe.score_turnover > 0.6 ? 'var(--danger)' : employe.score_turnover > 0.3 ? 'var(--warning)' : 'var(--success)' }"></div></div>
        </div>
        <div class="score-item" v-if="employe.score_performance !== null">
          <span>Performance: {{ (employe.score_performance * 100).toFixed(0) }}%</span>
          <div class="bar"><div class="fill" :style="{ width: (employe.score_performance * 100) + '%', background: 'var(--primary)' }"></div></div>
        </div>
      </div>

      <div class="tabs">
        <button :class="{ active: activeTab === 'infos' }" @click="activeTab = 'infos'">Informations</button>
        <button :class="{ active: activeTab === 'contrats' }" @click="activeTab = 'contrats'">Contrats</button>
        <button :class="{ active: activeTab === 'evaluations' }" @click="activeTab = 'evaluations'">Évaluations</button>
        <button :class="{ active: activeTab === 'bulletins' }" @click="activeTab = 'bulletins'">Bulletins</button>
        <button :class="{ active: activeTab === 'carriere' }" @click="activeTab = 'carriere'">Carrière</button>
        <button :class="{ active: activeTab === 'conges' }" @click="activeTab = 'conges'">Congés</button>
        <button v-if="canUseIA" :class="{ active: activeTab === 'ia' }" @click="activeTab = 'ia'">Prédictions IA</button>
        <button v-if="canManageDocs" :class="{ active: activeTab === 'documents' }" @click="activeTab = 'documents'">Documents</button>
      </div>

      <div class="tab-content">
        <div v-if="activeTab === 'infos'" class="info-grid">
          <div class="field"><label>Matricule</label><span>{{ employe.matricule }}</span></div>
          <div class="field"><label>Email</label><span>{{ employe.email }}</span></div>
          <div class="field"><label>Téléphone</label><span>{{ employe.telephone || '-' }}</span></div>
          <div class="field"><label>Date naissance</label><span>{{ employe.date_naissance || '-' }}</span></div>
          <div class="field"><label>Sexe</label><span>{{ employe.sexe || '-' }}</span></div>
          <div class="field"><label>Nationalité</label><span>{{ employe.nationalite || '-' }}</span></div>
          <div class="field"><label>Date embauche</label><span>{{ employe.date_embauche }}</span></div>
          <div class="field"><label>Type contrat</label><span>{{ employe.type_contrat }}</span></div>
          <div class="field"><label>Salaire base</label><span>{{ employe.salaire_base?.toLocaleString() || 0 }} FCFA</span></div>
          <div class="field"><label>Compétences</label><span>{{ employe.competences?.join(', ') || '-' }}</span></div>
        </div>
        <div v-else-if="activeTab === 'contrats'">
          <p v-if="!employe.contrats?.length" class="empty">Aucun contrat enregistré</p>
          <div v-for="c in employe.contrats" :key="c.id" class="contrat-card">
            <div class="contrat-header">
              <span class="contrat-type">{{ c.type }}</span>
              <span class="contrat-dates">{{ c.date_debut }} → {{ c.date_fin || 'Indéterminée' }}</span>
            </div>
            <div class="contrat-details">
              <span>Durée : {{ c.duree ? c.duree + ' mois' : 'Indéterminée' }}</span>
              <span v-if="c.salaire">Salaire : {{ Number(c.salaire).toLocaleString('fr-FR') }} FCFA</span>
            </div>
          </div>
        </div>
        <div v-else-if="activeTab === 'evaluations'">
          <p v-if="!employe.evaluations?.length" class="empty">Aucune évaluation</p>
          <div v-for="ev in employe.evaluations" :key="ev.id" class="eval-card">
            <div class="eval-header">
              <strong>{{ ev.date }}</strong>
              <span class="score">Score: {{ ev.score }}/100</span>
            </div>
            <p>{{ ev.commentaires || 'Aucun commentaire' }}</p>
          </div>
        </div>
        <div v-else-if="activeTab === 'carriere'">
          <div class="section-header" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
            <h4 class="subsection-title" style="margin:0;padding:0;border:none;">Plans de carrière</h4>
          </div>
          <p v-if="carrierePlans.length === 0" class="empty">Aucun plan de carrière</p>
          <div v-for="p in carrierePlans" :key="p.id" class="contrat-card">
            <div class="contrat-header">
              <span :class="'badge badge-' + (p.statut === 'termine' ? 'approuve' : p.statut === 'en_cours' ? 'conge' : 'refuse')">
                {{ p.statut === 'termine' ? 'Terminé' : p.statut === 'en_cours' ? 'En cours' : p.statut === 'abandonne' ? 'Abandonné' : 'Brouillon' }}
              </span>
              <span class="contrat-dates">{{ p.date_debut }} → {{ p.date_fin_prevue || 'Non définie' }}</span>
            </div>
            <div class="plan-path">
              <span class="path-step">{{ p.poste_actuel }}</span>
              <span class="path-arrow">→</span>
              <span class="path-step target">{{ p.poste_cible }}</span>
            </div>
            <ul v-if="p.objectifs?.length" style="margin:0.5rem 0 0;padding-left:1.25rem;">
              <li v-for="(obj, i) in p.objectifs" :key="i" style="font-size:0.85rem;color:var(--gray-600);">{{ obj }}</li>
            </ul>
          </div>
        </div>

        <div v-else-if="activeTab === 'conges'">
          <!-- Solde congés -->
          <div v-if="congeBalance" class="balance-grid">
            <div class="balance-item">
              <span class="balance-label">Solde annuel</span>
              <span class="balance-value" :class="congeBalance.solde_annuel < 0 ? 'neg' : 'pos'">
                {{ congeBalance.solde_annuel ?? 0 }}j
              </span>
            </div>
            <div class="balance-item">
              <span class="balance-label">Acquis</span>
              <span class="balance-value">{{ congeBalance.jours_acquis ?? congeBalance.jours_acquis_annuel ?? 0 }}j</span>
            </div>
            <div class="balance-item">
              <span class="balance-label">Pris</span>
              <span class="balance-value">{{ congeBalance.jours_pris ?? congeBalance.jours_pris_annuel ?? 0 }}j</span>
            </div>
            <div class="balance-item">
              <span class="balance-label">Reportés</span>
              <span class="balance-value">{{ congeBalance.jours_reportes ?? 0 }}j</span>
            </div>
            <div class="balance-item">
              <span class="balance-label">Exceptionnel</span>
              <span class="balance-value">{{ congeBalance.solde_exceptionnel ?? 0 }}j</span>
            </div>
            <div class="balance-item">
              <span class="balance-label">Bonus ancienneté</span>
              <span class="balance-value">{{ congeBalance.bonus_anciennete ?? 0 }}j</span>
            </div>
          </div>

          <!-- Enfants à charge -->
          <div v-if="canManageDocs" class="enfant-section">
            <div class="enfant-field">
              <label>Enfants à charge (bonus congé)</label>
              <div class="enfant-input-group">
                <input v-model.number="enfantCount" type="number" min="0" max="20" class="enfant-input" />
                <button class="btn-save-enfant" @click="saveEnfant" :disabled="savingEnfant">
                  {{ savingEnfant ? '...' : 'Enregistrer' }}
                </button>
                <span v-if="enfantMsg" :class="'enfant-msg ' + (enfantOk ? 'success' : 'error')">{{ enfantMsg }}</span>
              </div>
            </div>
          </div>

          <!-- Historique congés -->
          <h4 class="subsection-title">Historique des congés</h4>
          <p v-if="!employe.conges?.length" class="empty">Aucun congé</p>
          <div v-for="c in employe.conges" :key="c.id" class="conge-card">
            <div class="conge-row">
              <span class="conge-type">{{ c.type }}</span>
              <span class="conge-dates">{{ c.date_debut }} → {{ c.date_fin }}</span>
              <span class="conge-duree">{{ c.duree }}j</span>
              <span :class="'badge badge-' + c.statut">{{ c.statut }}</span>
            </div>
          </div>
        </div>
        <div v-else-if="activeTab === 'bulletins'">
          <p v-if="!employe.bulletins?.length" class="empty">Aucun bulletin de paie</p>
          <div v-for="b in employe.bulletins" :key="b.id" class="bulletin-card">
            <div class="bulletin-header">
              <strong>{{ String(b.mois).padStart(2, '0') }}/{{ b.annee }}</strong>
              <span class="bulletin-net">{{ Number(b.net_a_payer).toLocaleString('fr-FR') }} FCFA</span>
              <span :class="'badge badge-' + b.statut">{{ b.statut }}</span>
            </div>
          </div>
        </div>
        <div v-else-if="activeTab === 'ia'" class="ia-tab">
          <div class="ia-actions">
            <button @click="predictTurnover" class="btn-ia">Prédire Turnover</button>
            <button @click="predictPerformance" class="btn-ia">Prédire Performance</button>
          </div>
          <p v-if="!employe.predictions?.length" class="empty">Aucune prédiction IA. Utilisez les boutons ci-dessus.</p>
          <div v-for="p in employe.predictions" :key="p.id" class="pred-card">
            <h4>{{ p.type_prediction }}</h4>
            <p>Valeur: {{ (p.valeur * 100).toFixed(0) }}% · Confiance: {{ (p.niveau_confidence * 100).toFixed(0) }}%</p>
            <p><small>Facteurs: {{ p.facteurs_risque?.join(', ') }}</small></p>
          </div>
        </div>
        <div v-else-if="activeTab === 'documents'" class="documents-tab">
          <div class="doc-grid">
            <div v-for="doc in documentTypes" :key="doc.id" class="doc-card" :class="'doc-' + getDocVariant(doc.id)">
              <div class="doc-icon">
                <component :is="doc.icon" :size="24" />
              </div>
              <div class="doc-info">
                <h4>{{ doc.title }}</h4>
                <p>{{ doc.desc }}</p>
              </div>
              <button class="doc-btn" @click="doc.requiresMotif ? openDocModal(doc) : downloadDirect(doc.id)" title="Télécharger">
                <Download :size="18" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>

  <!-- Modal for documents requiring text input -->
  <div v-if="docModal.show" class="modal-overlay" @click.self="closeDocModal">
    <div class="modal-content">
      <div class="modal-header">
        <h3>{{ docModal.title }}</h3>
        <button class="modal-close" @click="closeDocModal"><X :size="20" /></button>
      </div>
      <div class="modal-body">
        <div class="modal-field">
          <label>Motif / Description <span class="required">*</span></label>
          <textarea v-model="docModal.motif" rows="4" placeholder="Saisissez le motif ou la description..."></textarea>
        </div>
        <template v-if="docModal.type === 'lettre-promotion'">
          <div class="modal-field">
            <label>Nouveau poste <span class="required">*</span></label>
            <input v-model="extraFields.nouveau_poste" placeholder="Intitulé du nouveau poste" />
          </div>
          <div class="modal-field">
            <label>Nouveau salaire</label>
            <input v-model="extraFields.nouveau_salaire" type="number" placeholder="Salaire mensuel brut" />
          </div>
          <div class="modal-field">
            <label>Date d'effet</label>
            <input v-model="extraFields.date_effet" type="date" />
          </div>
        </template>
        <template v-if="docModal.type === 'lettre-mutation'">
          <div class="modal-field">
            <label>Nouveau poste <span class="required">*</span></label>
            <input v-model="extraFields.nouveau_poste" placeholder="Intitulé du nouveau poste" />
          </div>
          <div class="modal-field">
            <label>Nouveau département</label>
            <input v-model="extraFields.nouveau_departement" placeholder="Département d'affectation" />
          </div>
          <div class="modal-field">
            <label>Nouveau lieu</label>
            <input v-model="extraFields.nouveau_lieu" placeholder="Lieu d'affectation" />
          </div>
          <div class="modal-field">
            <label>Date d'effet</label>
            <input v-model="extraFields.date_effet" type="date" />
          </div>
        </template>
        <template v-if="docModal.type === 'lettre-disciplinaire'">
          <div class="modal-field">
            <label>Sanction retenue <span class="required">*</span></label>
            <textarea v-model="extraFields.sanction" rows="3" placeholder="Nature de la sanction"></textarea>
          </div>
          <div class="modal-field">
            <label>Date d'entretien</label>
            <input v-model="extraFields.date_entretien" type="date" />
          </div>
          <div class="modal-field">
            <label>Date d'effet</label>
            <input v-model="extraFields.date_effet" type="date" />
          </div>
        </template>
        <template v-if="docModal.type === 'lettre-fin-contrat'">
          <div class="modal-field">
            <label>Date d'effet <span class="required">*</span></label>
            <input v-model="extraFields.date_effet" type="date" />
          </div>
          <div class="modal-field">
            <label>Date d'entretien</label>
            <input v-model="extraFields.date_entretien" type="date" />
          </div>
        </template>
        <template v-if="docModal.type === 'lettre-avertissement'">
          <div class="modal-field">
            <label>Date d'effet</label>
            <input v-model="extraFields.date_effet" type="date" />
          </div>
        </template>
      </div>
      <div class="modal-footer">
        <button class="btn-cancel" @click="closeDocModal">Annuler</button>
        <button class="btn-generate" @click="downloadDocument" :disabled="!docModal.motif || docModal.loading">
          {{ docModal.loading ? 'Génération...' : 'Générer & Télécharger' }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.loading { text-align: center; padding: 2rem; color: var(--text-secondary); }
.header-card { background: var(--background-card); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); display: flex; align-items: center; gap: 1.5rem; margin-bottom: 1rem; }
.avatar { width: 60px; height: 60px; border-radius: 50%; background: var(--text-primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; overflow: hidden; }
.avatar-img-detail { width: 100%; height: 100%; object-fit: cover; }
.header-info h1 { margin: 0; color: var(--text-primary); }
.subtitle { color: var(--text-secondary); margin: 0.2rem 0; }
.header-actions { margin-left: auto; display: flex; gap: 0.5rem; }
.btn-ia { padding: 0.5rem 1rem; background: var(--primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.85rem; }
.btn-action { padding: 0.4rem 0.85rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.82rem; cursor: pointer; transition: all 0.15s; font-family: inherit; }
.btn-edit { background: var(--background-card); color: var(--text-primary); border-color: var(--text-primary); }
.btn-edit:hover { background: var(--text-primary); color: white; }
.btn-delete { background: var(--background-card); color: var(--danger); border-color: var(--danger); }
.btn-delete:hover { background: var(--danger); color: white; }
.ia-actions { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
.score-bar { background: var(--background-card); border-radius: var(--radius-md); padding: 1rem; box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); margin-bottom: 1rem; }
.score-item { margin-bottom: 0.5rem; }
.score-item span { font-size: 0.85rem; color: var(--text-secondary); display: block; margin-bottom: 0.2rem; }
.bar { height: 8px; background: var(--border-light); border-radius: var(--radius-md); overflow: hidden; }
.fill { height: 100%; border-radius: var(--radius-md); transition: width 0.5s; }
.tabs { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
.tabs button { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; }
.tabs button.active { background: var(--text-primary); color: white; border-color: var(--text-primary); }
.tab-content { background: var(--background-card); border-radius: var(--radius-md); padding: 1.5rem; box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; }
.field label { display: block; font-size: 0.8rem; color: var(--text-muted); margin-bottom: 0.2rem; }
.field span { color: var(--gray-800); font-weight: 500; }
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: var(--radius-md); font-size: 0.8rem; }
.badge-actif { background: var(--success-light); color: var(--success); }
.badge-conge { background: var(--warning-light); color: var(--warning); }
.badge-en_attente { background: var(--warning-light); color: var(--warning); }
.badge-approuve { background: var(--success-light); color: var(--success); }
.badge-refuse { background: var(--danger-light); color: var(--danger); }
.eval-card, .conge-card, .pred-card { padding: 1rem; border: 1px solid var(--border-light); border-radius: var(--radius-md); margin-bottom: 0.5rem; }
.eval-header { display: flex; justify-content: space-between; margin-bottom: 0.5rem; }
.score { color: var(--text-primary); font-weight: bold; }
.empty { color: var(--text-muted); text-align: center; padding: 2rem; }
.contrat-card, .bulletin-card { padding: 0.85rem 1rem; border: 1px solid var(--border-light); border-radius: var(--radius-md); margin-bottom: 0.5rem; display: flex; flex-direction: column; gap: 0.3rem; }
.contrat-header { display: flex; justify-content: space-between; }
.contrat-type { font-weight: 600; color: var(--text-primary); }
.contrat-dates { color: var(--text-secondary); font-size: 0.85rem; }
.contrat-details { display: flex; gap: 1rem; font-size: 0.85rem; color: var(--text-secondary); }
.bulletin-header { display: flex; justify-content: space-between; align-items: center; }
.bulletin-net { font-weight: 700; color: var(--text-primary); font-size: 1.05rem; }
.enfant-section { background: var(--success-light); border: 1px solid var(--success); border-radius: var(--radius-md); padding: 1rem; margin-bottom: 1rem; }
.enfant-field label { font-size: 0.85rem; font-weight: 600; color: var(--success); display: block; margin-bottom: 0.4rem; }
.enfant-input-group { display: flex; align-items: center; gap: 0.5rem; }
.enfant-input { width: 80px; padding: 0.4rem 0.6rem; border: 1px solid var(--success); border-radius: var(--radius-md); font-size: 0.9rem; }
.enfant-input:focus { outline: none; border-color: var(--success); }
.btn-save-enfant { padding: 0.4rem 0.8rem; background: var(--success); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.8rem; font-family: inherit; }
.btn-save-enfant:disabled { opacity: 0.6; }
.enfant-msg { font-size: 0.8rem; font-weight: 500; }
.enfant-msg.success { color: var(--success); }
.enfant-msg.error { color: var(--danger); }

/* Balance congés */
.balance-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
.balance-item { background: var(--gray-50); border: 1px solid var(--border-light); border-radius: var(--radius-md); padding: 0.85rem; text-align: center; }
.balance-label { display: block; font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.3rem; text-transform: uppercase; letter-spacing: 0.04em; }
.balance-value { font-size: 1.25rem; font-weight: 700; font-family: "Bricolage Grotesque", sans-serif; }
.balance-value.pos { color: var(--success); }
.balance-value.neg { color: var(--danger); }
.conge-row { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.conge-type { font-weight: 600; color: var(--text-primary); min-width: 80px; }
.conge-dates { color: var(--text-secondary); font-size: 0.85rem; }
.conge-duree { color: var(--text-muted); font-size: 0.82rem; font-weight: 600; margin-left: auto; }
.subsection-title { font-size: 0.95rem; font-weight: 700; color: var(--gray-800); margin: 1rem 0 0.75rem; padding-top: 1rem; border-top: 1px solid var(--border-light); }

/* Documents Tab */
.doc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 0.75rem; }
.doc-card { display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid var(--border-light); border-radius: var(--radius-md); background: var(--gray-50); transition: box-shadow 0.2s, border-color 0.2s; }
.doc-card:hover { box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10); border-color: var(--border-color); }
.doc-icon { width: 44px; height: 44px; border-radius: var(--radius-md); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.doc-default .doc-icon { background: var(--info-light); color: var(--text-primary); }
.doc-success .doc-icon { background: var(--success-light); color: var(--success); }
.doc-warning .doc-icon { background: var(--warning-light); color: var(--warning); }
.doc-info .doc-icon { background: var(--info-light); color: var(--info); }
.doc-danger .doc-icon { background: var(--danger-light); color: var(--danger); }
.doc-info { flex: 1; min-width: 0; }
.doc-info h4 { margin: 0; font-size: 0.95rem; color: var(--gray-800); }
.doc-info p { margin: 0.15rem 0 0; font-size: 0.8rem; color: var(--text-muted); }
.doc-btn { width: 36px; height: 36px; border-radius: var(--radius-md); border: 1px solid var(--border-color); background: var(--background-card); cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-secondary); transition: all 0.2s; flex-shrink: 0; }
.doc-btn:hover { background: var(--text-primary); color: white; border-color: var(--text-primary); }

/* Modal */
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 90%; max-width: 520px; max-height: 85vh; overflow-y: auto; box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; color: var(--text-primary); font-size: 1.1rem; }
.modal-close { background: none; border: none; cursor: pointer; color: var(--text-muted); padding: 4px; border-radius: var(--radius-md); }
.modal-close:hover { background: var(--gray-50); color: var(--gray-800); }
.modal-body { padding: 1.25rem 1.5rem; }
.modal-field { margin-bottom: 1rem; }
.modal-field label { display: block; font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.3rem; font-weight: 500; }
.modal-field .required { color: var(--danger); }
.modal-field input, .modal-field textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; transition: border-color 0.2s; box-sizing: border-box; font-family: inherit; }
.modal-field input:focus, .modal-field textarea:focus { outline: none; border-color: var(--text-primary); }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-light); }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; color: var(--text-secondary); }
.btn-cancel:hover { background: var(--gray-50); }
.btn-generate { padding: 0.5rem 1.25rem; background: var(--text-primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; }
.btn-generate:hover { background: var(--primary-dark); }
.btn-generate:disabled { opacity: 0.6; cursor: not-allowed; }
.plan-path { display: flex; align-items: center; gap: 0.5rem; margin-top: 0.5rem; }
.path-step { padding: 0.25rem 0.6rem; background: var(--gray-100); border-radius: var(--radius-sm); font-size: 0.82rem; font-weight: 500; color: var(--text-secondary); }
.path-step.target { background: var(--info-light); color: var(--text-primary); font-weight: 600; }
.path-arrow { color: var(--text-muted); font-size: 0.9rem; }
</style>
