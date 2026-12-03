<script setup lang="ts">
import { ref, nextTick, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Send, Bot, User, MessageSquare } from '@lucide/vue'

interface Message {
  role: 'user' | 'bot'
  text: string
  timestamp?: string
}

const messages = ref<Message[]>([])
const inputMessage = ref('')
const loading = ref(false)
const chatContainer = ref<HTMLElement | null>(null)

onMounted(() => {
  messages.value.push({
    role: 'bot',
    text: 'Bonjour ! Je suis l\'assistant RH intelligent. Comment puis-je vous aider ?',
    timestamp: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
  })
})

function scrollToBottom() {
  nextTick(() => {
    if (chatContainer.value) {
      chatContainer.value.scrollTop = chatContainer.value.scrollHeight
    }
  })
}

async function sendMessage() {
  const text = inputMessage.value.trim()
  if (!text || loading.value) return

  messages.value.push({
    role: 'user',
    text,
    timestamp: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
  })
  inputMessage.value = ''
  scrollToBottom()

  loading.value = true
  try {
    const res = await api.post('/ia/chatbot', { message: text })
    const reponse = res.data.reponse || res.data.response
    messages.value.push({
      role: 'bot',
      text: reponse,
      timestamp: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
    })
  } catch {
    messages.value.push({
      role: 'bot',
      text: 'Désolé, une erreur est survenue. Veuillez réessayer.',
      timestamp: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
    })
  } finally {
    loading.value = false
    scrollToBottom()
  }
}
</script>

<template>
  <div class="chat-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Chat IA</h2>
        <p class="page-subtitle">Assistant RH intelligent</p>
      </div>
    </div>

    <BaseCard class="chat-card">
      <div class="chat-container">
        <div class="chat-messages" ref="chatContainer">
          <div v-if="messages.length === 0" class="empty-state">
            <div class="empty-illustration">
              <span class="empty-icon"><MessageSquare :size="56" /></span>
              <h3>Pas encore de conversation</h3>
              <p>Envoyez un message pour démarrer une conversation avec l'assistant IA.</p>
            </div>
          </div>

          <div
            v-for="(msg, i) in messages"
            :key="i"
            class="message"
            :class="msg.role"
          >
            <div class="message-avatar" :class="msg.role">
              <User v-if="msg.role === 'user'" :size="18" />
              <Bot v-else :size="18" />
            </div>
            <div class="message-content">
              <div class="message-bubble" :class="msg.role">
                {{ msg.text }}
              </div>
              <span v-if="msg.timestamp" class="message-time">{{ msg.timestamp }}</span>
            </div>
          </div>

          <div v-if="loading" class="message bot">
            <div class="message-avatar bot">
              <Bot :size="18" />
            </div>
            <div class="message-content">
              <div class="message-bubble bot typing">
                <span class="dot">.</span><span class="dot">.</span><span class="dot">.</span>
              </div>
            </div>
          </div>
        </div>

        <div class="chat-input-area">
          <input
            v-model="inputMessage"
            @keyup.enter="sendMessage"
            placeholder="Tapez votre message..."
            class="chat-input"
            :disabled="loading"
          />
          <BaseButton variant="primary" :loading="loading" @click="sendMessage">
            <Send :size="16" />
            Envoyer
          </BaseButton>
        </div>
      </div>
    </BaseCard>
  </div>
</template>

<style scoped>
.chat-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  height: calc(100vh - 160px);
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}
.chat-card {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  padding: 0;
}
.chat-container {
  display: flex;
  flex-direction: column;
  height: 100%;
}
.chat-messages {
  flex: 1;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 1rem;
  padding: 1.5rem;
}
.empty-state {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
}
.empty-illustration {
  text-align: center;
}
.empty-icon {
  display: flex;
  justify-content: center;
  margin-bottom: 1rem;
  color: var(--gray-300);
}
.empty-illustration h3 {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--gray-700);
  margin-bottom: 0.35rem;
}
.empty-illustration p {
  font-size: 0.88rem;
  color: var(--gray-500);
}
.message {
  display: flex;
  gap: 0.75rem;
  max-width: 75%;
}
.message.user {
  align-self: flex-end;
  flex-direction: row-reverse;
}
.message-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--gray-100);
  color: var(--gray-500);
}
.message-avatar.user {
  background: var(--primary-surface);
  color: var(--primary);
}
.message-avatar.bot {
  background: var(--danger-light);
  color: var(--primary);
}
.message-content {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}
.message-bubble {
  padding: 0.85rem 1.1rem;
  border-radius: var(--radius-md);
  font-size: 0.88rem;
  line-height: 1.55;
  background: var(--gray-100);
  color: var(--gray-800);
}
.message.user .message-bubble {
  background: var(--primary);
  color: white;
  border-bottom-right-radius: 4px;
}
.message.bot .message-bubble {
  background: var(--primary-surface);
  color: var(--gray-800);
  border-bottom-left-radius: 4px;
}
.message-time {
  font-size: 0.72rem;
  color: var(--gray-400);
  padding: 0 0.25rem;
}
.message.user .message-time {
  text-align: right;
}
.typing {
  display: flex;
  gap: 2px;
  align-items: center;
  padding: 0.85rem 1.1rem;
}
.dot {
  animation: bounce 1.4s infinite;
  font-size: 1.5rem;
  line-height: 1;
  color: var(--primary-light);
}
.dot:nth-child(2) {
  animation-delay: 0.2s;
}
.dot:nth-child(3) {
  animation-delay: 0.4s;
}
@keyframes bounce {
  0%, 80%, 100% { transform: translateY(0); }
  40% { transform: translateY(-4px); }
}
.chat-input-area {
  display: flex;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--gray-100);
  background: var(--gray-50);
}
.chat-input {
  flex: 1;
  padding: 0.7rem 1rem;
  border: 1.5px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.9rem;
  font-family: "Bricolage Grotesque", sans-serif;
  outline: none;
  background: var(--surface-input);
  transition: border-color var(--transition), box-shadow var(--transition);
}
.chat-input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1);
}
</style>
