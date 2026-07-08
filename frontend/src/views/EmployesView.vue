<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

interface Employe {
  id: number
  matricule: string
  nom: string
  prenom: string
  full_name: string
  email: string
  poste: string
  statut: string
  departement?: { nom: string }
}

const employes = ref<Employe[]>([])
const loading = ref(true)
const search = ref('')

async function loadEmployes() {
  loading.value = true
  try {
    const params: any = {}
    if (search.value) params.search = search.value
    const res = await api.get('/employes', { params })
    employes.value = res.data.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(loadEmployes)
</script>

<template>
  <div class="employes">
    <div class="header">
      <h1>Employés</h1>
      <div class="actions">
        <input v-model="search" @input="loadEmployes" placeholder="Rechercher..." class="search-input" />
        <router-link to="/employes/new" class="btn-add">+ Ajouter</router-link>
      </div>
    </div>
    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else class="table-container">
      <table>
        <thead>
          <tr>
            <th>Matricule</th>
            <th>Nom complet</th>
            <th>Email</th>
            <th>Poste</th>
            <th>Département</th>
            <th>Statut</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="emp in employes" :key="emp.id" class="clickable" @click="$router.push('/employes/' + emp.id)">
            <td>{{ emp.matricule }}</td>
            <td>{{ emp.full_name }}</td>
            <td>{{ emp.email }}</td>
            <td>{{ emp.poste }}</td>
            <td>{{ emp.departement?.nom || '-' }}</td>
            <td><span :class="'badge badge-' + emp.statut">{{ emp.statut }}</span></td>
          </tr>
          <tr v-if="employes.length === 0">
            <td colspan="6" class="empty">Aucun employé trouvé</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.header h1 { color: #1a237e; }
.search-input { padding: 0.5rem 1rem; border: 1px solid #ddd; border-radius: 6px; width: 250px; }
.loading { text-align: center; padding: 2rem; color: #666; }
.table-container { background: white; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid #eee; }
th { background: #f5f5f5; color: #666; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; }
tr:hover { background: #f8f9ff; }
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: 500; }
.badge-actif { background: #e8f5e9; color: #2e7d32; }
.badge-conge { background: #fff3e0; color: #f57c00; }
.badge-suspendu { background: #ffebee; color: #d32f2f; }
.badge-termine { background: #f5f5f5; color: #999; }
.empty { text-align: center; padding: 2rem; color: #999; }
.clickable { cursor: pointer; }
.btn-add { display: inline-block; padding: 0.5rem 1rem; background: #1a237e; color: white; text-decoration: none; border-radius: 6px; margin-left: 0.5rem; }
</style>
