<script setup lang="ts">
import { ref, onMounted, computed, type Component } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import { getIcon } from '@/utils/icons'
import {
  UserPlus, CalendarPlus, Briefcase, Bot,
  Users, Calendar, FileText, TrendingUp,
  ArrowRight, Star, Sparkles, Search, RefreshCw,
} from '@lucide/vue'

const auth = useAuthStore()
const router = useRouter()

interface CongeSummary {
  id: number
  type: string
  duree: number
  statut: string
  employe?: { full_name?: string } | null
}

interface EvaluationSummary {
  id: number
  score?: number
  date?: string
  created_at: string
  employe?: { full_name?: string } | null
}

interface PredictionSummary {
  id: number
  type_prediction: string
  valeur: number
  employe?: { full_name?: string } | null
}

interface ManagedEmployee {
  id: number
  full_name?: string
  poste?: string
  statut?: string
}

interface EmployeProfile {
  full_name?: string
  avatar_url?: string
  poste?: string
  departement?: { nom?: string }
}

interface BulletinBrief {
  id: number
  mois: number
  annee: number
  net_a_payer: number
  statut: string
}

interface CongeBrief {
  id: number
  type: string
  duree: number
  statut: string
}

interface EvaluationBrief {
  id: number
  score?: number
  created_at: string
}

interface AdminDashboard {
  role: 'admin'
  total_employes: number
  employes_actifs: number
  employes_conge: number
  employes_suspendus: number
  employes_termines: number
  conges_en_attente: number
  bulletins_mois: number
  evaluations_mois: number
  engagements_mois: number
  repartition_departements: { nom: string; total: number }[]
  derniers_conges: CongeSummary[]
  dernieres_evaluations: EvaluationSummary[]
  total_predictions: number
  predictions_recentes: PredictionSummary[]
}

interface ManagerDashboard {
  role: 'manager'
  total_equipe: number
  equipe_actifs: number
  conges_attente: number
  bulletins_mois: number
  equipe: ManagedEmployee[]
  derniers_conges: CongeSummary[]
}

interface EmployeDashboard {
  role: 'employe'
  employe: EmployeProfile
  bulletins_count: number
  conges_attente: number
  bulletins: BulletinBrief[]
  conges: CongeBrief[]
  evaluations: EvaluationBrief[]
}

type DashboardData = AdminDashboard | ManagerDashboard | EmployeDashboard

interface QuickAction {
  title: string
  path: string
  icon: Component
  desc: string
  roles?: string[]
}

const data = ref<DashboardData | null>(null)
const loading = ref(true)
const refreshing = ref(false)

const refresh = async () => {
  if (refreshing.value) return
  refreshing.value = true
  await loadDashboard()
  refreshing.value = false
}

const searchQuery = ref('')

const greeting = new Date().getHours() < 12 ? 'Bonjour' : new Date().getHours() < 18 ? 'Bon après-midi' : 'Bonsoir'

onMounted(async () => {
  await loadDashboard()
})

const loadDashboard = async () => {
  loading.value = true
  try {
    const res = await api.get('/ia/dashboard')
    data.value = res.data
  } catch {
    data.value = {
      role: 'admin',
      total_employes: 0,
      employes_actifs: 0,
      employes_conge: 0,
      employes_suspendus: 0,
      employes_termines: 0,
      conges_en_attente: 0,
      bulletins_mois: 0,
      evaluations_mois: 0,
      engagements_mois: 0,
      repartition_departements: [],
      derniers_conges: [],
      dernieres_evaluations: [],
      total_predictions: 0,
      predictions_recentes: [],
    } as AdminDashboard
  } finally {
    loading.value = false
  }
}

const allQuickActions: QuickAction[] = [
  { title: 'Nouvel employé', path: '/employes/new', icon: UserPlus, desc: 'Ajouter un collaborateur', roles: ['Admin', 'RH', 'Manager'] },
  { title: 'Demande de congé', path: '/conges', icon: CalendarPlus, desc: 'Soumettre une absence' },
  { title: 'Nouveau bulletin', path: '/bulletins', icon: FileText, desc: 'Créer un bulletin de paie', roles: ['Admin', 'RH'] },
  { title: 'Recrutement', path: '/offres', icon: Briefcase, desc: 'Gérer les offres', roles: ['Admin', 'RH'] },
  { title: 'Analyses IA', path: '/ia-dashboard', icon: Bot, desc: 'Prédictions et rapports', roles: ['Admin', 'RH'] },
]

const quickActions = computed(() =>
  allQuickActions.filter(a => !a.roles || auth.hasAnyRole(a.roles))
)

const statutCongeColors: Record<string, 'default' | 'success' | 'warning' | 'danger'> = {
  en_attente: 'warning',
  approuve: 'success',
  refuse: 'danger',
}

const isAdmin = computed(() => data.value?.role === 'admin')
const isEmploye = computed(() => data.value?.role === 'employe')
const isManager = computed(() => data.value?.role === 'manager')

const d = computed(() => data.value as AdminDashboard | null)

const activityStatCards = computed(() => {
  const a = d.value
  return [
    { title: 'Congés en attente', value: a?.conges_en_attente || 0, icon: 'clock', variant: 'warning' as const },
    { title: 'Bulletins ce mois', value: a?.bulletins_mois || 0, icon: 'file-text', variant: 'info' as const },
    { title: 'Évaluations ce mois', value: a?.evaluations_mois || 0, icon: 'star', variant: 'info' as const },
    { title: 'Nouveaux ce mois', value: a?.engagements_mois || 0, icon: 'user-plus', variant: 'success' as const },
  ]
})

const maxDepCount = computed(() => {
  const deps = d.value?.repartition_departements
  if (!deps?.length) return 1
  return Math.max(...deps.map(d => d.total))
})

const totalDepEmployees = computed(() => {
  const deps = d.value?.repartition_departements
  if (!deps?.length) return 0
  return deps.reduce((s, d) => s + d.total, 0)
})

function formatDate(d: string) {
  const parts = d.slice(0, 10).split('-')
  return `${parts[2]}/${parts[1]}/${parts[0]}`
}

function formatCongeStatut(s: string) {
  const map: Record<string, string> = { en_attente: 'En attente', approuve: 'Approuvé', refuse: 'Refusé' }
  return map[s] || s
}

function riskColor(value: number): string {
  if (value < 0.4) return 'var(--success)'
  if (value < 0.6) return 'var(--warning)'
  return 'var(--danger)'
}
</script>

<template>
  <div class="dashboard">
    <!-- Barre de recherche -->
    <div class="search-section" v-if="!loading">
      <div class="search-wrapper">
        <Search class="search-icon" :size="18" />
        <input
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="Rechercher un employé, un congé, un document..."
        />
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Préparation de votre tableau de bord...</span>
    </div>

    <!-- ADMIN / RH Dashboard -->
    <template v-else-if="isAdmin">
      <section class="registre-total">
        <div class="registre-cell">
          <span class="total-libelle">Actifs</span>
          <span class="total-valeur">{{ d?.employes_actifs || 0 }}</span>
          <span class="total-detail">en poste</span>
        </div>
        <div class="registre-cell">
          <span class="total-libelle">En congé</span>
          <span class="total-valeur mono">{{ d?.employes_conge || 0 }}</span>
          <span class="total-detail">aujourd'hui</span>
        </div>
        <div class="registre-cell">
          <span class="total-libelle">Suspendus</span>
          <span class="total-valeur mono">{{ d?.employes_suspendus || 0 }}</span>
          <span class="total-detail">hors poste</span>
        </div>
        <div class="registre-cell">
          <span class="total-libelle">Terminés</span>
          <span class="total-valeur mono">{{ d?.employes_termines || 0 }}</span>
          <span class="total-detail">départs</span>
        </div>
        <div class="registre-totalcell">
          <span class="total-libelle">Effectif total</span>
          <span class="total-valeur mono total-souligne">{{ d?.total_employes || 0 }}</span>
          <span class="total-detail">tous statuts</span>
        </div>
      </section>

      <section class="registre-stats">
        <div v-for="card in activityStatCards" :key="card.title" class="registre-stat" :class="card.variant">
          <span class="registre-stat-icone"><component :is="getIcon(card.icon)" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">{{ card.title }}</span>
            <span class="registre-stat-valeur mono">{{ card.value }}</span>
          </div>
        </div>
      </section>

      <section class="middle-section">
        <div class="repartition-card">
          <h3 class="section-title">
            <Users :size="18" />
            Répartition par département
          </h3>
          <BaseCard class="repartition-base">
            <div v-if="!(data as AdminDashboard)?.repartition_departements?.length" class="empty-state-sm">
              <Users :size="28" class="empty-icon" />
              <span>Aucun département configuré</span>
            </div>
            <div v-else class="repartition-list">
              <div v-for="dep in (data as AdminDashboard)?.repartition_departements" :key="dep.nom" class="repartition-row">
                <span class="dep-label">{{ dep.nom }}</span>
                <span class="dep-pct mono">{{ totalDepEmployees > 0 ? (dep.total / totalDepEmployees * 100).toFixed(0) : 0 }}%</span>
                <div class="dep-bar-bg">
                  <div
                    class="dep-bar-fill"
                    :style="{ width: (dep.total / maxDepCount * 100) + '%' }"
                  ></div>
                </div>
                <span class="dep-count">{{ dep.total }}</span>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="actions-card">
          <h3 class="section-title">
            <Sparkles :size="18" />
            Actions rapides
          </h3>
          <div class="actions-grid-vertical">
            <div
              v-for="action in quickActions"
              :key="action.path"
              class="action-card"
              @click="router.push(action.path)"
            >
              <span class="action-icon"><component :is="action.icon" :size="20" /></span>
              <div class="action-info">
                <span class="action-title">{{ action.title }}</span>
                <span class="action-desc">{{ action.desc }}</span>
              </div>
              <ArrowRight class="action-arrow" :size="16" />
            </div>
          </div>
        </div>
      </section>

      <section class="bottom-section">
        <div class="recent-card">
          <h3 class="section-title">
            <Calendar :size="18" />
            Derniers congés
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as AdminDashboard)?.derniers_conges?.length" class="empty-state-sm">
              <Calendar :size="28" class="empty-icon" />
              <span>Aucune demande de congé récente</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="c in (data as AdminDashboard)?.derniers_conges" :key="c.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ c.employe?.full_name || 'N/A' }}</span>
                  <span class="compact-detail">{{ c.type }} · {{ c.duree }} jour{{ c.duree > 1 ? 's' : '' }}</span>
                </div>
                <BaseBadge :variant="statutCongeColors[c.statut] || 'default'">{{ formatCongeStatut(c.statut) }}</BaseBadge>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="recent-card">
          <h3 class="section-title">
            <Star :size="18" />
            Dernières évaluations
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as AdminDashboard)?.dernieres_evaluations?.length" class="empty-state-sm">
              <Star :size="28" class="empty-icon" />
              <span>Aucune évaluation récente</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="e in (data as AdminDashboard)?.dernieres_evaluations" :key="e.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ e.employe?.full_name || 'N/A' }}</span>
                  <span class="compact-detail">Score: {{ e.score ?? '-' }}/100</span>
                </div>
                <span class="compact-date">{{ formatDate(e.date || e.created_at) }}</span>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="recent-card">
          <h3 class="section-title">
            <TrendingUp :size="18" />
            Prédictions IA
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as AdminDashboard)?.predictions_recentes?.length" class="empty-state-sm">
              <Bot :size="28" class="empty-icon" />
              <span>Aucune prédiction pour le moment</span>
              <BaseButton
                v-if="auth.hasAnyRole(['Admin', 'RH'])"
                variant="secondary"
                size="sm"
                @click="router.push('/ia-dashboard')"
              >
                Lancer une analyse
              </BaseButton>
            </div>
            <div v-else class="compact-list">
              <div v-for="p in (data as AdminDashboard)?.predictions_recentes" :key="p.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ p.employe?.full_name || 'N/A' }}</span>
                  <span class="compact-detail">{{ p.type_prediction }}</span>
                </div>
                <span class="compact-value" :style="{ color: riskColor(p.valeur) }">{{ (p.valeur * 100).toFixed(0) }}%</span>
              </div>
            </div>
          </BaseCard>
        </div>
      </section>
    </template>

    <!-- MANAGER Dashboard -->
    <template v-else-if="isManager">
      <section class="registre-stats">
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('users')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Mon équipe</span>
            <span class="registre-stat-valeur mono">{{ (data as ManagerDashboard)?.total_equipe || 0 }}</span>
          </div>
        </div>
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('check-circle')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Actifs</span>
            <span class="registre-stat-valeur mono">{{ (data as ManagerDashboard)?.equipe_actifs || 0 }}</span>
          </div>
        </div>
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('clock')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Congés en attente</span>
            <span class="registre-stat-valeur mono">{{ (data as ManagerDashboard)?.conges_attente || 0 }}</span>
          </div>
        </div>
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('file-text')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Bulletins ce mois</span>
            <span class="registre-stat-valeur mono">{{ (data as ManagerDashboard)?.bulletins_mois || 0 }}</span>
          </div>
        </div>
      </section>

      <section class="bottom-section">
        <div class="recent-card">
          <h3 class="section-title">
            <Users :size="18" />
            Membres de l'équipe
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as ManagerDashboard)?.equipe?.length" class="empty-state-sm">
              <Users :size="28" class="empty-icon" />
              <span>Votre équipe est encore vide</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="e in (data as ManagerDashboard)?.equipe" :key="e.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ e.full_name }}</span>
                  <span class="compact-detail">{{ e.poste || '-' }}</span>
                </div>
                <span class="status-dot" :class="e.statut === 'actif' ? 'active' : 'inactive'" :title="e.statut"></span>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="recent-card">
          <h3 class="section-title">
            <Calendar :size="18" />
            Congés récents
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as ManagerDashboard)?.derniers_conges?.length" class="empty-state-sm">
              <Calendar :size="28" class="empty-icon" />
              <span>Aucun congé récent dans l'équipe</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="c in (data as ManagerDashboard)?.derniers_conges" :key="c.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ c.employe?.full_name || 'N/A' }}</span>
                  <span class="compact-detail">{{ c.type }} · {{ c.duree }}j</span>
                </div>
                <BaseBadge :variant="statutCongeColors[c.statut] || 'default'">{{ formatCongeStatut(c.statut) }}</BaseBadge>
              </div>
            </div>
          </BaseCard>
        </div>
      </section>
    </template>

    <!-- EMPLOYÉ Dashboard -->
    <template v-else-if="isEmploye">
      <div class="employe-welcome">
        <div class="employe-avatar">
          <img v-if="(data as EmployeDashboard)?.employe?.avatar_url" :src="(data as EmployeDashboard)?.employe?.avatar_url" :alt="(data as EmployeDashboard)?.employe?.full_name" class="employe-avatar-img" />
          <span v-else class="avatar-letter">{{ (data as EmployeDashboard)?.employe?.full_name?.[0] || 'E' }}</span>
        </div>
        <div class="employe-info">
          <p class="employe-greeting">{{ greeting }}, {{ (data as EmployeDashboard)?.employe?.full_name?.split(' ')[0] || 'Employé' }}</p>
          <h3>{{ (data as EmployeDashboard)?.employe?.poste || 'Collaborateur' }}</h3>
          <p class="employe-meta">
            {{ (data as EmployeDashboard)?.employe?.departement?.nom || '-' }}
            <span class="meta-sep">·</span>
            {{ (data as EmployeDashboard)?.employe?.full_name || '' }}
          </p>
        </div>
      </div>

      <section class="registre-stats">
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('file-text')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Mes bulletins</span>
            <span class="registre-stat-valeur mono">{{ (data as EmployeDashboard)?.bulletins_count || 0 }}</span>
          </div>
        </div>
        <div class="registre-stat">
          <span class="registre-stat-icone"><component :is="getIcon('clock')" :size="16" /></span>
          <div class="registre-stat-texte">
            <span class="registre-stat-titre">Congés en attente</span>
            <span class="registre-stat-valeur mono">{{ (data as EmployeDashboard)?.conges_attente || 0 }}</span>
          </div>
        </div>
      </section>

      <section class="bottom-section">
        <div class="recent-card">
          <h3 class="section-title">
            <FileText :size="18" />
            Mes bulletins
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as EmployeDashboard)?.bulletins?.length" class="empty-state-sm">
              <FileText :size="28" class="empty-icon" />
              <span>Vous n'avez pas encore de bulletin</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="b in (data as EmployeDashboard)?.bulletins" :key="b.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">Bulletin {{ b.mois }}/{{ b.annee }}</span>
                  <span class="compact-detail">{{ Number(b.net_a_payer).toLocaleString('fr-FR') }} FCFA</span>
                </div>
                <BaseBadge>{{ b.statut }}</BaseBadge>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="recent-card">
          <h3 class="section-title">
            <Calendar :size="18" />
            Mes congés
            <button class="refresh-btn" :class="{ spinning: refreshing }" @click="refresh" title="Actualiser" :aria-label="'Actualiser'">
              <RefreshCw :size="15" />
            </button>
          </h3>
          <BaseCard>
            <div v-if="!(data as EmployeDashboard)?.conges?.length" class="empty-state-sm">
              <Calendar :size="28" class="empty-icon" />
              <span>Vous n'avez pas de congé enregistré</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="c in (data as EmployeDashboard)?.conges" :key="c.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">{{ c.type }}</span>
                  <span class="compact-detail">{{ c.duree }} jour{{ c.duree > 1 ? 's' : '' }}</span>
                </div>
                <BaseBadge :variant="statutCongeColors[c.statut] || 'default'">{{ formatCongeStatut(c.statut) }}</BaseBadge>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="recent-card">
          <h3 class="section-title">
            <Star :size="18" />
            Mes évaluations
          </h3>
          <BaseCard>
            <div v-if="!(data as EmployeDashboard)?.evaluations?.length" class="empty-state-sm">
              <Star :size="28" class="empty-icon" />
              <span>Aucune évaluation pour le moment</span>
            </div>
            <div v-else class="compact-list">
              <div v-for="e in (data as EmployeDashboard)?.evaluations" :key="e.id" class="compact-row">
                <div class="compact-left">
                  <span class="compact-name">Évaluation</span>
                  <span class="compact-detail">Score: {{ e.score ?? '-' }}/100</span>
                </div>
                <span class="compact-date">{{ formatDate(e.created_at) }}</span>
              </div>
            </div>
          </BaseCard>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
.dashboard {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

/* Search bar */
.search-section {
  margin-bottom: 0.25rem;
}
.search-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}
.search-icon {
  position: absolute;
  left: 14px;
  color: var(--gray-400);
  pointer-events: none;
}
.search-input {
  width: 100%;
  padding: 0.7rem 1rem 0.7rem 2.75rem;
  border: 1px solid var(--gray-200);
  border-radius: 2px;
  background: var(--background-card);
  font-size: 0.9rem;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-800);
  outline: none;
  transition: all var(--transition);
  box-shadow: var(--shadow-sm);
}
.search-input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.15), var(--shadow-sm);
}
.search-input::placeholder {
  color: var(--gray-400);
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  padding: 4rem 2rem;
  color: var(--gray-500);
}
.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.registre-total {
  border: 1px solid var(--gray-900);
  border-radius: 2px;
  background: var(--background-card);
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  margin-bottom: 0.25rem;
}
.registre-total > div {
  padding: 1rem 1.25rem;
  border-left: 1px solid var(--gray-200);
}
.registre-total > div:first-child { border-left: none; }
.registre-totalcell {
  background: var(--primary-surface);
  border-left-color: var(--primary) !important;
  position: relative;
}
.registre-totalcell .total-valeur {
  color: var(--primary);
  border-bottom: 2px solid var(--primary);
  padding-bottom: 0.15rem;
  display: inline-block;
}
.total-libelle {
  display: block;
  font-size: 0.66rem;
  text-transform: uppercase;
  letter-spacing: 0.13em;
  color: var(--gray-500);
  font-weight: 700;
  margin-bottom: 0.15rem;
}
.total-valeur {
  display: block;
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-variant-numeric: tabular-nums;
  font-size: 1.7rem;
  font-weight: 600;
  line-height: 1.15;
  color: var(--gray-900);
}
.total-valeur + .total-detail { margin-top: 0.1rem; }
.total-detail {
  display: block;
  font-size: 0.72rem;
  color: var(--gray-500);
}

.registre-stats {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.9rem;
  margin-bottom: 1.5rem;
}
.registre-stats > .registre-stat {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: var(--background-card);
  border: 1px solid var(--gray-200);
  border-top: 3px solid var(--primary);
  border-radius: 2px;
  padding: 0.9rem 1rem;
}
.registre-stat-icone {
  width: 34px;
  height: 34px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-surface);
  color: var(--primary);
  border-radius: 2px;
}
.registre-stat.warning { border-top-color: var(--warning); }
.registre-stat.warning .registre-stat-icone { background: var(--warning-light); color: var(--warning); }
.registre-stat.success { border-top-color: var(--success); }
.registre-stat.success .registre-stat-icone { background: var(--success-light); color: var(--success); }
.registre-stat.info { border-top-color: var(--info); }
.registre-stat.info .registre-stat-icone { background: var(--info-light); color: var(--info); }
.registre-stat.primary { border-top-color: var(--primary); }
.registre-stat.primary .registre-stat-icone { background: var(--primary-surface); color: var(--primary); }
.registre-stat.danger { border-top-color: var(--danger); }
.registre-stat.danger .registre-stat-icone { background: var(--danger-light); color: var(--danger); }
.registre-stat-texte {
  display: flex;
  flex-direction: column;
}
.registre-stat-titre {
  font-size: 0.66rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.13em;
  color: var(--gray-500);
}
.registre-stat-valeur {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-variant-numeric: tabular-nums;
  font-size: 1.35rem;
  font-weight: 600;
  line-height: 1.15;
  color: var(--gray-900);
}
@media (max-width: 900px) {
  .registre-stats { grid-template-columns: repeat(2, 1fr); }
}

.section-title {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--gray-900);
  margin-bottom: 0.85rem;
  display: flex;
  align-items: center;
  gap: 0.45rem;
}
.section-title svg {
  color: var(--gray-400);
}
.refresh-btn {
  margin-left: auto;
  width: 26px;
  height: 26px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  color: var(--gray-500);
  cursor: pointer;
  transition: all var(--transition);
}
.refresh-btn svg {
  color: inherit;
}
.refresh-btn:hover {
  background: var(--primary-surface);
  border-color: var(--primary);
  color: var(--primary);
}
.refresh-btn.spinning svg {
  animation: refresh-spin 0.7s linear infinite;
}
@keyframes refresh-spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.middle-section {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.25rem;
}
@media (max-width: 900px) {
  .middle-section { grid-template-columns: 1fr; }
}

.repartition-list {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
}
.repartition-row {
  display: flex;
  align-items: center;
  gap: 0.7rem;
}
.dep-label {
  width: 120px;
  font-size: 0.82rem;
  color: var(--gray-700);
  flex-shrink: 0;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.dep-pct {
  width: 36px;
  text-align: right;
  font-size: 0.78rem;
  color: var(--gray-500);
  font-weight: 600;
  flex-shrink: 0;
}
.dep-bar-bg {
  flex: 1;
  height: 6px;
  background: var(--gray-100);
  border-radius: 0;
  overflow: hidden;
}
.dep-bar-fill {
  height: 100%;
  background: var(--primary);
  border-radius: 0;
  transition: width 0.6s ease;
}
.dep-count {
  width: 24px;
  text-align: right;
  font-weight: 700;
  font-size: 0.85rem;
  color: var(--gray-800);
  font-variant-numeric: tabular-nums;
}

.actions-grid-vertical {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.action-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  background: var(--background-card);
  border-radius: var(--radius-sm);
  border: 1px solid var(--gray-200);
  cursor: pointer;
  transition: all var(--transition);
}
.action-card:hover {
  border-color: var(--primary);
  box-shadow: 0 0 0 2px rgba(var(--primary-r), 0.1), var(--shadow-sm);
  transform: translateX(3px);
}
.action-icon {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-surface);
  border-radius: var(--radius-sm);
  flex-shrink: 0;
  color: var(--primary);
}
.action-info { flex: 1; }
.action-title { display: block; font-weight: 600; font-size: 0.85rem; color: var(--gray-900); }
.action-desc { display: block; font-size: 0.75rem; color: var(--gray-500); }
.action-arrow { color: var(--gray-300); flex-shrink: 0; transition: transform var(--transition); }
.action-card:hover .action-arrow { color: var(--primary); transform: translateX(2px); }

.bottom-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 1.25rem;
}
.bottom-section :deep(.base-card) {
  border-color: var(--gray-200);
}
.compact-list {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}
.compact-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.6rem 0;
  border-bottom: 1px dashed var(--gray-200);
  font-size: 0.82rem;
}
.compact-row:last-child { border-bottom: none; }
.compact-left { flex: 1; min-width: 0; }
.compact-name { display: block; font-weight: 500; color: var(--gray-800); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.compact-detail { display: block; color: var(--gray-500); font-size: 0.78rem; margin-top: 0.1rem; }
.compact-date { color: var(--gray-400); font-size: 0.75rem; white-space: nowrap; flex-shrink: 0; }
.compact-value { font-weight: 700; font-size: 0.85rem; color: var(--gray-700); flex-shrink: 0; }

.empty-state-sm {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--gray-400);
  font-size: 0.85rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
}
.empty-icon {
  opacity: 0.4;
}

/* Welcome employé */
.employe-welcome {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  padding: 1.75rem 2rem;
  background: var(--gradient-primary);
  border-radius: 3px;
  border: 1px solid var(--gray-900);
  color: white;
  position: relative;
  overflow: hidden;
}
.employe-welcome::before {
  content: '';
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at 0% 100%, rgba(255,255,255,0.12) 0%, transparent 60%);
  pointer-events: none;
}
.employe-avatar {
  flex-shrink: 0;
  position: relative;
}
.employe-avatar-img {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid rgba(255,255,255,0.3);
}
.avatar-letter {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: rgba(255,255,255,0.2);
  border: 2px solid rgba(255,255,255,0.3);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.6rem;
  font-weight: 700;
  backdrop-filter: blur(4px);
}
.employe-info {
  position: relative;
}
.employe-greeting {
  font-size: 1.1rem;
  font-weight: 600;
  margin: 0 0 0.1rem;
  opacity: 0.9;
}
.employe-info h3 {
  font-size: 1.4rem;
  font-weight: 700;
  margin: 0;
  font-family: "Bricolage Grotesque", sans-serif;
  letter-spacing: 0.005em;
}
.employe-meta {
  font-size: 0.85rem;
  opacity: 0.75;
  margin: 0.2rem 0 0;
}
.meta-sep {
  margin: 0 0.4rem;
  opacity: 0.4;
}

/* Status dot */
.status-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.status-dot.active {
  background: var(--success);
  box-shadow: 0 0 0 3px var(--success-light);
}
.status-dot.inactive {
  background: var(--gray-300);
}
</style>
