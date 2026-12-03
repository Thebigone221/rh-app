<script setup lang="ts">
import { useAuthStore } from '@/stores/auth'
import AppLayout from '@/components/layout/AppLayout.vue'

const auth = useAuthStore()
</script>

<template>
  <div v-if="!auth.initialized" class="app-loading">
    <div class="loader"></div>
  </div>
  <AppLayout v-else />
</template>

<style>
@import '@/assets/main.css';

.app-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  background: var(--background);
}
.loader {
  width: 36px; height: 36px;
  border: 3px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: app-spin 0.6s linear infinite;
}
@keyframes app-spin { to { transform: rotate(360deg); } }
</style>
