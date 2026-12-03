<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { Plus } from '@lucide/vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'

const auth = useAuthStore()
const canManage = computed(() => auth.hasAnyRole(['Admin', 'RH', 'Manager']))

interface Tache {
  id: number
  titre: string
  description: string | null
  statut: 'a_faire' | 'en_cours' | 'en_revue' | 'termine'
  priorite: 'haute' | 'moyenne' | 'basse'
  assignee_id: number | null
  date_echeance: string | null
  cree_par: number
  assignee?: { id: number; prenom: string; nom: string; avatar_url?: string } | null
  createur?: { id: number; name: string } | null
}

const showNewTask = ref(false)
const editingTask = ref<Partial<Tache> | null>(null)
const tasks = ref<Tache[]>([])
const saving = ref(false)
const processingId = ref<number | null>(null)

const columns = [
  { id: 'a_faire' as const, title: 'À faire', color: 'var(--danger)' },
  { id: 'en_cours' as const, title: 'En cours', color: 'var(--warning)' },
  { id: 'en_revue' as const, title: 'En revue', color: 'var(--info)' },
  { id: 'termine' as const, title: 'Terminé', color: 'var(--success)' },
]

const form = ref({
  titre: '',
  description: '',
  priorite: 'moyenne' as string,
  assignee_id: null as number | null,
  date_echeance: '',
})

const priorityVariantMap: Record<string, 'danger' | 'warning' | 'info' | 'default'> = {
  haute: 'danger',
  moyenne: 'warning',
  basse: 'info',
}

function priorityLabel(p: string): string {
  return { haute: 'Haute', moyenne: 'Moyenne', basse: 'Basse' }[p] || p
}

function priorityVariant(p: string): 'danger' | 'warning' | 'info' | 'default' {
  return priorityVariantMap[p] || 'default'
}

function stringToColor(str: string): string {
  const palette = ['var(--danger)', 'var(--warning)', 'var(--info)', 'var(--success)', 'var(--primary)', 'var(--primary-light)']
  let hash = 0
  for (let i = 0; i < str.length; i++) hash = str.charCodeAt(i) + ((hash << 5) - hash)
  return palette[Math.abs(hash) % palette.length]!
}

function tasksForColumn(statut: string): Tache[] {
  return tasks.value.filter(t => t.statut === statut)
}

async function loadTasks() {
  try {
    const res = await api.get('/taches')
    tasks.value = res.data ?? []
  } catch {
    tasks.value = []
  }
}

function openNewTask() {
  editingTask.value = null
  form.value = { titre: '', description: '', priorite: 'moyenne', assignee_id: null, date_echeance: '' }
  showNewTask.value = true
}

function openEdit(task: Tache) {
  editingTask.value = task
  form.value = {
    titre: task.titre,
    description: task.description ?? '',
    priorite: task.priorite,
    assignee_id: task.assignee_id,
    date_echeance: task.date_echeance ?? '',
  }
  showNewTask.value = true
}

async function saveTask() {
  if (saving.value) return
  saving.value = true
  try {
    if (editingTask.value?.id) {
      await api.put(`/taches/${editingTask.value.id}`, form.value)
    } else {
      await api.post('/taches', form.value)
    }
    showNewTask.value = false
    await loadTasks()
  } catch (e) {
    console.error('Erreur sauvegarde tâche', e)
  } finally {
    saving.value = false
  }
}

async function deleteTask(task: Tache) {
  if (processingId.value === task.id) return
  if (!confirm(`Supprimer "${task.titre}" ?`)) return
  processingId.value = task.id
  try {
    await api.delete(`/taches/${task.id}`)
    await loadTasks()
  } catch (e) {
    console.error('Erreur suppression', e)
  } finally {
    processingId.value = null
  }
}

async function changeStatut(task: Tache, newStatut: string) {
  if (processingId.value === task.id) return
  processingId.value = task.id
  try {
    await api.patch(`/taches/${task.id}/statut`, { statut: newStatut })
    await loadTasks()
  } catch (e) {
    console.error('Erreur changement statut', e)
  } finally {
    processingId.value = null
  }
}

onMounted(loadTasks)
</script>

<template>
  <div class="tasks-view">
    <header class="page-header">
      <div>
        <h1 class="page-title">Tâches</h1>
        <p class="page-subtitle">Tableau Kanban</p>
      </div>
      <BaseButton v-if="canManage" variant="primary" @click="openNewTask">
        <Plus :size="18" />
        Nouvelle tâche
      </BaseButton>
    </header>

    <div class="kanban-board">
      <div
        v-for="column in columns"
        :key="column.id"
        class="kanban-column"
      >
        <div class="column-header">
          <div class="column-title-row">
            <span class="column-dot" :style="{ background: column.color }"></span>
            <h3 class="column-title">{{ column.title }}</h3>
          </div>
          <span class="column-count">{{ tasksForColumn(column.id).length }}</span>
        </div>

        <div class="column-body">
          <BaseCard
            v-for="task in tasksForColumn(column.id)"
            :key="task.id"
            class="task-card"
            @click="canManage ? openEdit(task) : undefined"
          >
            <div class="task-card-header">
              <h4 class="task-title">{{ task.titre }}</h4>
              <BaseBadge :variant="priorityVariant(task.priorite)">
                {{ priorityLabel(task.priorite) }}
              </BaseBadge>
            </div>
            <p v-if="task.description" class="task-description">{{ task.description }}</p>
            <div class="task-card-footer">
              <div class="task-assignee">
                <div
                  v-if="task.assignee"
                  class="assignee-avatar"
                  :style="task.assignee.avatar_url ? {} : { background: stringToColor(task.assignee.prenom + ' ' + task.assignee.nom) }"
                >
                  <img v-if="task.assignee.avatar_url" :src="task.assignee.avatar_url" :alt="task.assignee.prenom + ' ' + task.assignee.nom" class="assignee-avatar-img" />
                  <span v-else>{{ (task.assignee.prenom.charAt(0) + task.assignee.nom.charAt(0)).toUpperCase() }}</span>
                </div>
                <span v-if="task.assignee" class="assignee-name">{{ task.assignee.prenom }} {{ task.assignee.nom }}</span>
                <span v-else class="assignee-name">Non assigné</span>
              </div>
              <div class="task-actions">
                <select
                  class="statut-select"
                  :value="task.statut"
                  :disabled="processingId === task.id"
                  @click.stop
                  @change.stop="changeStatut(task, ($event.target as HTMLSelectElement).value)"
                >
                  <option value="a_faire">À faire</option>
                  <option value="en_cours">En cours</option>
                  <option value="en_revue">En revue</option>
                  <option value="termine">Terminé</option>
                </select>
                <button v-if="canManage" class="delete-btn" :disabled="processingId === task.id" @click.stop="deleteTask(task)">×</button>
              </div>
            </div>
          </BaseCard>

          <div v-if="tasksForColumn(column.id).length === 0" class="empty-column">
            <p>Aucune tâche</p>
          </div>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="showNewTask" class="modal-overlay" @click.self="showNewTask = false">
        <div class="modal">
          <h2 class="modal-title">{{ editingTask?.id ? 'Modifier' : 'Nouvelle' }} tâche</h2>
          <form @submit.prevent="saveTask">
            <div class="form-group">
              <label>Titre</label>
              <input v-model="form.titre" required class="form-input" placeholder="Titre de la tâche" />
            </div>
            <div class="form-group">
              <label>Description</label>
              <textarea v-model="form.description" class="form-textarea" placeholder="Description..." rows="3"></textarea>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Priorité</label>
                <select v-model="form.priorite" class="form-select">
                  <option value="haute">Haute</option>
                  <option value="moyenne">Moyenne</option>
                  <option value="basse">Basse</option>
                </select>
              </div>
              <div class="form-group">
                <label>Date échéance</label>
                <input v-model="form.date_echeance" type="date" class="form-input" />
              </div>
            </div>
            <div class="form-actions">
              <BaseButton variant="outline" type="button" @click="showNewTask = false">Annuler</BaseButton>
              <BaseButton variant="primary" type="submit" :disabled="saving">{{ saving ? 'Enregistrement...' : (editingTask?.id ? 'Modifier' : 'Créer') }}</BaseButton>
            </div>
          </form>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.tasks-view {
  padding: 2rem;
  background: var(--background);
  min-height: 100vh;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 2rem;
}

.page-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 2rem;
  color: var(--text-primary);
  margin: 0;
}

.page-subtitle {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.95rem;
  color: var(--text-secondary);
}

.kanban-board {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;
  align-items: start;
}

.kanban-column {
  background: var(--background-card);
  border-radius: var(--radius-md);
  padding: 1.25rem;
  border: 1px solid var(--border-light);
  box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10);
}

.column-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--border-light);
}

.column-title-row {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.column-dot {
  width: 10px;
  height: 10px;
  border-radius: var(--radius-sm);
}

.column-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--gray-700);
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--text-muted);
  background: var(--gray-100);
  border-radius: var(--radius-sm);
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.column-body {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.task-card {
  border: 1px solid var(--border-light);
  padding: 1rem !important;
  cursor: pointer;
  transition: box-shadow 0.2s, transform 0.2s;
}

.task-card:hover {
  box-shadow: 3px 3px 0 rgba(23, 35, 29, 0.10);
  transform: translateY(-1px);
}

.task-card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.task-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.88rem;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0;
  line-height: 1.3;
}

.task-description {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.8rem;
  color: var(--text-secondary);
  line-height: 1.5;
}

.task-card-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
}

.task-assignee {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  min-width: 0;
}

.assignee-avatar {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  color: var(--primary-foreground);
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.65rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  overflow: hidden;
}
.assignee-avatar-img { width: 100%; height: 100%; object-fit: cover; }

.assignee-name {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.75rem;
  color: var(--gray-600);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.task-actions {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.statut-select {
  font-size: 0.7rem;
  padding: 0.2rem 0.4rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  color: var(--gray-700);
  cursor: pointer;
}

.delete-btn {
  border: none;
  background: none;
  color: var(--text-muted);
  cursor: pointer;
  padding: 0 0.25rem;
  line-height: 1;
}

.delete-btn:hover {
  color: var(--primary);
  text-align: center;
  padding: 1.5rem;
  color: var(--gray-300);
}

/* Modal */
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.modal {
  background: var(--background-card);
  border-radius: var(--radius-md);
  padding: 2rem;
  width: 90%;
  max-width: 500px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
}

.modal-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.3rem;
  color: var(--text-primary);
  margin: 0 0 1.5rem;
}

.form-group {
  margin-bottom: 1rem;
  flex: 1;
}

.form-group label {
  display: block;
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--gray-700);
}

.form-input,
.form-select,
.form-textarea {
  width: 100%;
  padding: 0.65rem 0.75rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.88rem;
  color: var(--text-primary);
  background: var(--background-card);
  box-sizing: border-box;
}

.form-input:focus,
.form-select:focus,
.form-textarea:focus {
  outline: none;
  border-color: var(--primary);
}

.form-textarea {
  resize: vertical;
}

.form-row {
  display: flex;
  gap: 1rem;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  margin-top: 1.5rem;
}

@media (max-width: 1024px) {
  .kanban-board {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .kanban-board {
    grid-template-columns: 1fr;
  }
}
</style>
