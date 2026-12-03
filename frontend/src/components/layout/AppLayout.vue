<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, type Component } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useTheme } from '@/stores/theme'
import { useRouter, useRoute } from 'vue-router'
import NotificationBell from '@/components/notifications/NotificationBell.vue'
import ToastContainer from '@/components/ui/ToastContainer.vue'
import {
  LayoutDashboard, Users, UserX, User, Settings, Shield,
  Calendar, FileText, Briefcase, Bot, Zap, ChevronLeft, ChevronRight, LogOut,
  Building2, BookOpen, Target, GitBranch, TrendingUp,
  Scale, Clock, Star, Route, CheckSquare, DollarSign, FolderOpen,
  PieChart, MessageSquare, Volume2, Search, Activity, Video, Sun, Moon,
} from '@lucide/vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
const sidebarCollapsed = ref(false)
const { isDark: darkMode, toggle: toggleTheme } = useTheme()
const showProfileMenu = ref(false)

function onClickAway(e: MouseEvent) {
  const target = e.target as HTMLElement
  if (!target.closest('.profile-trigger')) {
    showProfileMenu.value = false
  }
}

onMounted(() => document.addEventListener('click', onClickAway))
onUnmounted(() => document.removeEventListener('click', onClickAway))
const expandedGroups = ref<Record<string, boolean>>({
  personnel: true,
  carrieres: true,
  financiere: true,
  documents: true,
  organisation: true,
})

interface NavItem {
  path: string
  label: string
  icon: Component
  roles?: string[]
}

interface NavGroup {
  label: string
  key: string
  icon: Component
  items: NavItem[]
  roles?: string[]
}

interface NavSection {
  label: string
  items: (NavItem | NavGroup)[]
}

function toggleGroup(key: string) {
  expandedGroups.value[key] = !expandedGroups.value[key]
}

const userRoles = computed(() => auth.userRoles || [])

function hasAnyRole(roles?: string[]): boolean {
  if (!roles || roles.length === 0) return true
  return roles.some(r => userRoles.value.includes(r))
}

const navSections: NavSection[] = [
  {
    label: 'Principal',
    items: [
      { path: '/dashboard', label: 'Tableau de bord', icon: LayoutDashboard },
      { path: '/calendar', label: 'Calendrier', icon: Calendar, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
      { path: '/reunions', label: 'Réunions', icon: Video, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
    ],
  },
  {
    label: 'Gestion RH',
    items: [
      {
        label: 'Personnel', key: 'personnel', icon: Users,
        roles: ['Admin', 'RH', 'Manager'],
        items: [
          { path: '/employes', label: 'Liste des actifs', icon: Users, roles: ['Admin', 'RH', 'Manager'] },
          { path: '/employes?archived=true', label: 'Ex-fonctionnaires', icon: UserX, roles: ['Admin', 'RH'] },
        ],
      },
      {
        label: 'Carrières & Absences', key: 'carrieres', icon: TrendingUp,
        roles: ['Admin', 'RH', 'Manager', 'Employe'],
        items: [
          { path: '/conges', label: 'Congés', icon: Calendar, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/attendance', label: 'Présences', icon: Clock, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/performance', label: 'Performance', icon: TrendingUp, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/talent-management', label: 'Talents & Carrière', icon: Route, roles: ['Admin', 'RH'] },
          { path: '/reconnaissance', label: 'Reconnaissances', icon: Star, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/feedback', label: 'Feedback continu', icon: MessageSquare, roles: ['Admin', 'RH', 'Manager'] },
          { path: '/surveys', label: 'Enquêtes', icon: CheckSquare, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/tasks', label: 'Tâches', icon: Star, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
        ],
      },
      {
        label: 'Gestion Financière', key: 'financiere', icon: DollarSign,
        roles: ['Admin', 'RH', 'Manager', 'Employe'],
        items: [
          { path: '/bulletins', label: 'Paie', icon: DollarSign, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
        ],
      },
      {
        label: 'Documents Admin', key: 'documents', icon: FolderOpen,
        roles: ['Admin', 'RH', 'Manager', 'Employe'],
        items: [
          { path: '/documents', label: 'Documents', icon: FolderOpen, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
          { path: '/formations', label: 'Formations', icon: BookOpen, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
        ],
      },
      {
        label: 'Organisation', key: 'organisation', icon: Building2,
        roles: ['Admin', 'RH'],
        items: [
          { path: '/departements', label: 'Unités org.', icon: Building2, roles: ['Admin', 'RH'] },
          { path: '/organigramme', label: 'Organigramme', icon: GitBranch, roles: ['Admin', 'RH'] },
          { path: '/services', label: 'Services', icon: Briefcase, roles: ['Admin', 'RH'] },
          { path: '/positions', label: 'Postes', icon: Briefcase, roles: ['Admin', 'RH'] },
          { path: '/reference-tables', label: 'Référentiels', icon: Search, roles: ['Admin', 'RH'] },
          { path: '/contracts', label: 'Contrats', icon: FileText, roles: ['Admin', 'RH'] },
          { path: '/skills', label: 'Compétences', icon: Target, roles: ['Admin', 'RH'] },
        ],
      },
      { path: '/discipline', label: 'Discipline', icon: Scale, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
      { path: '/communication', label: 'Communication', icon: MessageSquare, roles: ['Admin', 'RH', 'Manager', 'Employe'] },
    ],
  },
  {
    label: 'Recrutement',
    items: [
      { path: '/offres', label: 'Offres d\'emploi', icon: Briefcase, roles: ['Admin', 'RH'] },
      { path: '/applications', label: 'Candidatures', icon: Users, roles: ['Admin', 'RH'] },
      { path: '/my-applications', label: 'Mes candidatures', icon: FileText, roles: ['Candidat'] },
    ],
  },
  {
    label: 'Analytics & IA',
    items: [
      { path: '/analytics', label: 'Analytiques RH', icon: PieChart, roles: ['Admin', 'RH'] },
      { path: '/ia-dashboard', label: 'Analyse Churn', icon: Activity, roles: ['Admin', 'RH'] },
      { path: '/ia-chat', label: 'Chat IA', icon: Bot, roles: ['Admin', 'RH'] },
      { path: '/recruteur-ia', label: 'Recruteur IA', icon: Bot, roles: ['Admin', 'RH'] },
      { path: '/voice-assistant', label: 'Assistant Vocal', icon: Volume2, roles: ['Admin', 'RH'] },
    ],
  },
  {
    label: 'Configuration',
    items: [
      { path: '/settings', label: 'Paramètres', icon: Settings },
      { path: '/security', label: 'Sécurité', icon: Shield, roles: ['Admin'] },
      { path: '/admin/users', label: 'Gestion utilisateurs', icon: Users, roles: ['Admin'] },
    ],
  },
]

const visibleSections = computed(() => {
  return navSections.map(section => ({
    ...section,
    items: section.items.filter(item => {
      if ('path' in item) return hasAnyRole(item.roles)
      if ('items' in item) {
        const group = item as NavGroup
        const visibleItems = group.items.filter(i => hasAnyRole(i.roles))
        return visibleItems.length > 0 && hasAnyRole(group.roles)
      }
      return true
    }),
  })).filter(s => s.items.length > 0)
})

function isActive(path: string) {
  if (path === '/dashboard') return route.path === '/dashboard'
  return route.path.startsWith(path.split('?')[0] || '')
}

function groupHasActive(group: NavGroup): boolean {
  return group.items.some(item => isActive(item.path))
}

function handleLogout() {
  auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="layout" :class="{ 'sidebar-collapsed': sidebarCollapsed, 'dark': darkMode }">
    <aside v-show="auth.isAuthenticated" class="sidebar">
      <div class="sidebar-header">
        <div class="brand">
          <Zap class="brand-icon" :size="22" />
          <span class="brand-text" v-show="!sidebarCollapsed">Smart-HR</span>
        </div>
        <button class="collapse-btn" @click="sidebarCollapsed = !sidebarCollapsed">
          <ChevronLeft v-show="!sidebarCollapsed" :size="14" />
          <ChevronRight v-show="sidebarCollapsed" :size="14" />
        </button>
      </div>

      <nav class="sidebar-nav">
        <template v-for="section in visibleSections" :key="section.label">
          <div class="section-label" v-show="!sidebarCollapsed">{{ section.label }}</div>
          <template v-for="item in section.items" :key="'path' in item ? item.path : item.label">
            <router-link
              v-if="'path' in item"
              :to="item.path"
              class="nav-item"
              :class="{ active: isActive(item.path) }"
              :title="sidebarCollapsed ? item.label : ''"
            >
              <component :is="item.icon" class="nav-icon" :size="sidebarCollapsed ? 20 : 18" />
              <span class="nav-label" v-show="!sidebarCollapsed">{{ item.label }}</span>
            </router-link>

            <div v-else class="nav-group">
              <button
                class="nav-group-trigger"
                :class="{ active: groupHasActive(item) }"
                @click="toggleGroup(item.key)"
                :title="sidebarCollapsed ? item.label : ''"
              >
                <component :is="item.icon" class="nav-icon" :size="sidebarCollapsed ? 20 : 18" />
                <span class="nav-label" v-show="!sidebarCollapsed">{{ item.label }}</span>
                <ChevronRight
                  v-show="!sidebarCollapsed"
                  :size="14"
                  class="group-arrow"
                  :class="{ rotated: expandedGroups[item.key] }"
                />
              </button>
              <div
                v-show="!sidebarCollapsed && expandedGroups[item.key]"
                class="nav-submenu"
              >
                <router-link
                  v-for="sub in item.items"
                  :key="sub.path"
                  :to="sub.path"
                  class="nav-sub-item"
                  :class="{ active: isActive(sub.path) }"
                >
                  <component :is="sub.icon" class="sub-icon" :size="14" />
                  <span class="sub-label">{{ sub.label }}</span>
                </router-link>
              </div>
            </div>
          </template>
        </template>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info" v-show="!sidebarCollapsed">
          <div class="user-avatar">
            <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user?.name" class="sidebar-avatar-img" />
            <span v-else>{{ auth.user?.name?.[0]?.toUpperCase() || 'U' }}</span>
          </div>
          <div class="user-details">
            <div class="user-name">{{ auth.user?.name }}</div>
            <div class="user-role">{{ userRoles[0] || 'Utilisateur' }}</div>
          </div>
        </div>
        <button class="logout-btn" @click="handleLogout" :title="'Déconnexion'">
          <LogOut :size="18" />
          <span v-show="!sidebarCollapsed">Déconnexion</span>
        </button>
        <button
          v-show="!sidebarCollapsed"
          class="theme-btn"
          @click="toggleTheme"
          :title="darkMode ? 'Mode clair' : 'Mode sombre'"
        >
          <component :is="darkMode ? Sun : Moon" :size="17" :stroke-width="2.2" />
          <span>{{ darkMode ? 'Mode clair' : 'Mode sombre' }}</span>
        </button>
      </div>
    </aside>

    <div class="main-area" :class="{ 'no-sidebar': !auth.isAuthenticated }">
      <header v-show="auth.isAuthenticated" class="topbar">
        <div class="page-title">
          <h2>{{ route.meta?.title || route.name }}</h2>
        </div>
        <div class="topbar-actions">
          <button
            class="topbar-theme-btn"
            @click="toggleTheme"
            :title="darkMode ? 'Passer en mode clair' : 'Passer en mode sombre'"
            :aria-label="darkMode ? 'Passer en mode clair' : 'Passer en mode sombre'"
          >
            <component :is="darkMode ? Sun : Moon" :size="20" :stroke-width="2.4" />
          </button>
          <NotificationBell />
          <div class="profile-trigger" @click="showProfileMenu = !showProfileMenu">
            <div class="topbar-avatar">
              <img v-if="auth.user?.avatar_url" :src="auth.user.avatar_url" :alt="auth.user?.name" class="avatar-img" />
              <span v-else>{{ auth.user?.name?.[0]?.toUpperCase() || 'U' }}</span>
            </div>
            <div v-if="showProfileMenu" class="profile-dropdown">
              <router-link to="/profile" class="dropdown-item" @click="showProfileMenu = false">
                <User :size="16" />
                Mon Profil
              </router-link>
              <router-link to="/settings" class="dropdown-item" @click="showProfileMenu = false">
                <Settings :size="16" />
                Paramètres
              </router-link>
            </div>
          </div>
        </div>
      </header>
      <main class="content">
        <RouterView />
      </main>
    </div>
  </div>
  <ToastContainer />
</template>

<style scoped>
.layout {
  display: flex;
  min-height: 100vh;
}

.sidebar {
  width: var(--sidebar-width);
  background: var(--sidebar-background);
  color: white;
  display: flex;
  flex-direction: column;
  transition: width var(--transition);
  position: fixed;
  top: 0;
  left: 0;
  height: 100vh;
  z-index: 100;
  border-right: 1px solid var(--sidebar-border);
}

.sidebar-collapsed .sidebar {
  width: 64px;
}

.sidebar-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1rem 0.75rem;
  min-height: var(--navbar-height);
}

.brand {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.brand-icon {
  color: var(--sidebar-primary);
}

.brand-text {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.15rem;
  font-weight: 800;
  letter-spacing: 0.02em;
  white-space: nowrap;
  background: var(--gradient-primary);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.collapse-btn {
  background: var(--sidebar-accent);
  border: none;
  color: var(--sidebar-foreground);
  width: 28px;
  height: 28px;
  border-radius: var(--radius-sm);
  cursor: pointer;
  font-size: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background var(--transition);
  flex-shrink: 0;
}
.collapse-btn:hover {
  background: var(--sidebar-primary);
  color: white;
}

.sidebar-nav {
  flex: 1;
  padding: 0.5rem 0.5rem;
  display: flex;
  flex-direction: column;
  gap: 1px;
  overflow-y: auto;
}

.section-label {
  font-size: 0.65rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--sidebar-foreground);
  padding: 1rem 0.75rem 0.35rem;
  opacity: 0.6;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.55rem 0.75rem;
  border-radius: var(--radius-sm);
  color: var(--sidebar-foreground);
  text-decoration: none;
  transition: all var(--transition);
  white-space: nowrap;
  font-size: 0.85rem;
  font-weight: 500;
}
.nav-item:hover {
  background: var(--sidebar-accent);
  color: white;
}
.nav-item.active {
  background: rgba(var(--primary-r), 0.2);
  color: white;
  font-weight: 600;
}

.nav-icon {
  width: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.nav-label {
  font-size: 0.85rem;
}

/* Dropdown group */
.nav-group {
  display: flex;
  flex-direction: column;
}

.nav-group-trigger {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.55rem 0.75rem;
  border-radius: var(--radius-sm);
  color: var(--sidebar-foreground);
  background: none;
  border: none;
  cursor: pointer;
  transition: all var(--transition);
  white-space: nowrap;
  font-size: 0.85rem;
  font-weight: 500;
  font-family: "Bricolage Grotesque", sans-serif;
  width: 100%;
  text-align: left;
}
.nav-group-trigger:hover {
  background: var(--sidebar-accent);
  color: white;
}
.nav-group-trigger.active {
  color: white;
  font-weight: 600;
}

.group-arrow {
  margin-left: auto;
  transition: transform 0.2s ease;
  flex-shrink: 0;
}
.group-arrow.rotated {
  transform: rotate(90deg);
}

.nav-submenu {
  padding-left: 1.75rem;
  display: flex;
  flex-direction: column;
  gap: 1px;
  margin-top: 1px;
}

.nav-sub-item {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.4rem 0.75rem;
  border-radius: var(--radius-sm);
  color: var(--sidebar-foreground);
  text-decoration: none;
  transition: all var(--transition);
  white-space: nowrap;
  font-size: 0.82rem;
}
.nav-sub-item:hover {
  background: var(--sidebar-accent);
  color: white;
}
.nav-sub-item.active {
  background: rgba(var(--primary-r), 0.15);
  color: white;
  font-weight: 600;
}

.sub-icon {
  flex-shrink: 0;
  opacity: 0.7;
}

.sub-label {
  font-size: 0.82rem;
}

.sidebar-footer {
  padding: 0.75rem;
  border-top: 1px solid var(--sidebar-border);
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--sidebar-primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.9rem;
  flex-shrink: 0;
  overflow: hidden;
}

.sidebar-avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-details {
  overflow: hidden;
}

.user-name {
  font-size: 0.85rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.user-role {
  font-size: 0.72rem;
  color: var(--sidebar-foreground);
  text-transform: capitalize;
}

.logout-btn {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.5rem 0.75rem;
  background: transparent;
  border: 1px solid var(--sidebar-border);
  color: var(--sidebar-foreground);
  border-radius: var(--radius-sm);
  cursor: pointer;
  font-size: 0.82rem;
  transition: all var(--transition);
  font-family: "Bricolage Grotesque", sans-serif;
}
.logout-btn:hover {
  background: rgba(var(--primary-r), 0.15);
  border-color: rgba(var(--primary-r), 0.25);
  color: white;
}

.theme-btn {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  padding: 0.4rem 0.75rem;
  background: var(--sidebar-accent);
  border: 1px solid var(--sidebar-border);
  color: var(--sidebar-foreground);
  border-radius: var(--radius-sm);
  cursor: pointer;
  font-size: 0.78rem;
  transition: all var(--transition);
  font-family: 'Bricolage Grotesque', sans-serif;
}
.theme-btn:hover {
  color: white;
  background: var(--sidebar-primary);
}

.main-area {
  flex: 1;
  margin-left: var(--sidebar-width);
  transition: margin-left var(--transition);
}

.sidebar-collapsed .main-area {
  margin-left: 64px;
}
.main-area.no-sidebar {
  margin-left: 0;
}

.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 2rem;
  height: var(--navbar-height);
  background: var(--background-card);
  border-bottom: 1px solid var(--gray-200);
  position: sticky;
  top: 0;
  z-index: 50;
}

.page-title h2 {
  font-size: 1.35rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  letter-spacing: 0.005em;
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.topbar-theme-btn {
  width: 34px;
  height: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  border: none;
  border-radius: var(--radius-sm);
  color: var(--gray-600);
  cursor: pointer;
  transition: all var(--transition);
}
.topbar-theme-btn:hover {
  background: var(--primary-surface);
  color: var(--primary);
}
.dark .topbar-theme-btn {
  color: var(--warning);
}
.dark .topbar-theme-btn:hover {
  background: var(--sidebar-accent);
  border-color: var(--warning);
  color: var(--warning);
}

.profile-trigger {
  position: relative;
  cursor: pointer;
}

.topbar-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--primary-surface);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.85rem;
  overflow: hidden;
  border: 2px solid transparent;
  transition: border-color var(--transition);
}
.topbar-avatar:hover {
  border-color: var(--primary);
}

.avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.profile-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  background: var(--background-card);
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  box-shadow: var(--shadow-lg);
  min-width: 180px;
  z-index: 200;
  overflow: hidden;
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.65rem 1rem;
  font-size: 0.85rem;
  color: var(--gray-700);
  text-decoration: none;
  transition: all var(--transition);
  cursor: pointer;
}
.dropdown-item:hover {
  background: var(--gray-50);
  color: var(--primary);
}
.dropdown-item:not(:last-child) {
  border-bottom: 1px solid var(--gray-50);
}

.content {
  padding: 1.5rem 2rem;
  max-width: 1400px;
}
</style>
