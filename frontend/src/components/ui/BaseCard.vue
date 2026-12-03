<script setup lang="ts">
defineProps<{
  variant?: 'default' | 'primary' | 'success' | 'warning' | 'danger' | 'info' | 'warm'
}>()
</script>

<template>
  <div class="base-card" :class="variant ? `card-${variant}` : ''">
    <slot />
  </div>
</template>

<style scoped>
.base-card {
  background: var(--background-card);
  border-radius: var(--radius-sm);
  box-shadow: var(--shadow-sm);
  padding: 1.5rem;
  transition: box-shadow var(--transition);
  border: 1px solid var(--border-color);
}
.base-card:hover {
  box-shadow: var(--shadow-md);
}
.card-primary { border-left: 3px solid var(--primary); }
.card-success { border-left: 3px solid var(--success); }
.card-warning { border-left: 3px solid var(--warning); }
.card-danger { border-left: 3px solid var(--danger); }
.card-info { border-left: 3px solid var(--info); }
.card-warm { background: var(--background-warm); }
</style>
