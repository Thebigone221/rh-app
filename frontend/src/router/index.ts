import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/stores/toast'
import LoginView from '@/views/LoginView.vue'
import RegisterView from '@/views/RegisterView.vue'
import DashboardView from '@/views/DashboardView.vue'
import CalendarView from '@/views/CalendarView.vue'
import EmployesView from '@/views/EmployesView.vue'
import EmployeDetailView from '@/views/EmployeDetailView.vue'
import EmployeFormView from '@/views/EmployeFormView.vue'
import CongesView from '@/views/CongesView.vue'
import AttendanceView from '@/views/AttendanceView.vue'
import PerformanceView from '@/views/PerformanceView.vue'
import TalentManagementView from '@/views/TalentManagementView.vue'
import SurveysView from '@/views/SurveysView.vue'
import TasksView from '@/views/TasksView.vue'
import MeetingsView from '@/views/MeetingsView.vue'
import BulletinsView from '@/views/BulletinsView.vue'
import DocumentsView from '@/views/DocumentsView.vue'
import FormationsView from '@/views/FormationsView.vue'
import FormationFormView from '@/views/FormationFormView.vue'
import DepartementsView from '@/views/DepartementsView.vue'
import OrganigrammeView from '@/views/OrganigrammeView.vue'
import ServicesView from '@/views/ServicesView.vue'
import PositionsView from '@/views/PositionsView.vue'
import ReferenceTablesView from '@/views/ReferenceTablesView.vue'
import ContractsView from '@/views/ContractsView.vue'
import DisciplineView from '@/views/DisciplineView.vue'
import CommunicationView from '@/views/CommunicationView.vue'
import OffresView from '@/views/OffresView.vue'
import ApplicationsView from '@/views/ApplicationsView.vue'
import MyApplicationsView from '@/views/MyApplicationsView.vue'
import AnalyticsView from '@/views/AnalyticsView.vue'
import IADashboardView from '@/views/IADashboardView.vue'
import IAChatView from '@/views/IAChatView.vue'
import RecruteurIAView from '@/views/RecruteurIAView.vue'
import VoiceAssistantView from '@/views/VoiceAssistantView.vue'
import SettingsView from '@/views/SettingsView.vue'
import SecurityView from '@/views/SecurityView.vue'
import AdminUsersView from '@/views/AdminUsersView.vue'
import ProfileView from '@/views/ProfileView.vue'
import AuditLogsView from '@/views/AuditLogsView.vue'
import NotificationsView from '@/views/NotificationsView.vue'
import OnboardingTemplatesView from '@/views/OnboardingTemplatesView.vue'
import OnboardingsView from '@/views/OnboardingsView.vue'
import OffboardingsView from '@/views/OffboardingsView.vue'
import OffboardingFormView from '@/views/OffboardingFormView.vue'
import OnboardingFormView from '@/views/OnboardingFormView.vue'
import EvaluationCyclesView from '@/views/EvaluationCyclesView.vue'
import ObjectifsView from '@/views/ObjectifsView.vue'
import ObjectifFormView from '@/views/ObjectifFormView.vue'
import SignaturesView from '@/views/SignaturesView.vue'
import ReconnaissanceView from '@/views/ReconnaissanceView.vue'
import SkillsView from '@/views/SkillsView.vue'
import FeedbackView from '@/views/FeedbackView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', redirect: '/dashboard' },
    { path: '/login', name: 'login', component: LoginView },
    { path: '/register', name: 'register', component: RegisterView },

    // Dashboard
    { path: '/dashboard', name: 'dashboard', component: DashboardView, meta: { requiresAuth: true, title: 'Tableau de Bord' } },

    // Calendrier
    { path: '/calendar', name: 'calendar', component: CalendarView, meta: { requiresAuth: true, title: 'Calendrier' } },

    // Réunions
    { path: '/reunions', name: 'reunions', component: MeetingsView, meta: { requiresAuth: true, title: 'Réunions' } },

    // Employés
    { path: '/employes', name: 'employes', component: EmployesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Liste des actifs' } },
    { path: '/employes/new', name: 'employe-create', component: EmployeFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Nouvel Employé' } },
    { path: '/employes/:id', name: 'employe-detail', component: EmployeDetailView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Détail Employé' } },
    { path: '/employes/:id/edit', name: 'employe-edit', component: EmployeFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Modifier Employé' } },

    // Congés
    { path: '/conges', name: 'conges', component: CongesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager', 'Employe'], title: 'Congés' } },

    // Présences
    { path: '/attendance', name: 'attendance', component: AttendanceView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager', 'Employe'], title: 'Présences' } },

    // Performance
    { path: '/performance', name: 'performance', component: PerformanceView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager', 'Employe'], title: 'Performance' } },

    // Talents & Carrière
    { path: '/talent-management', name: 'talent-management', component: TalentManagementView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Talents & Carrière' } },

    // Enquêtes
    { path: '/surveys', name: 'surveys', component: SurveysView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager', 'Employe'], title: 'Enquêtes' } },

    // Tâches
    { path: '/tasks', name: 'tasks', component: TasksView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager', 'Employe'], title: 'Tâches' } },

    // Bulletins / Paie
    { path: '/bulletins', name: 'bulletins', component: BulletinsView, meta: { requiresAuth: true, title: 'Paie' } },

    // Documents
    { path: '/documents', name: 'documents', component: DocumentsView, meta: { requiresAuth: true, title: 'Documents' } },

    // Formations
    { path: '/formations', name: 'formations', component: FormationsView, meta: { requiresAuth: true, title: 'Formations' } },
    { path: '/formations/new', name: 'formation-create', component: FormationFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Nouvelle Formation' } },
    { path: '/formations/:id/edit', name: 'formation-edit', component: FormationFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Modifier Formation' } },

    // Organisation
    { path: '/departements', name: 'departements', component: DepartementsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Unités org.' } },
    { path: '/organigramme', name: 'organigramme', component: OrganigrammeView, meta: { requiresAuth: true, title: 'Organigramme' } },
    { path: '/services', name: 'services', component: ServicesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Services' } },
    { path: '/positions', name: 'positions', component: PositionsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Postes' } },
    { path: '/reference-tables', name: 'reference-tables', component: ReferenceTablesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Référentiels' } },
    { path: '/contracts', name: 'contracts', component: ContractsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Contrats' } },
    { path: '/discipline', name: 'discipline', component: DisciplineView, meta: { requiresAuth: true, title: 'Discipline' } },
    { path: '/communication', name: 'communication', component: CommunicationView, meta: { requiresAuth: true, title: 'Communication' } },

    // Recrutement
    { path: '/offres', name: 'offres', component: OffresView, meta: { requiresAuth: true, title: 'Offres d\'emploi' } },
    { path: '/applications', name: 'applications', component: ApplicationsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Candidatures' } },
    { path: '/my-applications', name: 'my-applications', component: MyApplicationsView, meta: { requiresAuth: true, requiresRole: ['Candidat'], title: 'Mes candidatures' } },

    // Analytics & IA
    { path: '/analytics', name: 'analytics', component: AnalyticsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Analytiques RH' } },
    { path: '/ia-dashboard', name: 'ia-dashboard', component: IADashboardView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Analyse Churn' } },
    { path: '/ia-chat', name: 'ia-chat', component: IAChatView, meta: { requiresAuth: true, title: 'Chat IA' } },
    { path: '/recruteur-ia', name: 'recruteur-ia', component: RecruteurIAView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Recruteur IA' } },
    { path: '/voice-assistant', name: 'voice-assistant', component: VoiceAssistantView, meta: { requiresAuth: true, title: 'Assistant Vocal' } },

    // Configuration
    { path: '/settings', name: 'settings', component: SettingsView, meta: { requiresAuth: true, title: 'Paramètres' } },
    { path: '/security', name: 'security', component: SecurityView, meta: { requiresAuth: true, requiresRole: ['Admin'], title: 'Sécurité' } },
    { path: '/admin/users', name: 'admin-users', component: AdminUsersView, meta: { requiresAuth: true, requiresRole: ['Admin'], title: 'Gestion utilisateurs' } },

    // Autres
    { path: '/profile', name: 'profile', component: ProfileView, meta: { requiresAuth: true, title: 'Profil' } },
    { path: '/notifications', name: 'notifications', component: NotificationsView, meta: { requiresAuth: true, title: 'Notifications' } },
    { path: '/audit-logs', name: 'audit-logs', component: AuditLogsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Journal d\'audit' } },
    { path: '/onboarding-templates', name: 'onboarding-templates', component: OnboardingTemplatesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Templates Onboarding' } },
    { path: '/onboardings', name: 'onboardings', component: OnboardingsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Onboardings' } },
    { path: '/onboardings/new', name: 'onboarding-create', component: OnboardingFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Nouvel Onboarding' } },
    { path: '/offboardings', name: 'offboardings', component: OffboardingsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Offboardings' } },
    { path: '/offboardings/new', name: 'offboarding-create', component: OffboardingFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Nouvel Offboarding' } },
    { path: '/evaluation-cycles', name: 'evaluation-cycles', component: EvaluationCyclesView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Cycles d\'évaluation' } },
    { path: '/objectifs', name: 'objectifs', component: ObjectifsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Objectifs (OKRs)' } },
    { path: '/objectifs/new', name: 'objectif-create', component: ObjectifFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Nouvel Objectif' } },
    { path: '/objectifs/:id/edit', name: 'objectif-edit', component: ObjectifFormView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH', 'Manager'], title: 'Modifier Objectif' } },
    { path: '/signatures', name: 'signatures', component: SignaturesView, meta: { requiresAuth: true, title: 'Signatures' } },
    { path: '/reconnaissance', name: 'reconnaissance', component: ReconnaissanceView, meta: { requiresAuth: true, title: 'Reconnaissances' } },
    { path: '/skills', name: 'skills', component: SkillsView, meta: { requiresAuth: true, requiresRole: ['Admin', 'RH'], title: 'Compétences & Skills' } },
    { path: '/feedback', name: 'feedback', component: FeedbackView, meta: { requiresAuth: true, title: 'Feedback continu' } },
  ],
})

router.beforeEach(async (to, _from) => {
  const auth = useAuthStore()
  if (!auth.initialized) {
    try { await auth.fetchUser() } catch { useToast().error('Session expirée, veuillez vous reconnecter') }
    auth.initialized = true
  }
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return '/login'
  }
  const roles = to.meta.requiresRole as string[] | undefined
  if (roles && !auth.hasAnyRole(roles)) {
    return '/dashboard'
  }
})

export default router
