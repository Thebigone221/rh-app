<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { Shield, Lock, Globe, MonitorSmartphone, Save } from '@lucide/vue'

interface LoginHistoryEntry {
  id: string
  user_id: number
  user_name: string
  ip_address: string
  user_agent: string
  last_activity: number
}

interface ActiveSession {
  id: string
  user_id: number
  user_name: string
  ip_address: string
  user_agent: string
  last_activity: number
}

const passwordPolicy = ref({
  minLength: 8,
  requireUppercase: true,
  requireLowercase: true,
  requireNumbers: true,
  requireSpecial: true,
  maxAge: 90,
})

const loginHistory = ref<LoginHistoryEntry[]>([])
const activeSessions = ref<ActiveSession[]>([])
const loading = ref(false)

onMounted(async () => {
  await Promise.all([fetchLoginHistory(), fetchActiveSessions()])
})

async function fetchLoginHistory() {
  try {
    const res = await api.get('/security/login-history')
    loginHistory.value = res.data
  } catch { /* noop */ }
}

async function fetchActiveSessions() {
  try {
    const res = await api.get('/security/active-sessions')
    activeSessions.value = res.data
  } catch { /* noop */ }
}

async function savePolicy() {
  loading.value = true
  try {
    await api.post('/security/password-policy', {
      min_length: passwordPolicy.value.minLength,
      require_uppercase: passwordPolicy.value.requireUppercase,
      require_lowercase: passwordPolicy.value.requireLowercase,
      require_numbers: passwordPolicy.value.requireNumbers,
      require_special: passwordPolicy.value.requireSpecial,
      max_age_days: passwordPolicy.value.maxAge,
    })
  } catch { /* noop */ } finally {
    loading.value = false
  }
}

async function revokeSession(sessionId: string) {
  try {
    await api.delete(`/security/sessions/${sessionId}`)
    activeSessions.value = activeSessions.value.filter(s => s.id !== sessionId)
  } catch { /* noop */ }
}

function formatDate(timestamp: number): string {
  return new Date(timestamp * 1000).toLocaleString('fr-FR')
}

function formatRelativeTime(timestamp: number): string {
  const diff = Math.floor(Date.now() / 1000) - timestamp
  if (diff < 60) return 'Maintenant'
  if (diff < 3600) return `Il y a ${Math.floor(diff / 60)} min`
  if (diff < 86400) return `Il y a ${Math.floor(diff / 3600)}h`
  return `Il y a ${Math.floor(diff / 86400)}j`
}

function parseUserAgent(ua: string | null): string {
  if (!ua) return 'Inconnu'
  if (ua.includes('Chrome')) return 'Chrome'
  if (ua.includes('Firefox')) return 'Firefox'
  if (ua.includes('Safari') && !ua.includes('Chrome')) return 'Safari'
  if (ua.includes('Edge')) return 'Edge'
  return 'Autre'
}

function isCurrentSession(session: ActiveSession): boolean {
  return session.user_agent === navigator.userAgent
}
</script>

<template>
  <div class="security-page">
    <header class="page-header">
      <div class="title-row">
        <Shield :size="28" class="header-icon" />
        <h1>Sécurité</h1>
      </div>
      <p class="subtitle">Paramètres de sécurité (Admin)</p>
    </header>

    <BaseCard class="content-card">
      <div class="card-header">
        <div class="card-title-row">
          <Lock :size="20" class="card-icon" />
          <h2>Politique de mots de passe</h2>
        </div>
        <p class="card-desc">Définissez les règles de complexité pour les mots de passe</p>
      </div>

      <form class="policy-form" @submit.prevent="savePolicy">
        <div class="policy-grid">
          <BaseInput
            v-model.number="passwordPolicy.minLength"
            label="Longueur minimale"
            type="number"
            placeholder="8"
          />
          <BaseInput
            v-model.number="passwordPolicy.maxAge"
            label="Durée de validité (jours)"
            type="number"
            placeholder="90"
          />
        </div>

        <div class="checks-grid">
          <label class="check-item">
            <input v-model="passwordPolicy.requireUppercase" type="checkbox" class="check-input" />
            <span class="check-box"></span>
            <span class="check-label">Majuscules requises (A-Z)</span>
          </label>
          <label class="check-item">
            <input v-model="passwordPolicy.requireLowercase" type="checkbox" class="check-input" />
            <span class="check-box"></span>
            <span class="check-label">Minuscules requises (a-z)</span>
          </label>
          <label class="check-item">
            <input v-model="passwordPolicy.requireNumbers" type="checkbox" class="check-input" />
            <span class="check-box"></span>
            <span class="check-label">Chiffres requis (0-9)</span>
          </label>
          <label class="check-item">
            <input v-model="passwordPolicy.requireSpecial" type="checkbox" class="check-input" />
            <span class="check-box"></span>
            <span class="check-label">Caractères spéciaux requis (!@#$…)</span>
          </label>
        </div>

        <div class="form-actions">
          <BaseButton variant="primary" type="submit" :disabled="loading">
            <Save :size="16" />
            {{ loading ? 'Enregistrement…' : 'Sauvegarder la politique' }}
          </BaseButton>
        </div>
      </form>
    </BaseCard>

    <BaseCard class="content-card">
      <div class="card-header">
        <div class="card-title-row">
          <Globe :size="20" class="card-icon" />
          <h2>Journal des connexions</h2>
        </div>
        <p class="card-desc">Historique des 50 dernières tentatives de connexion</p>
      </div>

      <div class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Utilisateur</th>
              <th>Date</th>
              <th>Adresse IP</th>
              <th>Navigateur</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="entry in loginHistory" :key="entry.id">
              <td class="cell-user">{{ entry.user_name }}</td>
              <td>{{ formatDate(entry.last_activity) }}</td>
              <td class="cell-mono">{{ entry.ip_address }}</td>
              <td>{{ parseUserAgent(entry.user_agent) }}</td>
            </tr>
            <tr v-if="loginHistory.length === 0">
              <td colspan="4" class="cell-empty">Aucune donnée de connexion disponible</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <BaseCard class="content-card">
      <div class="card-header">
        <div class="card-title-row">
          <MonitorSmartphone :size="20" class="card-icon" />
          <h2>Sessions actives</h2>
        </div>
        <p class="card-desc">{{ activeSessions.length }} session(s) active(s)</p>
      </div>

      <div class="sessions-list">
        <div v-for="session in activeSessions" :key="session.id" class="session-row">
          <div class="session-info">
            <div class="session-device">
              <MonitorSmartphone :size="18" />
              <span class="device-name">{{ parseUserAgent(session.user_agent) }}</span>
              <BaseBadge v-if="isCurrentSession(session)" variant="success">Actuelle</BaseBadge>
            </div>
            <div class="session-meta">
              <span>{{ session.user_name }}</span>
              <span class="meta-sep">·</span>
              <span class="cell-mono">{{ session.ip_address }}</span>
              <span class="meta-sep">·</span>
              <span>{{ formatRelativeTime(session.last_activity) }}</span>
            </div>
          </div>
          <BaseButton
            v-if="!isCurrentSession(session)"
            variant="danger"
            size="sm"
            @click="revokeSession(session.id)"
          >
            Révoquer
          </BaseButton>
        </div>
        <div v-if="activeSessions.length === 0" class="empty-state">
          Aucune session active
        </div>
      </div>
    </BaseCard>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap');

.security-page {
  max-width: 900px;
  margin: 0 auto;
  padding: 32px 24px;
  background: var(--background);
  min-height: 100vh;
  font-family: "Bricolage Grotesque", sans-serif;
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.page-header {
  margin-bottom: 4px;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-icon {
  color: var(--primary);
}

h1 {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 28px;
  color: var(--text-primary);
  margin: 0;
}

.subtitle {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 4px 0 0 40px;
}

.content-card {
  padding: 28px 32px;
}

.card-header {
  margin-bottom: 24px;
}

.card-title-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 4px;
}

.card-icon {
  color: var(--primary);
}

h2 {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 18px;
  color: var(--text-primary);
  margin: 0;
}

.card-desc {
  font-size: 13px;
  color: var(--text-muted);
  margin: 0 0 0 30px;
}

.policy-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.policy-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.checks-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.check-item {
  display: flex;
  align-items: center;
  gap: 10px;
  cursor: pointer;
  padding: 8px 12px;
  border-radius: var(--radius-md);
  transition: background 0.15s;
}

.check-item:hover {
  background: var(--danger-light);
}

.check-input {
  display: none;
}

.check-box {
  width: 20px;
  height: 20px;
  border: 2px solid var(--gray-300);
  border-radius: var(--radius-sm);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
  flex-shrink: 0;
  position: relative;
}

.check-input:checked + .check-box {
  background: var(--primary);
  border-color: var(--primary);
}

.check-input:checked + .check-box::after {
  content: '✓';
  color: white;
  font-size: 12px;
  font-weight: 700;
}

.check-label {
  font-size: 14px;
  color: var(--gray-700);
  display: flex;
  justify-content: flex-end;
  padding-top: 4px;
}

.table-wrapper {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
}

.data-table th {
  text-align: left;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: 0.5px;
  padding: 10px 16px;
  border-bottom: 2px solid var(--gray-100);
}

.data-table td {
  padding: 14px 16px;
  font-size: 14px;
  color: var(--gray-700);
  border-bottom: 1px solid var(--border-light);
}

.data-table tbody tr:hover {
  background: var(--surface-hover);
}

.cell-user {
  font-weight: 600;
  color: var(--text-primary);
}

.cell-mono {
  font-family: 'SF Mono', 'Fira Code', monospace;
  font-size: 13px;
}

.cell-empty {
  text-align: center;
  color: var(--text-muted);
  font-style: italic;
}

.sessions-list {
  display: flex;
  flex-direction: column;
  gap: 0;
}

.session-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 0;
  border-bottom: 1px solid var(--gray-100);
}

.session-row:last-child {
  border-bottom: none;
}

.session-info {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.session-device {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--text-secondary);
}

.device-name {
  font-weight: 600;
  color: var(--text-primary);
}

.session-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  color: var(--text-muted);
  margin-left: 28px;
}

.meta-sep {
  color: var(--gray-300);
}

.empty-state {
  text-align: center;
  padding: 24px;
  color: var(--text-muted);
  font-style: italic;
}
</style>
