<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Briefcase, Clock } from '@lucide/vue'

interface Application {
  id: number
  offre: { id: number; titre: string; departement?: string }
  date_candidature: string
  score_ia: number | null
  statut: string
  historique: { statut: string; date: string; commentaire?: string }[]
}

const applications = ref<Application[]>([])
const loading = ref(true)

const statutLabels: Record<string, string> = {
  nouvelle: 'Nouvelle',
  en_cours: 'En cours',
  entretien: 'Entretien',
  acceptee: 'Acceptée',
  refusee: 'Refusée',
}

const statutVariant: Record<string, 'info' | 'warning' | 'secondary' | 'success' | 'danger'> = {
  nouvelle: 'info',
  en_cours: 'warning',
  entretien: 'secondary',
  acceptee: 'success',
  refusee: 'danger',
}

onMounted(async () => {
  try {
    const res = await api.get('/mes-candidatures')
    applications.value = res.data.data || res.data
  } catch {
    applications.value = []
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="my-applications-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Mes candidatures</h2>
        <p class="page-subtitle">Suivi de mes candidatures</p>
      </div>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <template v-else>
      <div v-if="applications.length === 0" class="empty-state">
        <BaseCard>
          <div class="empty-content">
            <span class="empty-icon"><Briefcase :size="48" /></span>
            <h3>Aucune candidature</h3>
            <p>Vous n'avez pas encore postulé à une offre.</p>
            <BaseButton variant="primary" @click="$router.push('/offres')">Voir les offres</BaseButton>
          </div>
        </BaseCard>
      </div>

      <div v-else class="applications-list">
        <BaseCard v-for="app in applications" :key="app.id" class="application-card">
          <div class="card-header">
            <div class="offre-info">
              <h3 class="offre-title">{{ app.offre.titre }}</h3>
              <span v-if="app.offre.departement" class="offre-dept">{{ app.offre.departement }}</span>
            </div>
            <BaseBadge :variant="statutVariant[app.statut] || 'default'">
              {{ statutLabels[app.statut] || app.statut }}
            </BaseBadge>
          </div>

          <div class="card-meta">
            <span class="meta-item">
              <Clock :size="14" />
              {{ app.date_candidature }}
            </span>
            <span v-if="app.score_ia !== null" class="score-badge" :class="app.score_ia >= 0.7 ? 'high' : app.score_ia >= 0.4 ? 'mid' : 'low'">
              Score IA : {{ (app.score_ia * 100).toFixed(0) }}%
            </span>
          </div>

          <div v-if="app.historique && app.historique.length > 0" class="timeline">
            <div
              v-for="(step, i) in app.historique"
              :key="i"
              class="timeline-step"
              :class="{ active: i === app.historique.length - 1 }"
            >
              <div class="timeline-dot" :class="statutVariant[step.statut] || 'default'" />
              <div class="timeline-line" v-if="i < app.historique.length - 1" />
              <div class="timeline-content">
                <div class="timeline-header">
                  <BaseBadge :variant="statutVariant[step.statut] || 'default'" size="sm">
                    {{ statutLabels[step.statut] || step.statut }}
                  </BaseBadge>
                  <span class="timeline-date">{{ step.date }}</span>
                </div>
                <p v-if="step.commentaire" class="timeline-comment">{{ step.commentaire }}</p>
              </div>
            </div>
          </div>
        </BaseCard>
      </div>
    </template>
  </div>
</template>

<style scoped>
.my-applications-page {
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
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.spinner {
  width: 24px;
  height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin {
  to { transform: rotate(360deg); }
}
.empty-state {
  max-width: 480px;
  margin: 0 auto;
}
.empty-content {
  text-align: center;
  padding: 1.5rem 0;
}
.empty-icon {
  display: flex;
  justify-content: center;
  color: var(--gray-300);
  margin-bottom: 1rem;
}
.empty-content h3 {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--gray-800);
  margin-bottom: 0.35rem;
}
.empty-content p {
  font-size: 0.88rem;
  color: var(--gray-500);
  margin-bottom: 1.25rem;
}
.applications-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.application-card {
  transition: transform var(--transition);
}
.application-card:hover {
  transform: translateY(-1px);
}
.card-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 0.75rem;
}
.offre-title {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--gray-900);
}
.offre-dept {
  font-size: 0.82rem;
  color: var(--gray-500);
}
.card-meta {
  display: flex;
  align-items: center;
  gap: 1.25rem;
  margin-bottom: 1.25rem;
}
.meta-item {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.82rem;
  color: var(--gray-500);
}
.score-badge {
  font-weight: 700;
  font-family: monospace;
  padding: 0.15rem 0.5rem;
  border-radius: var(--radius-sm);
  font-size: 0.82rem;
}
.score-badge.high {
  color: var(--success);
  background: var(--success-light);
}
.score-badge.mid {
  color: var(--warning);
  background: var(--warning-light);
}
.score-badge.low {
  color: var(--danger);
  background: var(--danger-light);
}
.timeline {
  position: relative;
  padding-left: 1.25rem;
  border-top: 1px solid var(--gray-100);
  padding-top: 1rem;
}
.timeline-step {
  position: relative;
  padding-bottom: 1.25rem;
  padding-left: 1.25rem;
}
.timeline-step:last-child {
  padding-bottom: 0;
}
.timeline-dot {
  position: absolute;
  left: 0;
  top: 4px;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  border: 2px solid var(--gray-200);
  background: var(--background-card);
  z-index: 1;
}
.timeline-dot.info {
  border-color: var(--info);
  background: var(--info-light);
}
.timeline-dot.warning {
  border-color: var(--warning);
  background: var(--warning-light);
}
.timeline-dot.secondary {
  border-color: var(--secondary);
  background: var(--secondary-surface);
}
.timeline-dot.success {
  border-color: var(--success);
  background: var(--success-light);
}
.timeline-dot.danger {
  border-color: var(--danger);
  background: var(--danger-light);
}
.timeline-step.active .timeline-dot {
  width: 12px;
  height: 12px;
  left: -1px;
}
.timeline-line {
  position: absolute;
  left: 4px;
  top: 16px;
  bottom: 0;
  width: 2px;
  background: var(--gray-200);
}
.timeline-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.timeline-date {
  font-size: 0.78rem;
  color: var(--gray-400);
}
.timeline-comment {
  font-size: 0.82rem;
  color: var(--gray-600);
  margin-top: 0.35rem;
}
</style>
