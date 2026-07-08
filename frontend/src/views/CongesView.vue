<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

interface Conge {
  id: number
  employe: { full_name: string }
  type: string
  date_debut: string
  date_fin: string
  duree: number
  statut: string
  motif: string | null
}

const conges = ref<Conge[]>([])
const loading = ref(true)

onMounted(async () => {
  try {
    const res = await api.get('/conges')
    conges.value = res.data.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function updateStatus(id: number, statut: string) {
  try {
    await api.put(`/conges/${id}/status`, { statut })
    const conge = conges.value.find(c => c.id === id)
    if (conge) conge.statut = statut
  } catch (e) {
    console.error(e)
  }
}
</script>

<template>
  <div class="conges">
    <div class="header">
      <h1>Gestion des Congés</h1>
      <router-link to="/conges/new" class="btn-add">+ Nouvelle demande</router-link>
    </div>
    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else class="table-container">
      <table>
        <thead>
          <tr>
            <th>Employé</th>
            <th>Type</th>
            <th>Début</th>
            <th>Fin</th>
            <th>Durée</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="c in conges" :key="c.id">
            <td>{{ c.employe?.full_name || '-' }}</td>
            <td>{{ c.type }}</td>
            <td>{{ c.date_debut }}</td>
            <td>{{ c.date_fin }}</td>
            <td>{{ c.duree }}j</td>
            <td><span :class="'badge badge-' + c.statut">{{ c.statut }}</span></td>
            <td>
              <div v-if="c.statut === 'en_attente'" class="actions">
                <button @click="updateStatus(c.id, 'approuve')" class="btn-approve">Approuver</button>
                <button @click="updateStatus(c.id, 'refuse')" class="btn-reject">Refuser</button>
              </div>
              <span v-else class="text-muted">-</span>
            </td>
          </tr>
          <tr v-if="conges.length === 0">
            <td colspan="7" class="empty">Aucune demande de congé</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
h1 { color: #1a237e; margin: 0; }
.header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.btn-add { display: inline-block; padding: 0.5rem 1rem; background: #1a237e; color: white; text-decoration: none; border-radius: 6px; }
.loading { text-align: center; padding: 2rem; color: #666; }
.table-container { background: white; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid #eee; }
th { background: #f5f5f5; color: #666; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; }
tr:hover { background: #f8f9ff; }
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: 500; }
.badge-en_attente { background: #fff3e0; color: #f57c00; }
.badge-approuve { background: #e8f5e9; color: #2e7d32; }
.badge-refuse { background: #ffebee; color: #d32f2f; }
.actions { display: flex; gap: 0.5rem; }
.btn-approve { padding: 0.3rem 0.8rem; background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; border-radius: 4px; cursor: pointer; }
.btn-reject { padding: 0.3rem 0.8rem; background: #ffebee; color: #d32f2f; border: 1px solid #ef9a9a; border-radius: 4px; cursor: pointer; }
.text-muted { color: #999; }
.empty { text-align: center; padding: 2rem; color: #999; }
</style>
