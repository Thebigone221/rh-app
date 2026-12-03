<script setup lang="ts">
defineProps<{
  variant?: 'default' | 'success' | 'warning' | 'danger' | 'info' | 'secondary'
}>()
</script>

<template>
  <span class="base-badge" :class="variant || 'default'">
    <slot />
  </span>
</template>

<style scoped>
.base-badge {
  display: inline-flex;
  align-items: center;
  padding: 0.15rem 0.55rem;
  border-radius: 2px;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  white-space: nowrap;
}
.default { background: var(--gray-100); color: var(--gray-700); }
.success { background: var(--success-light); color: var(--success); }
.warning { background: var(--warning-light); color: var(--warning); }
.danger { background: var(--danger-light); color: var(--danger); }
.info { background: var(--info-light); color: var(--info); }
.secondary { border: 1px solid var(--gray-300); color: var(--gray-600); background: transparent; }
</style>
