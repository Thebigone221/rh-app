import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import LoginView from '@/views/LoginView.vue'
import RegisterView from '@/views/RegisterView.vue'
import DashboardView from '@/views/DashboardView.vue'
import EmployesView from '@/views/EmployesView.vue'
import EmployeDetailView from '@/views/EmployeDetailView.vue'
import EmployeFormView from '@/views/EmployeFormView.vue'
import CongesView from '@/views/CongesView.vue'
import CongeFormView from '@/views/CongeFormView.vue'
import OffresView from '@/views/OffresView.vue'
import IADashboardView from '@/views/IADashboardView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      redirect: '/dashboard',
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
    },
    {
      path: '/register',
      name: 'register',
      component: RegisterView,
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: DashboardView,
      meta: { requiresAuth: true },
    },
    {
      path: '/employes',
      name: 'employes',
      component: EmployesView,
      meta: { requiresAuth: true },
    },
    {
      path: '/employes/new',
      name: 'employe-create',
      component: EmployeFormView,
      meta: { requiresAuth: true },
    },
    {
      path: '/employes/:id',
      name: 'employe-detail',
      component: EmployeDetailView,
      meta: { requiresAuth: true },
    },
    {
      path: '/employes/:id/edit',
      name: 'employe-edit',
      component: EmployeFormView,
      meta: { requiresAuth: true },
    },
    {
      path: '/conges',
      name: 'conges',
      component: CongesView,
      meta: { requiresAuth: true },
    },
    {
      path: '/conges/new',
      name: 'conge-create',
      component: CongeFormView,
      meta: { requiresAuth: true },
    },
    {
      path: '/offres',
      name: 'offres',
      component: OffresView,
      meta: { requiresAuth: true },
    },
    {
      path: '/ia-dashboard',
      name: 'ia-dashboard',
      component: IADashboardView,
      meta: { requiresAuth: true },
    },
  ],
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    next('/login')
  } else {
    next()
  }
})

export default router
