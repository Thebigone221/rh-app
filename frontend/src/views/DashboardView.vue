<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

interface DashboardData {
  total_employes: number
  employes_actifs: number
  employes_conge: number
  turnover_moyen: number
  predictions_recentes: any[]
}

const data = ref<DashboardData | null>(null)
const loading = ref(true)

onMounted(async () => {
  try {
    const res = await api.get('/ia/analytics/dashboard')
    data.value = res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="dashboard">
    <h1>Dashboard RH</h1>
    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else class="stats-grid">
      <div class="stat-card">
        <h3>Total Employés</h3>
        <p class="stat-value">{{ data?.total_employes || 0 }}</p>
      </div>
      <div class="stat-card active">
        <h3>Actifs</h3>
        <p class="stat-value">{{ data?.employes_actifs || 0 }}</p>
      </div>
      <div class="stat-card warning">
        <h3>En Congé</h3>
        <p class="stat-value">{{ data?.employes_conge || 0 }}</p>
      </div>
      <div class="stat-card info">
        <h3>Turnover Moyen</h3>
        <p class="stat-value">{{ ((data?.turnover_moyen || 0) * 100).toFixed(1) }}%</p>
      </div>
    </div>
    <div class="quick-actions">
      <h2>Actions rapides</h2>
      <div class="actions-grid">
        <router-link to="/employes" class="action-card">Gérer les employés</router-link>
        <router-link to="/conges" class="action-card">Gérer les congés</router-link>
        <router-link to="/offres" class="action-card">Recrutement</router-link>
        <router-link to="/ia-dashboard" class="action-card">Analyses IA</router-link>
      </div>
    </div>
  </div>
</template>

<style scoped>
.dashboard h1 { margin-bottom: 2rem; color: #1a237e; }
.loading { text-align: center; font-size: 1.2rem; color: #666; padding: 2rem; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
.stat-card { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; }
.stat-card h3 { color: #666; font-size: 0.9rem; margin-bottom: 0.5rem; }
.stat-value { font-size: 2rem; font-weight: bold; color: #1a237e; }
.stat-card.active .stat-value { color: #2e7d32; }
.stat-card.warning .stat-value { color: #f57c00; }
.stat-card.info .stat-value { color: #0277bd; }
.quick-actions h2 { margin-bottom: 1rem; color: #333; }
.actions-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; }
.action-card { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-decoration: none; color: #1a237e; font-weight: 500; text-align: center; transition: transform 0.2s; }
.action-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
</style>
