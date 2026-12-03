<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import { Shield, RefreshCw, Search, Filter } from '@lucide/vue'

interface AuditLog {
  id: number
  user_id: number | null
  user: { name: string; email: string } | null
  action: string
  model_type: string
  model_id: number | null
  old_values: Record<string, unknown> | null
  new_values: Record<string, unknown> | null
  ip_address: string | null
  created_at: string
}

const logs = ref<AuditLog[]>([])
const loading = ref(false)
const actionFilter = ref('')
const modelFilter = ref('')

function getModelLabel(type: string | null): string {
  if (!type) return '-'
  const parts = type.split('\\')
  return parts[parts.length - 1] || type
}

function getActionBadge(action: string): string {
  const map: Record<string, string> = {
    'created': 'Création',
    'updated': 'Modification',
    'deleted': 'Suppression',
  }
  return map[action] || action
}

function getActionClass(action: string): string {
  const map: Record<string, string> = {
    'created': 'badge-created',
    'updated': 'badge-updated',
    'deleted': 'badge-deleted',
  }
  return map[action] || ''
}

function formatDate(dateStr: string): string {
  return new Date(dateStr).toLocaleDateString('fr-FR', {
    day: 'numeric', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  })
}

async function fetchLogs() {
  loading.value = true
  try {
    const params: Record<string, string> = {}
    if (actionFilter.value) params.action = actionFilter.value
    if (modelFilter.value) params.model_type = `App\\Models\\${modelFilter.value}`

    const response = await api.get('/audit-logs', { params })
    logs.value = response.data.data
  } finally {
    loading.value = false
  }
}

onMounted(fetchLogs)
</script>

<template>
  <div class="audit-logs-page">
    <div class="page-header">
      <div class="header-left">
        <Shield :size="24" />
        <h1>Journal d'audit</h1>
      </div>
      <button class="refresh-btn" @click="fetchLogs" :disabled="loading">
        <RefreshCw :size="16" :class="{ spinning: loading }" />
        Actualiser
      </button>
    </div>

    <div class="filters">
      <div class="filter-group">
        <Filter :size="16" />
        <select v-model="actionFilter" @change="fetchLogs">
          <option value="">Toutes les actions</option>
          <option value="created">Création</option>
          <option value="updated">Modification</option>
          <option value="deleted">Suppression</option>
        </select>
      </div>
      <div class="filter-group">
        <Search :size="16" />
        <select v-model="modelFilter" @change="fetchLogs">
          <option value="">Tous les modèles</option>
          <option value="Employe">Employé</option>
          <option value="Conge">Congé</option>
          <option value="OffreRecrutement">Offre</option>
          <option value="Candidat">Candidat</option>
          <option value="BulletinPaie">Bulletin de paie</option>
          <option value="Evaluation">Évaluation</option>
        </select>
      </div>
    </div>

    <div class="logs-table-wrapper">
      <table v-if="!loading || logs.length > 0" class="logs-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Utilisateur</th>
            <th>Action</th>
            <th>Modèle</th>
            <th>ID</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="logs.length === 0 && !loading">
            <td colspan="6" class="empty-cell">Aucune entrée d'audit</td>
          </tr>
          <tr v-for="log in logs" :key="log.id">
            <td class="cell-date">{{ formatDate(log.created_at) }}</td>
            <td>{{ log.user?.name || 'Système' }}</td>
            <td>
              <span class="badge" :class="getActionClass(log.action)">
                {{ getActionBadge(log.action) }}
              </span>
            </td>
            <td>{{ getModelLabel(log.model_type) }}</td>
            <td class="cell-id">{{ log.model_id }}</td>
            <td class="cell-ip">{{ log.ip_address || '-' }}</td>
          </tr>
        </tbody>
      </table>
      <div v-if="loading && logs.length === 0" class="loading">Chargement...</div>
    </div>
  </div>
</template>

<style scoped>
.audit-logs-page {
  max-width: 1200px;
}

.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.5rem;
}
.header-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.header-left h1 {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
}

.refresh-btn {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  background: var(--gray-100);
  border: 1px solid var(--gray-300);
  padding: 0.5rem 1rem;
  border-radius: var(--radius-sm);
  font-size: 0.85rem;
  cursor: pointer;
  transition: all var(--transition);
}
.refresh-btn:hover {
  background: var(--gray-200);
}
.refresh-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinning {
  animation: spin 1s linear infinite;
}
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.filters {
  display: flex;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.filter-group {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: var(--gray-500);
}
.filter-group select {
  padding: 0.4rem 0.75rem;
  border: 1px solid var(--gray-300);
  border-radius: var(--radius-sm);
  font-size: 0.85rem;
  color: var(--gray-700);
  background: var(--surface-input);
}

.logs-table-wrapper {
  background: var(--background-card);
  border-radius: var(--radius-md);
  border: 1px solid var(--gray-200);
  overflow: hidden;
}

.logs-table {
  width: 100%;
  border-collapse: collapse;
}
.logs-table th {
  text-align: left;
  padding: 0.75rem 1rem;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--gray-500);
  text-transform: uppercase;
  letter-spacing: 0.05em;
  background: var(--gray-50);
  border-bottom: 1px solid var(--gray-200);
}
.logs-table td {
  padding: 0.75rem 1rem;
  font-size: 0.85rem;
  color: var(--gray-700);
  border-bottom: 1px solid var(--gray-100);
}
.logs-table tr:last-child td {
  border-bottom: none;
}
.logs-table tr:hover td {
  background: var(--gray-50);
}

.cell-date {
  white-space: nowrap;
  font-size: 0.8rem;
  color: var(--gray-500);
}
.cell-id {
  font-family: monospace;
  font-size: 0.8rem;
}
.cell-ip {
  font-family: monospace;
  font-size: 0.8rem;
  color: var(--gray-400);
}

.badge {
  display: inline-block;
  padding: 2px 8px;
  border-radius: var(--radius-md);
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: capitalize;
}
.badge-created {
  background: var(--success-light);
  color: var(--success);
}
.badge-updated {
  background: var(--warning-light);
  color: var(--warning);
}
.badge-deleted {
  background: var(--danger-light);
  color: var(--danger);
}

.loading, .empty-cell {
  text-align: center;
  padding: 2rem;
  color: var(--gray-500);
}
</style>
