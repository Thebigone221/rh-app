<script setup lang="ts">
defineProps<{
  variant?: 'primary' | 'secondary' | 'success' | 'danger' | 'outline' | 'ghost'
  size?: 'sm' | 'md' | 'lg'
  disabled?: boolean
  loading?: boolean
}>()
</script>

<template>
  <button
    class="base-btn"
    :class="[variant || 'primary', size || 'md']"
    :disabled="disabled || loading"
  >
    <span v-if="loading" class="spinner" />
    <slot v-else />
  </button>
</template>

<style scoped>
.base-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  border: none;
  border-radius: var(--radius-sm);
  font-weight: 600;
  cursor: pointer;
  transition: all var(--transition);
  white-space: nowrap;
  font-family: "Bricolage Grotesque", sans-serif;
}
.base-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.sm { padding: 0.4rem 0.9rem; font-size: 0.8rem; }
.md { padding: 0.55rem 1.2rem; font-size: 0.85rem; }
.lg { padding: 0.75rem 1.6rem; font-size: 0.95rem; }

.primary { background: var(--gradient-primary); color: white; }
.primary:hover:not(:disabled) { background: var(--primary-dark); }

.secondary { background: var(--secondary); color: white; }
.secondary:hover:not(:disabled) { background: var(--secondary-light); }

.success { background: var(--success); color: var(--success-foreground); }
.success:hover:not(:disabled) { background: var(--primary-dark); }

.danger { background: var(--danger); color: var(--danger-foreground); }
.danger:hover:not(:disabled) { background: var(--primary-dark); }

.outline {
  background: var(--background-card);
  color: var(--gray-700);
  border: 1.5px solid var(--gray-300);
}
.outline:hover:not(:disabled) {
  background: var(--primary-surface);
  border-color: var(--primary);
  color: var(--primary);
}

.ghost {
  background: transparent;
  color: var(--gray-600);
}
.ghost:hover:not(:disabled) {
  background: var(--gray-100);
  color: var(--gray-900);
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
.outline .spinner { border-color: rgba(0,0,0,0.1); border-top-color: var(--primary); }
.ghost .spinner { border-color: rgba(0,0,0,0.1); border-top-color: var(--gray-600); }

@keyframes spin { to { transform: rotate(360deg); } }
</style>
