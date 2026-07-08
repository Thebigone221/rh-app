<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

interface Offre {
  id: number
  titre: string
  type_contrat: string
  statut: string
  departement?: { nom: string }
  date_publication: string
  date_limite: string
  candidats_count?: number
}

interface Candidat {
  id: number
  nom: string
  prenom: string
  full_name: string
  email: string
  statut: string
  score_matching: number | null
}

const offres = ref<Offre[]>([])
const candidats = ref<Candidat[]>([])
const loading = ref(true)
const selectedOffre = ref<number | null>(null)
const showCandidats = ref(false)

onMounted(async () => {
  try {
    const res = await api.get('/offres')
    offres.value = res.data.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function loadCandidats(offreId: number) {
  selectedOffre.value = offreId
  showCandidats.value = true
  try {
    const res = await api.get('/candidats', { params: { offre_id: offreId } })
    candidats.value = res.data.data
  } catch (e) {
    console.error(e)
  }
}
</script>

<template>
  <div class="recrutement">
    <h1>Recrutement</h1>
    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else class="offres-section">
      <h2>Offres d'emploi</h2>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Titre</th>
              <th>Type</th>
              <th>Département</th>
              <th>Publication</th>
              <th>Statut</th>
              <th>Candidats</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="o in offres" :key="o.id">
              <td>{{ o.titre }}</td>
              <td>{{ o.type_contrat }}</td>
              <td>{{ o.departement?.nom || '-' }}</td>
              <td>{{ o.date_publication || '-' }}</td>
              <td><span :class="'badge badge-' + o.statut">{{ o.statut }}</span></td>
              <td>{{ o.candidats_count || 0 }}</td>
              <td><button @click="loadCandidats(o.id)" class="btn-view">Voir candidats</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <div v-if="showCandidats" class="candidats-section">
      <h2>Candidats pour l'offre #{{ selectedOffre }}</h2>
      <div class="table-container">
        <table>
          <thead>
            <tr>
              <th>Nom</th>
              <th>Email</th>
              <th>Statut</th>
              <th>Score IA</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="c in candidats" :key="c.id">
              <td>{{ c.full_name }}</td>
              <td>{{ c.email }}</td>
              <td>{{ c.statut }}</td>
              <td>{{ c.score_matching ? (c.score_matching * 100).toFixed(0) + '%' : '-' }}</td>
            </tr>
            <tr v-if="candidats.length === 0">
              <td colspan="4" class="empty">Aucun candidat</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<style scoped>
h1 { color: #1a237e; margin-bottom: 1.5rem; }
h2 { color: #333; margin: 1.5rem 0 1rem; }
.loading { text-align: center; padding: 2rem; color: #666; }
.table-container { background: white; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); overflow: hidden; margin-bottom: 2rem; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: 0.75rem 1rem; text-align: left; border-bottom: 1px solid #eee; }
th { background: #f5f5f5; color: #666; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; }
tr:hover { background: #f8f9ff; }
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 12px; font-size: 0.8rem; font-weight: 500; }
.badge-ouvert { background: #e8f5e9; color: #2e7d32; }
.badge-ferme { background: #f5f5f5; color: #666; }
.badge-annule { background: #ffebee; color: #d32f2f; }
.btn-view { padding: 0.3rem 0.8rem; background: #e3f2fd; color: #1565c0; border: 1px solid #90caf9; border-radius: 4px; cursor: pointer; }
.empty { text-align: center; padding: 2rem; color: #999; }
</style>
