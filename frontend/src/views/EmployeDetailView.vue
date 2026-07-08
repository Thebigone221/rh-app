<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/services/api'

const route = useRoute()
const employe = ref<any>(null)
const loading = ref(true)
const activeTab = ref<'infos' | 'evaluations' | 'conges' | 'ia'>('infos')

onMounted(async () => {
  try {
    const res = await api.get(`/employes/${route.params.id}`)
    employe.value = res.data.data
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
</script>

<template>
  <div class="detail">
    <div v-if="loading" class="loading">Chargement...</div>
    <template v-else-if="employe">
      <div class="header-card">
        <div class="avatar">{{ employe.prenom[0] }}{{ employe.nom[0] }}</div>
        <div class="header-info">
          <h1>{{ employe.full_name }}</h1>
          <p class="subtitle">{{ employe.poste }} · {{ employe.departement?.nom || 'Sans département' }}</p>
          <span :class="'badge badge-' + employe.statut">{{ employe.statut }}</span>
        </div>
        <div class="header-actions">
          <button @click="predictTurnover" class="btn-ia">Prédire Turnover</button>
          <button @click="predictPerformance" class="btn-ia">Prédire Performance</button>
        </div>
      </div>

      <div class="score-bar" v-if="employe.score_turnover !== null">
        <div class="score-item">
          <span>Risque Turnover: {{ (employe.score_turnover * 100).toFixed(0) }}%</span>
          <div class="bar"><div class="fill" :style="{ width: (employe.score_turnover * 100) + '%', background: employe.score_turnover > 0.6 ? '#d32f2f' : employe.score_turnover > 0.3 ? '#f57c00' : '#2e7d32' }"></div></div>
        </div>
        <div class="score-item" v-if="employe.score_performance !== null">
          <span>Performance: {{ (employe.score_performance * 100).toFixed(0) }}%</span>
          <div class="bar"><div class="fill" :style="{ width: (employe.score_performance * 100) + '%', background: '#1a237e' }"></div></div>
        </div>
      </div>

      <div class="tabs">
        <button :class="{ active: activeTab === 'infos' }" @click="activeTab = 'infos'">Informations</button>
        <button :class="{ active: activeTab === 'evaluations' }" @click="activeTab = 'evaluations'">Évaluations</button>
        <button :class="{ active: activeTab === 'conges' }" @click="activeTab = 'conges'">Congés</button>
        <button :class="{ active: activeTab === 'ia' }" @click="activeTab = 'ia'">Prédictions IA</button>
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
        <div v-else-if="activeTab === 'conges'">
          <p v-if="!employe.conges?.length" class="empty">Aucun congé</p>
          <div v-for="c in employe.conges" :key="c.id" class="conge-card">
            <span>{{ c.type }} - {{ c.date_debut }} au {{ c.date_fin }} ({{ c.duree }}j)</span>
            <span :class="'badge badge-' + c.statut">{{ c.statut }}</span>
          </div>
        </div>
        <div v-else-if="activeTab === 'ia'" class="ia-tab">
          <p v-if="!employe.predictions?.length" class="empty">Aucune prédiction IA. Utilisez les boutons ci-dessus.</p>
          <div v-for="p in employe.predictions" :key="p.id" class="pred-card">
            <h4>{{ p.type_prediction }}</h4>
            <p>Valeur: {{ (p.valeur * 100).toFixed(0) }}% · Confiance: {{ (p.niveau_confidence * 100).toFixed(0) }}%</p>
            <p><small>Facteurs: {{ p.facteurs_risque?.join(', ') }}</small></p>
          </div>
        </div>
      </div>
    </template>
  </div>
</template>

<style scoped>
.loading { text-align: center; padding: 2rem; color: #666; }
.header-card { background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; align-items: center; gap: 1.5rem; margin-bottom: 1rem; }
.avatar { width: 60px; height: 60px; border-radius: 50%; background: #1a237e; color: white; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; font-weight: bold; }
.header-info h1 { margin: 0; color: #1a237e; }
.subtitle { color: #666; margin: 0.2rem 0; }
.header-actions { margin-left: auto; display: flex; gap: 0.5rem; }
.btn-ia { padding: 0.5rem 1rem; background: #6a1b9a; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; }
.score-bar { background: white; border-radius: 10px; padding: 1rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 1rem; }
.score-item { margin-bottom: 0.5rem; }
.score-item span { font-size: 0.85rem; color: #555; display: block; margin-bottom: 0.2rem; }
.bar { height: 8px; background: #eee; border-radius: 4px; overflow: hidden; }
.fill { height: 100%; border-radius: 4px; transition: width 0.5s; }
.tabs { display: flex; gap: 0.5rem; margin-bottom: 1rem; }
.tabs button { padding: 0.5rem 1rem; border: 1px solid #ddd; background: white; border-radius: 6px; cursor: pointer; }
.tabs button.active { background: #1a237e; color: white; border-color: #1a237e; }
.tab-content { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; }
.field label { display: block; font-size: 0.8rem; color: #999; margin-bottom: 0.2rem; }
.field span { color: #333; font-weight: 500; }
.badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 12px; font-size: 0.8rem; }
.badge-actif { background: #e8f5e9; color: #2e7d32; }
.badge-conge { background: #fff3e0; color: #f57c00; }
.badge-en_attente { background: #fff3e0; color: #f57c00; }
.badge-approuve { background: #e8f5e9; color: #2e7d32; }
.badge-refuse { background: #ffebee; color: #d32f2f; }
.eval-card, .conge-card, .pred-card { padding: 1rem; border: 1px solid #eee; border-radius: 8px; margin-bottom: 0.5rem; }
.eval-header { display: flex; justify-content: space-between; margin-bottom: 0.5rem; }
.score { color: #1a237e; font-weight: bold; }
.empty { color: #999; text-align: center; padding: 2rem; }
</style>
