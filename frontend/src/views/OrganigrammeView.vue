<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'

interface OrgNode {
  id: number
  nom: string
  responsable: { id: number; name: string; email: string; avatar_url?: string } | null
  employes: { id: number; full_name: string; poste: string; matricule: string; avatar_url?: string }[]
  effectif: number
}

const org = ref<OrgNode[]>([])
const loading = ref(true)

async function load() {
  loading.value = true
  try {
    const res = await api.get('/departements/organigramme')
    org.value = res.data
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="org-page">
    <div class="page-heading">
      <h2 class="page-title">Organigramme</h2>
      <p class="page-subtitle">{{ org.length }} département(s)</p>
    </div>

    <div v-if="loading" class="loading-state">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>

    <div v-else class="org-tree">
      <div v-for="dep in org" :key="dep.id" class="org-department">
        <div class="org-dep-header">
          <div class="org-dep-name">{{ dep.nom }}</div>
          <div class="org-dep-count">{{ dep.effectif }} employé(s)</div>
        </div>

        <div v-if="dep.responsable" class="org-responsable">
          <div class="org-avatar">
            <img v-if="dep.responsable.avatar_url" :src="dep.responsable.avatar_url" :alt="dep.responsable.name" class="org-avatar-img" />
            <span v-else>{{ dep.responsable.name.charAt(0).toUpperCase() }}</span>
          </div>
          <div>
            <div class="org-name">{{ dep.responsable.name }}</div>
            <div class="org-role">Responsable</div>
          </div>
        </div>

        <div v-if="dep.employes.length" class="org-employes">
          <div v-for="emp in dep.employes" :key="emp.id" class="org-employe">
            <div class="org-avatar sm">
              <img v-if="emp.avatar_url" :src="emp.avatar_url" :alt="emp.full_name" class="org-avatar-img" />
              <span v-else>{{ emp.full_name.charAt(0).toUpperCase() }}</span>
            </div>
            <div>
              <div class="org-name">{{ emp.full_name }}</div>
              <div class="org-role">{{ emp.poste }}</div>
            </div>
          </div>
        </div>

        <div v-else class="org-empty">Aucun employé</div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.org-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { margin-bottom: 0.5rem; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.org-tree { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 1.5rem; }
.org-department { background: var(--background-card); border-radius: var(--radius-md); padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid var(--gray-100); }
.org-dep-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 2px solid var(--gray-50); }
.org-dep-name { font-weight: 700; font-size: 1.05rem; color: var(--gray-900); }
.org-dep-count { font-size: 0.8rem; color: var(--gray-400); background: var(--gray-50); padding: 0.2rem 0.6rem; border-radius: var(--radius-md); }
.org-responsable { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem; padding: 0.75rem; background: var(--primary-surface); border-radius: var(--radius-md); border: 1px solid rgba(var(--primary-r), 0.2); }
.org-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; flex-shrink: 0; overflow: hidden; }
.org-avatar-img { width: 100%; height: 100%; object-fit: cover; }
.org-avatar.sm { width: 30px; height: 30px; font-size: 0.78rem; background: var(--gray-300); color: var(--gray-700); }
.org-name { font-weight: 600; font-size: 0.9rem; color: var(--gray-800); }
.org-role { font-size: 0.78rem; color: var(--gray-500); }
.org-employes { display: flex; flex-direction: column; gap: 0.5rem; }
.org-employe { display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; border-radius: var(--radius-md); transition: background 0.1s; }
.org-employe:hover { background: var(--gray-50); }
.org-empty { text-align: center; padding: 1.5rem; color: var(--gray-400); font-size: 0.88rem; }
</style>
