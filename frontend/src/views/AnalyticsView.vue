<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { PieChart, BarChart3 } from '@lucide/vue'

interface AnalyticsData {
  total_employes: number
  turnover_rate: number
  taux_absence: number
  moyenne_anciennete: number
  repartition_departements: { nom: string; total: number; color?: string }[]
  repartition_sexe: { sexe: string; total: number }[]
  evolution_effectifs: { mois: string; total: number }[]
}

const data = ref<AnalyticsData | null>(null)
const loading = ref(true)

function maxDept(): number {
  if (!data.value?.repartition_departements?.length) return 1
  return Math.max(...data.value.repartition_departements.map(d => d.total))
}

function maxSexe(): number {
  if (!data.value?.repartition_sexe?.length) return 1
  return Math.max(...data.value.repartition_sexe.map(s => s.total))
}

onMounted(async () => {
  try {
    const res = await api.get('/analytics')
    data.value = res.data
  } catch (e) {
    console.error(e)
    data.value = {
      total_employes: 0,
      turnover_rate: 0,
      taux_absence: 0,
      moyenne_anciennete: 0,
      repartition_departements: [],
      repartition_sexe: [],
      evolution_effectifs: [],
    }
  } finally {
    loading.value = false
  }
})

function maxEffectifs(): number {
  if (!data.value?.evolution_effectifs?.length) return 1
  return Math.max(...data.value.evolution_effectifs.map(e => e.total))
}

function sexeLabel(s: string): string {
  if (s?.toLowerCase() === 'm') return 'Hommes'
  if (s?.toLowerCase() === 'f') return 'Femmes'
  return s
}
</script>

<template>
  <div class="analytics-page">
    <div class="page-heading">
      <div>
        <div class="page-title-row">
          <PieChart :size="22" class="page-icon" />
          <h2 class="page-title">Analytiques RH</h2>
        </div>
        <p class="page-subtitle">Tableaux de bord analytiques</p>
      </div>
      <BaseButton variant="outline">
        <BarChart3 :size="15" /> Exporter le rapport
      </BaseButton>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement des analytiques...</span>
    </div>

    <template v-else-if="data">
      <section class="stats-section">
        <BaseStatCard
          title="Total Employés"
          :value="data.total_employes"
          icon="users"
          variant="primary"
        />
        <BaseStatCard
          title="Turnover"
          :value="data.turnover_rate + '%'"
          icon="trending-up"
          variant="danger"
        />
        <BaseStatCard
          title="Taux Absence"
          :value="data.taux_absence + '%'"
          icon="percent"
          variant="warning"
        />
        <BaseStatCard
          title="Moy. Ancienneté"
          :value="data.moyenne_anciennete + ' ans'"
          icon="building-2"
          variant="info"
        />
      </section>

      <section class="charts-section">
        <div class="chart-col-wide">
          <h3 class="section-title">Répartition par département</h3>
          <BaseCard>
            <div v-if="!data.repartition_departements?.length" class="empty-state-sm">
              Aucune donnée de département
            </div>
            <div v-else class="dept-chart">
              <div
                v-for="dep in data.repartition_departements"
                :key="dep.nom"
                class="dept-row"
              >
                <span class="dept-label">{{ dep.nom }}</span>
                <div class="dept-bar-bg">
                  <div
                    class="dept-bar-fill"
                    :style="{
                      width: (dep.total / maxDept() * 100) + '%',
                      '--bar-alpha': maxDept() > 0 ? 0.12 + (dep.total / maxDept()) * 0.88 : 0.12,
                    }"
                  />
                </div>
                <span class="dept-count">{{ dep.total }}</span>
              </div>
            </div>
          </BaseCard>
        </div>

        <div class="chart-col-narrow">
          <h3 class="section-title">Répartition par sexe</h3>
          <BaseCard>
            <div v-if="!data.repartition_sexe?.length" class="empty-state-sm">
              Aucune donnée
            </div>
            <div v-else class="sexe-chart">
              <div
                v-for="s in data.repartition_sexe"
                :key="s.sexe"
                class="sexe-row"
              >
                <div class="sexe-header">
                  <span class="sexe-dot" :style="{ '--bar-alpha': maxSexe() > 0 ? 0.12 + (s.total / maxSexe()) * 0.88 : 0.12 }" />
                  <span class="sexe-label">{{ sexeLabel(s.sexe) }}</span>
                  <span class="sexe-count">{{ s.total }}</span>
                </div>
                <div class="sexe-bar-bg">
                  <div
                    class="sexe-bar-fill"
                    :style="{
                      width: (s.total / maxSexe() * 100) + '%',
                      '--bar-alpha': maxSexe() > 0 ? 0.12 + (s.total / maxSexe()) * 0.88 : 0.12,
                    }"
                  />
                </div>
              </div>
            </div>
          </BaseCard>
        </div>
      </section>

      <section class="chart-full">
        <h3 class="section-title">Évolution des effectifs</h3>
        <BaseCard>
          <div v-if="!data.evolution_effectifs?.length" class="empty-state-sm">
            Aucune donnée d'évolution
          </div>
          <div v-else class="evolution-chart">
            <div class="evo-bars">
              <div
                v-for="e in data.evolution_effectifs"
                :key="e.mois"
                class="evo-col"
              >
                <span class="evo-value">{{ e.total }}</span>
                <div class="evo-bar-bg">
                  <div
                    class="evo-bar-fill"
                    :style="{
                      height: (e.total / maxEffectifs() * 100) + '%',
                    }"
                  />
                </div>
                <span class="evo-label">{{ e.mois }}</span>
              </div>
            </div>
          </div>
        </BaseCard>
      </section>
    </template>
  </div>
</template>

<style scoped>
.analytics-page {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.page-icon {
  color: var(--primary);
}
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
  margin: 0;
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  padding: 4rem 2rem;
  color: var(--gray-500);
}
.spinner {
  width: 32px;
  height: 32px;
  border: 3px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.section-title {
  font-size: 1rem;
  font-weight: 700;
  color: var(--gray-800);
  margin-bottom: 0.85rem;
}

.stats-section {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 1rem;
}

/* Charts grid */
.charts-section {
  display: grid;
  grid-template-columns: 1.5fr 1fr;
  gap: 1.25rem;
}
@media (max-width: 900px) {
  .charts-section {
    grid-template-columns: 1fr;
  }
}
.chart-full {
  width: 100%;
}
.empty-state-sm {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
  font-size: 0.85rem;
}

/* Department bars */
.dept-chart {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}
.dept-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.dept-label {
  width: 130px;
  font-size: 0.82rem;
  color: var(--gray-700);
  flex-shrink: 0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.dept-bar-bg {
  flex: 1;
  height: 10px;
  background: var(--gray-100);
  border-radius: var(--radius-sm);
  overflow: hidden;
}
.dept-bar-fill {
  height: 100%;
  border-radius: var(--radius-sm);
  transition: width 0.6s ease;
  min-width: 4px;
  background: rgba(var(--primary-r), var(--bar-alpha, 0.5));
}
.dept-count {
  width: 32px;
  text-align: right;
  font-weight: 700;
  font-size: 0.85rem;
  color: var(--gray-800);
}

/* Sexe chart */
.sexe-chart {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.sexe-row {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}
.sexe-header {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}
.sexe-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
  background: rgba(var(--primary-r), var(--bar-alpha, 0.5));
}
.sexe-label {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--gray-700);
  flex: 1;
}
.sexe-count {
  font-size: 0.95rem;
  font-weight: 800;
  color: var(--gray-900);
}
.sexe-bar-bg {
  height: 8px;
  background: var(--gray-100);
  border-radius: var(--radius-md);
  overflow: hidden;
}
.sexe-bar-fill {
  height: 100%;
  border-radius: var(--radius-md);
  transition: width 0.6s ease;
  background: rgba(var(--primary-r), var(--bar-alpha, 0.5));
}

/* Evolution chart */
.evolution-chart {
  padding: 0.5rem 0;
}
.evo-bars {
  display: flex;
  align-items: flex-end;
  gap: 0.5rem;
  height: 200px;
  padding: 0 0.25rem;
}
.evo-col {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.3rem;
  height: 100%;
  justify-content: flex-end;
}
.evo-value {
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--gray-700);
}
.evo-bar-bg {
  width: 100%;
  max-width: 48px;
  flex: 1;
  display: flex;
  align-items: flex-end;
  justify-content: center;
}
.evo-bar-fill {
  width: 100%;
  max-width: 48px;
  background: var(--gradient-primary);
  border-radius: var(--radius-md) 4px 0 0;
  transition: height 0.6s ease;
  min-height: 4px;
}
.evo-label {
  font-size: 0.7rem;
  color: var(--gray-500);
  white-space: nowrap;
}
</style>
