<script setup lang="ts">
import { X } from '@lucide/vue'
defineProps<{
  show: boolean
  title?: string
  size?: 'sm' | 'md' | 'lg'
}>()
defineEmits<{ close: [] }>()
</script>

<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="show" class="modal-overlay" @click.self="$emit('close')">
        <div class="modal-content" :class="size || 'md'">
          <div class="modal-header" v-if="title">
            <h3>{{ title }}</h3>
            <button class="close-btn" @click="$emit('close')"><X :size="18" /></button>
          </div>
          <div class="modal-body">
            <slot />
          </div>
          <div class="modal-footer" v-if="$slots.footer">
            <slot name="footer" />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(23, 35, 29, 0.45);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}
.modal-content {
  background: var(--background-card);
  border-radius: var(--radius-md);
  box-shadow: 4px 4px 0 rgba(23, 35, 29, 0.12);
  max-height: 85vh;
  overflow-y: auto;
  border: 1px solid var(--gray-200);
}
.modal-content.sm { width: 400px; }
.modal-content.md { width: 560px; }
.modal-content.lg { width: 720px; }
.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1.5rem;
  border-bottom: 1px solid var(--gray-900);
}
.modal-header h3 {
  font-size: 1.1rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  letter-spacing: 0.005em;
  color: var(--gray-900);
}
.close-btn {
  background: none;
  border: none;
  color: var(--gray-400);
  cursor: pointer;
  padding: 4px;
  border-radius: var(--radius-sm);
  transition: all var(--transition);
  display: flex;
  align-items: center;
  justify-content: center;
}
.close-btn:hover {
  background: var(--gray-100);
  color: var(--gray-700);
}
.modal-body {
  padding: 1.5rem;
}
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid var(--gray-200);
}
.modal-enter-active { transition: all 0.25s ease; }
.modal-leave-active { transition: all 0.2s ease; }
.modal-enter-from { opacity: 0; }
.modal-enter-from .modal-content { transform: scale(0.95) translateY(10px); }
.modal-leave-to { opacity: 0; }
.modal-leave-to .modal-content { transform: scale(0.95) translateY(10px); }
</style>
