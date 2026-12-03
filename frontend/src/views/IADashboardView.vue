<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Zap, Bot, User } from '@lucide/vue'

interface DashboardData {
  total_predictions?: number
  turnover_moyen?: number
  performance_moyenne?: number
  employes_risque_eleve?: number
}

const dashboardData = ref<DashboardData | null>(null)
const loading = ref(true)
const chatbotMessage = ref('')
const chatbotLoading = ref(false)
const messages = ref<{ role: string; text: string }[]>([])

onMounted(async () => {
  try {
    const res = await api.get('/ia/dashboard')
    dashboardData.value = res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
})

async function sendChatbotMessage() {
  if (!chatbotMessage.value.trim()) return
  const question = chatbotMessage.value
  messages.value.push({ role: 'user', text: question })
  chatbotMessage.value = ''
  chatbotLoading.value = true
  try {
    const res = await api.post('/ia/chatbot', { message: question })
    const reponse = res.data.reponse || res.data.response
    messages.value.push({ role: 'bot', text: reponse })
  } catch {
    messages.value.push({ role: 'bot', text: 'Désolé, une erreur est survenue. Veuillez réessayer.' })
  } finally {
    chatbotLoading.value = false
  }
}
</script>

<template>
  <div class="ia-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">IA & Analytics</h2>
        <p class="page-subtitle">Prédictions et assistant intelligent</p>
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <section class="stats-section">
        <BaseStatCard
          title="Prédictions"
          :value="dashboardData?.total_predictions || 0"
          icon="sparkles"
          variant="info"
        />
        <BaseStatCard
          title="Turnover Moyen"
          :value="((dashboardData?.turnover_moyen || 0) * 100).toFixed(1) + '%'"
          icon="trending-up"
          variant="info"
        />
        <BaseStatCard
          title="Performance Moy."
          :value="((dashboardData?.performance_moyenne || 0) * 100).toFixed(1) + '%'"
          icon="star"
          variant="success"
        />
        <BaseStatCard
          title="Employés à Risque"
          :value="dashboardData?.employes_risque_eleve || 0"
          icon="alert-triangle"
          variant="danger"
        />
      </section>

      <section class="chatbot-section">
        <div class="section-heading">
          <h3 class="section-title">Chatbot RH Intelligent</h3>
          <span class="section-badge">
            <Zap :size="14" />
            <span>IA</span>
          </span>
        </div>
        <BaseCard>
          <div class="chat-container">
            <div class="chat-messages" ref="chatRef">
              <div v-if="messages.length === 0" class="chat-welcome">
                <span class="welcome-icon"><Bot :size="40" /></span>
                <p>Bonjour ! Je suis l'assistant RH intelligent.</p>
                <p class="welcome-hint">Posez-moi des questions sur les congés, employés, ou procédures RH.</p>
                <div class="quick-questions">
                  <button
                    v-for="q in ['Comment faire une demande de congé ?', 'Quels sont les types de contrat ?', 'Comment évaluer un employé ?']"
                    :key="q"
                    class="quick-q"
                    @click="chatbotMessage = q"
                  >
                    {{ q }}
                  </button>
                </div>
              </div>
              <div v-for="(msg, i) in messages" :key="i" class="chat-msg" :class="msg.role">
                <div class="msg-avatar">
                  <User v-if="msg.role === 'user'" :size="20" />
                  <Bot v-else :size="20" />
                </div>
                <div class="msg-bubble">{{ msg.text }}</div>
              </div>
              <div v-if="chatbotLoading" class="chat-msg bot">
                <div class="msg-avatar"><Bot :size="20" /></div>
                <div class="msg-bubble typing">
                  <span class="dot">.</span><span class="dot">.</span><span class="dot">.</span>
                </div>
              </div>
            </div>
            <div class="chat-input-area">
              <input
                v-model="chatbotMessage"
                @keyup.enter="sendChatbotMessage"
                placeholder="Posez votre question RH..."
                class="chat-input"
                :disabled="chatbotLoading"
              />
              <BaseButton variant="secondary" :loading="chatbotLoading" @click="sendChatbotMessage">
                Envoyer
              </BaseButton>
            </div>
          </div>
        </BaseCard>
      </section>
    </template>
  </div>
</template>

<style scoped>
.ia-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.spinner {
  width: 24px; height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.stats-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1rem;
}

.section-heading {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-bottom: 1rem;
}
.section-title {
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--gray-800);
}
.section-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.75rem;
  padding: 0.2rem 0.6rem;
  background: var(--secondary-surface);
  color: var(--secondary);
  border-radius: var(--radius-sm);
  font-weight: 600;
}
.chatbot-section {
  margin-top: 0.5rem;
}

.chat-container {
  display: flex;
  flex-direction: column;
}
.chat-messages {
  max-height: 400px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  padding: 0.5rem 0;
  margin-bottom: 1rem;
}
.chat-welcome {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--gray-500);
}
.welcome-icon { display: flex; justify-content: center; margin-bottom: 0.75rem; color: var(--secondary); }
.welcome-hint { font-size: 0.85rem; margin-top: 0.25rem; }
.quick-questions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  justify-content: center;
  margin-top: 1rem;
}
.quick-q {
  padding: 0.4rem 0.85rem;
  background: var(--secondary-surface);
  color: var(--secondary);
  border: 1px solid rgba(106,27,154,0.2);
  border-radius: var(--radius-sm);
  font-size: 0.8rem;
  cursor: pointer;
  transition: all var(--transition);
  font-family: inherit;
}
.quick-q:hover {
  background: var(--secondary);
  color: white;
  border-color: var(--secondary);
}
.chat-msg {
  display: flex;
  gap: 0.75rem;
  max-width: 85%;
}
.chat-msg.user {
  align-self: flex-end;
  flex-direction: row-reverse;
}
.msg-avatar {
  width: 32px; height: 32px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--gray-100);
  color: var(--gray-600);
  flex-shrink: 0;
}
.chat-msg.user .msg-avatar {
  background: var(--primary-surface);
  color: var(--primary);
}
.chat-msg.user .msg-avatar {
  background: var(--primary-surface);
}
.msg-bubble {
  padding: 0.75rem 1rem;
  border-radius: var(--radius-md);
  font-size: 0.88rem;
  line-height: 1.5;
  background: var(--gray-100);
  color: var(--gray-800);
}
.chat-msg.user .msg-bubble {
  background: var(--primary);
  color: white;
}
.chat-input-area {
  display: flex;
  gap: 0.5rem;
  border-top: 1px solid var(--gray-200);
  padding-top: 1rem;
}
.chat-input {
  flex: 1;
  padding: 0.7rem 1rem;
  border: 1.5px solid var(--gray-300);
  border-radius: var(--radius-sm);
  font-size: 0.9rem;
  font-family: inherit;
  outline: none;
  transition: border-color var(--transition);
}
.chat-input:focus {
  border-color: var(--secondary);
}
.typing {
  display: flex;
  gap: 2px;
  align-items: center;
}
.dot {
  animation: bounce 1.4s infinite;
  font-size: 1.5rem;
  line-height: 1;
  color: var(--gray-500);
}
.dot:nth-child(2) { animation-delay: 0.2s; }
.dot:nth-child(3) { animation-delay: 0.4s; }
@keyframes bounce {
  0%, 80%, 100% { transform: translateY(0); }
  40% { transform: translateY(-4px); }
}
</style>
