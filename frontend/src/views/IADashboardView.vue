<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

const dashboardData = ref<any>(null)
const loading = ref(true)
const chatbotMessage = ref('')
const chatbotResponse = ref('')

onMounted(async () => {
  try {
    const res = await api.get('/ia/analytics/dashboard')
    dashboardData.value = res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function sendChatbotMessage() {
  if (!chatbotMessage.value.trim()) return
  try {
    const res = await api.post('/ia/chatbot', { message: chatbotMessage.value })
      chatbotResponse.value = res.data.reponse || res.data.response
  } catch (e) {
    chatbotResponse.value = 'Erreur de communication avec le chatbot.'
  }
}
</script>

<template>
  <div class="ia-dashboard">
    <h1>Tableau de Bord IA</h1>
    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else class="ia-stats-grid">
      <div class="ia-card">
        <h3>Prédictions Effectuées</h3>
        <p class="big">{{ dashboardData?.total_predictions || 0 }}</p>
      </div>
      <div class="ia-card">
        <h3>Turnover Moyen</h3>
        <p class="big">{{ ((dashboardData?.turnover_moyen || 0) * 100).toFixed(1) }}%</p>
      </div>
      <div class="ia-card">
        <h3>Performance Moyenne</h3>
        <p class="big">{{ ((dashboardData?.performance_moyenne || 0) * 100).toFixed(1) }}%</p>
      </div>
      <div class="ia-card">
        <h3>Employés à Risque</h3>
        <p class="big">{{ dashboardData?.employes_risque_eleve || 0 }}</p>
      </div>
    </div>

    <div class="section">
      <h2>Chatbot RH Intelligent</h2>
      <div class="chatbot">
        <div class="chat-response" v-if="chatbotResponse">
          <p>{{ chatbotResponse }}</p>
        </div>
        <div class="chat-input">
          <input v-model="chatbotMessage" @keyup.enter="sendChatbotMessage" placeholder="Posez votre question RH..." />
          <button @click="sendChatbotMessage" class="btn-send">Envoyer</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
h1 { color: #1a237e; margin-bottom: 1.5rem; }
h2 { color: #333; margin-bottom: 1rem; }
.loading { text-align: center; padding: 2rem; color: #666; }
.ia-stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
.ia-card { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; }
.ia-card h3 { color: #666; font-size: 0.9rem; margin-bottom: 0.5rem; }
.big { font-size: 2rem; font-weight: bold; color: #6a1b9a; }
.section { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 2rem; }
.chat-response { background: #f3e5f5; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; white-space: pre-line; }
.chat-input { display: flex; gap: 0.5rem; }
.chat-input input { flex: 1; padding: 0.75rem; border: 1px solid #ddd; border-radius: 6px; }
.btn-send { padding: 0.75rem 1.5rem; background: #6a1b9a; color: white; border: none; border-radius: 6px; cursor: pointer; }
</style>
