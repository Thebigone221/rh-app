<script setup lang="ts">
import { ref } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import { Mic, MicOff, Bot, User, Clock } from '@lucide/vue'

type MicStatus = 'idle' | 'listening' | 'processing'

const micStatus = ref<MicStatus>('idle')
const transcript = ref('')
const response = ref('')
const conversationHistory = ref<{ role: 'user' | 'bot'; text: string; time: string }[]>([])

const statusLabels: Record<MicStatus, string> = {
  idle: 'Cliquez pour parler',
  listening: 'Écoute...',
  processing: 'Traitement...',
}

function toggleMic() {
  if (micStatus.value === 'idle') {
    startListening()
  } else if (micStatus.value === 'listening') {
    stopListening()
  }
}

interface SpeechRecognitionResult {
  transcript: string
}
interface SpeechRecognitionEvent {
  results: ArrayLike<ArrayLike<SpeechRecognitionResult>>
}
interface SpeechRecognition {
  lang: string
  interimResults: boolean
  onresult: ((event: SpeechRecognitionEvent) => void) | null
  onend: (() => void) | null
  onerror: (() => void) | null
  start(): void
  stop(): void
}

function startListening() {
  micStatus.value = 'listening'
  transcript.value = ''

  if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const w = window as unknown as {
      SpeechRecognition?: { new (): SpeechRecognition }
      webkitSpeechRecognition?: { new (): SpeechRecognition }
    }
    const SpeechRecognition = w.SpeechRecognition || w.webkitSpeechRecognition
    if (!SpeechRecognition) {
      micStatus.value = 'idle'
      return
    }
    const recognition = new SpeechRecognition()
    recognition.lang = 'fr-FR'
    recognition.interimResults = true

    recognition.onresult = (event: SpeechRecognitionEvent) => {
      const text = Array.from(event.results)
        .map((r) => r[0]?.transcript)
        .join('')
      transcript.value = text
    }

    recognition.onend = () => {
      if (transcript.value.trim()) {
        processTranscript()
      } else {
        micStatus.value = 'idle'
      }
    }

    recognition.onerror = () => {
      micStatus.value = 'idle'
    }

    recognition.start()
  } else {
    transcript.value = ''
    micStatus.value = 'idle'
  }
}

function stopListening() {
  micStatus.value = 'idle'
  if (transcript.value.trim()) {
    processTranscript()
  }
}

async function processTranscript() {
  const text = transcript.value.trim()
  if (!text) return

  const now = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
  conversationHistory.value.push({ role: 'user', text, time: now })
  transcript.value = ''
  micStatus.value = 'processing'

  try {
    const res = await api.post('/ia/voice', { text })
    const reply = res.data.reponse || res.data.response || 'Je n\'ai pas compris.'
    response.value = reply
    conversationHistory.value.push({
      role: 'bot',
      text: reply,
      time: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
    })
  } catch {
    const fallback = 'Désolé, une erreur est survenue. Veuillez réessayer.'
    response.value = fallback
    conversationHistory.value.push({
      role: 'bot',
      text: fallback,
      time: new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }),
    })
  } finally {
    micStatus.value = 'idle'
  }
}
</script>

<template>
  <div class="voice-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Assistant Vocal</h2>
        <p class="page-subtitle">Commandes vocales intelligentes</p>
      </div>
    </div>

    <BaseCard class="voice-card">
      <div class="mic-area">
        <button
          class="mic-button"
          :class="micStatus"
          @click="toggleMic"
        >
          <Mic v-if="micStatus !== 'listening'" :size="32" />
          <MicOff v-else :size="32" />
          <span v-if="micStatus === 'listening'" class="mic-pulse" />
        </button>
        <p class="mic-status">{{ statusLabels[micStatus] }}</p>
      </div>

      <div v-if="transcript" class="transcript-area">
        <span class="transcript-label">Transcription :</span>
        <p class="transcript-text">{{ transcript }}</p>
      </div>
    </BaseCard>

    <BaseCard v-if="response" class="response-card">
      <div class="response-header">
        <span class="response-icon"><Bot :size="20" /></span>
        <h4>Réponse de l'assistant</h4>
      </div>
      <p class="response-text">{{ response }}</p>
    </BaseCard>

    <div v-if="conversationHistory.length > 0" class="history-section">
      <h3 class="section-title">Historique de la conversation</h3>
      <BaseCard>
        <div class="history-list">
          <div
            v-for="(entry, i) in conversationHistory"
            :key="i"
            class="history-entry"
            :class="entry.role"
          >
            <div class="history-avatar" :class="entry.role">
              <User v-if="entry.role === 'user'" :size="16" />
              <Bot v-else :size="16" />
            </div>
            <div class="history-content">
              <div class="history-top">
                <span class="history-role">{{ entry.role === 'user' ? 'Vous' : 'Assistant' }}</span>
                <span class="history-time">
                  <Clock :size="12" />
                  {{ entry.time }}
                </span>
              </div>
              <p class="history-text">{{ entry.text }}</p>
            </div>
          </div>
        </div>
      </BaseCard>
    </div>
  </div>
</template>

<style scoped>
.voice-page {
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
.voice-card {
  text-align: center;
  padding: 2.5rem;
}
.mic-area {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
}
.mic-button {
  width: 88px;
  height: 88px;
  border-radius: 50%;
  border: none;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all var(--transition);
  background: var(--primary-surface);
  color: var(--primary);
  position: relative;
}
.mic-button:hover {
  background: var(--primary);
  color: white;
  transform: scale(1.05);
}
.mic-button.listening {
  background: var(--primary);
  color: white;
  animation: pulse-mic 1.5s infinite;
}
.mic-button.processing {
  background: var(--gray-200);
  color: var(--gray-500);
  cursor: not-allowed;
}
.mic-pulse {
  position: absolute;
  inset: -8px;
  border-radius: 50%;
  border: 2px solid var(--primary);
  animation: ripple 1.5s infinite;
}
@keyframes pulse-mic {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.05); }
}
@keyframes ripple {
  0% { transform: scale(1); opacity: 0.6; }
  100% { transform: scale(1.3); opacity: 0; }
}
.mic-status {
  font-size: 1rem;
  font-weight: 600;
  color: var(--gray-700);
}
.transcript-area {
  margin-top: 1.5rem;
  padding-top: 1.25rem;
  border-top: 1px solid var(--gray-100);
  text-align: left;
}
.transcript-label {
  font-size: 0.78rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  display: block;
  margin-bottom: 0.35rem;
}
.transcript-text {
  font-size: 1rem;
  color: var(--gray-800);
  line-height: 1.6;
  font-style: italic;
}
.response-card {
  border-left: 3px solid var(--primary);
}
.response-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
}
.response-icon {
  color: var(--primary);
  display: flex;
}
.response-header h4 {
  font-size: 0.92rem;
  font-weight: 700;
  color: var(--gray-800);
}
.response-text {
  font-size: 0.92rem;
  color: var(--gray-700);
  line-height: 1.6;
}
.section-title {
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--gray-800);
  margin-bottom: 0.75rem;
}
.history-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.history-entry {
  display: flex;
  gap: 0.75rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--gray-50);
}
.history-entry:last-child {
  padding-bottom: 0;
  border-bottom: none;
}
.history-avatar {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--gray-100);
  color: var(--gray-500);
}
.history-avatar.user {
  background: var(--primary-surface);
  color: var(--primary);
}
.history-avatar.bot {
  background: var(--danger-light);
  color: var(--primary);
}
.history-content {
  flex: 1;
  min-width: 0;
}
.history-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.2rem;
}
.history-role {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--gray-700);
}
.history-time {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.72rem;
  color: var(--gray-400);
}
.history-text {
  font-size: 0.88rem;
  color: var(--gray-700);
  line-height: 1.5;
}
</style>
