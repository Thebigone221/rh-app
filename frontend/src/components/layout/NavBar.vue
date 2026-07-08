<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <nav class="navbar">
    <div class="navbar-brand">
      <router-link to="/dashboard">RH Sonatel IA</router-link>
    </div>
    <div class="navbar-menu" v-if="auth.isAuthenticated">
      <router-link to="/dashboard" class="nav-item">Dashboard</router-link>
      <router-link to="/employes" class="nav-item">Employés</router-link>
      <router-link to="/conges" class="nav-item">Congés</router-link>
      <router-link to="/offres" class="nav-item">Recrutement</router-link>
      <router-link to="/ia-dashboard" class="nav-item">IA</router-link>
      <button @click="handleLogout" class="btn-logout">Déconnexion</button>
    </div>
  </nav>
</template>

<style scoped>
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background: linear-gradient(135deg, #1a237e, #283593);
  color: white;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}
.navbar-brand a {
  color: white;
  text-decoration: none;
  font-size: 1.3rem;
  font-weight: bold;
}
.navbar-menu {
  display: flex;
  gap: 1rem;
  align-items: center;
}
.nav-item {
  color: rgba(255,255,255,0.9);
  text-decoration: none;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  transition: background 0.2s;
}
.nav-item:hover {
  background: rgba(255,255,255,0.1);
}
.btn-logout {
  background: rgba(255,255,255,0.15);
  color: white;
  border: 1px solid rgba(255,255,255,0.3);
  padding: 0.5rem 1rem;
  border-radius: 4px;
  cursor: pointer;
}
</style>
