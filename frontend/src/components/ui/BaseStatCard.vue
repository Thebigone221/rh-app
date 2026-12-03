<script setup lang="ts">
import { getIcon } from '@/utils/icons'
import { computed } from 'vue'

const props = defineProps<{
  title: string
  value: string | number
  icon: string
  variant?: 'primary' | 'success' | 'warning' | 'danger' | 'info'
  display?: 'hero' | 'card'
  trend?: { value: string; up: boolean }
}>()

const iconComponent = computed(() => getIcon(props.icon))
</script>

<template>
  <div class="stat-card" :class="[variant || 'primary', display || 'card']">
    <template v-if="display === 'hero'">
      <div class="hero-icon">
        <component :is="iconComponent" v-if="iconComponent" :size="28" />
        <span v-else>{{ icon }}</span>
      </div>
      <div class="stat-body">
        <div class="stat-title">{{ title }}</div>
        <div class="stat-value">{{ value }}</div>
        <div v-if="trend" class="stat-trend" :class="{ up: trend.up, down: !trend.up }">
          {{ trend.up ? '↑' : '↓' }} {{ trend.value }}
        </div>
      </div>
    </template>
    <template v-else>
      <component :is="iconComponent" v-if="iconComponent" :size="16" class="card-icon" />
      <div class="stat-body">
        <div class="stat-title">{{ title }}</div>
        <div class="stat-value">{{ value }}</div>
        <div v-if="trend" class="stat-trend" :class="{ up: trend.up, down: !trend.up }">
          {{ trend.up ? '↑' : '↓' }} {{ trend.value }}
        </div>
      </div>
    </template>
  </div>
</template>

<style scoped>
.stat-card {
  background: var(--background-card);
  border-radius: var(--radius-sm);
  box-shadow: var(--shadow-sm);
  transition: box-shadow var(--transition), transform var(--transition);
  border: 1px solid var(--gray-200);
}
.stat-card:hover {
  box-shadow: var(--shadow-md);
  transform: translateY(-2px);
}

/* ── Hero display ── */
.stat-card.hero {
  padding: 1.75rem;
  display: flex;
  align-items: center;
  gap: 1.25rem;
  position: relative;
  overflow: hidden;
}
.stat-card.hero::before {
  content: '';
  position: absolute;
  inset: 0;
  opacity: 0.04;
  background: var(--primary);
  pointer-events: none;
}
.hero-icon {
  width: 60px;
  height: 60px;
  border-radius: var(--radius-sm);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.primary.hero .hero-icon { background: var(--primary-surface); color: var(--primary); }
.success.hero .hero-icon { background: var(--success-light); color: var(--success); }
.warning.hero .hero-icon { background: var(--warning-light); color: var(--warning); }
.danger.hero .hero-icon { background: var(--danger-light); color: var(--danger); }
.info.hero .hero-icon { background: var(--info-light); color: var(--info); }

.hero .stat-body { flex: 1; }
.hero .stat-title {
  font-size: 0.85rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  margin-bottom: 0.1rem;
}
.hero .stat-value {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-variant-numeric: tabular-nums;
  font-size: 2.4rem;
  font-weight: 600;
  line-height: 1.1;
  letter-spacing: -0.02em;
}
.primary.hero .stat-value { color: var(--primary); }
.success.hero .stat-value { color: var(--success); }
.warning.hero .stat-value { color: var(--warning); }
.danger.hero .stat-value { color: var(--danger); }
.info.hero .stat-value { color: var(--info); }

.hero .stat-trend {
  font-size: 0.82rem;
  font-weight: 600;
  margin-top: 0.35rem;
}
.hero .stat-trend.up { color: var(--success); }
.hero .stat-trend.down { color: var(--danger); }

/* ── Card display ── */
.stat-card.card {
  padding: 1rem 1.15rem;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  border-left: 3px solid;
}
.stat-card.card.primary { border-left-color: var(--primary); }
.stat-card.card.success { border-left-color: var(--success); }
.stat-card.card.warning { border-left-color: var(--warning); }
.stat-card.card.danger { border-left-color: var(--danger); }
.stat-card.card.info { border-left-color: var(--info); }

.card-icon {
  flex-shrink: 0;
  display: flex;
  align-items: center;
}
.primary.card .card-icon { color: var(--primary); }
.success.card .card-icon { color: var(--success); }
.warning.card .card-icon { color: var(--warning); }
.danger.card .card-icon { color: var(--danger); }
.info.card .card-icon { color: var(--info); }

.card .stat-body { flex: 1; min-width: 0; }
.card .stat-title {
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  margin-bottom: 0.05rem;
}
.card .stat-value {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-variant-numeric: tabular-nums;
  font-size: 1.2rem;
  font-weight: 600;
  line-height: 1.2;
  letter-spacing: -0.01em;
}
.primary.card .stat-value { color: var(--primary); }
.success.card .stat-value { color: var(--success); }
.warning.card .stat-value { color: var(--warning); }
.danger.card .stat-value { color: var(--danger); }
.info.card .stat-value { color: var(--info); }

.card .stat-trend {
  font-size: 0.7rem;
  font-weight: 600;
  margin-top: 0.15rem;
}
.card .stat-trend.up { color: var(--success); }
.card .stat-trend.down { color: var(--danger); }
</style>
