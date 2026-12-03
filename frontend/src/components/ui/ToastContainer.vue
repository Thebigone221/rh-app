<script setup lang="ts">
import { useToast } from '@/stores/toast'
import { X } from '@lucide/vue'

const { toasts, dismiss } = useToast()
</script>

<template>
  <Teleport to="body">
    <div class="toast-container">
      <TransitionGroup name="toast">
        <div
          v-for="t in toasts"
          :key="t.id"
          class="toast"
          :class="'toast--' + t.type"
        >
          <span class="toast-msg">{{ t.message }}</span>
          <button class="toast-close" @click="dismiss(t.id)">
            <X :size="14" />
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-container {
  position: fixed;
  bottom: 24px;
  right: 24px;
  z-index: 99999;
  display: flex;
  flex-direction: column;
  gap: 8px;
  pointer-events: none;
}

.toast {
  pointer-events: auto;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: var(--radius-sm);
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
  color: var(--gray-900);
  border: 1px solid var(--filet, var(--gray-300));
  border-left-width: 4px;
  box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.08);
  max-width: 380px;
}
.toast--error {
  background: var(--danger-light);
  color: var(--danger);
  border-left-color: var(--danger);
}
.toast--success {
  background: var(--success-light);
  color: var(--success);
  border-left-color: var(--success);
}
.toast--info {
  background: var(--info-light);
  color: var(--info);
  border-left-color: var(--info);
}

.toast-msg {
  flex: 1;
}

.toast-close {
  background: none;
  border: none;
  color: rgba(255, 255, 255, 0.8);
  cursor: pointer;
  padding: 2px;
  flex-shrink: 0;
  border-radius: 2px;
}
.toast-close:hover {
  color: #fff;
}

.toast-enter-active,
.toast-leave-active {
  transition: all 0.25s ease;
}
.toast-enter-from {
  opacity: 0;
  transform: translateX(40px);
}
.toast-leave-to {
  opacity: 0;
  transform: translateX(40px);
}
</style>
