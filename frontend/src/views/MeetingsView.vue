<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { Video, Plus, Pencil, Trash2, X, Check, MapPin, Clock } from '@lucide/vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

interface Meeting {
  id: number
  titre: string
  description: string | null
  date: string
  heure: string | null
  lieu: string | null
  statut: string
}

const auth = useAuthStore()
const meetings = ref<Meeting[]>([])
const loading = ref(false)
const showModal = ref(false)
const editing = ref<Meeting | null>(null)
const errorMsg = ref('')
const form = ref({ titre: '', description: '', date: '', heure: '', lieu: '', statut: 'planifiee' })

async function fetchMeetings() {
  loading.value = true
  try {
    const res = await api.get('/meetings')
    meetings.value = res.data.data ?? []
  } catch { meetings.value = [] }
  finally { loading.value = false }
}

function openCreate() {
  editing.value = null
  form.value = { titre: '', description: '', date: '', heure: '', lieu: '', statut: 'planifiee' }
  showModal.value = true
}

function openEdit(m: Meeting) {
  editing.value = m
  form.value = {
    titre: m.titre,
    description: m.description || '',
    date: m.date,
    heure: m.heure || '',
    lieu: m.lieu || '',
    statut: m.statut,
  }
  showModal.value = true
}

async function save() {
  errorMsg.value = ''
  if (!form.value.titre || !form.value.date) {
    errorMsg.value = 'Le titre et la date sont requis.'
    return
  }
  try {
    const payload = {
      ...form.value,
      heure: form.value.heure || null,
      description: form.value.description || null,
      lieu: form.value.lieu || null,
    }
    if (editing.value) {
      await api.put(`/meetings/${editing.value.id}`, payload)
    } else {
      await api.post('/meetings', payload)
    }
    showModal.value = false
    await fetchMeetings()
  } catch (err: unknown) {
    const e = err as ApiError & { message?: string }
    errorMsg.value = e?.response?.data?.message || e?.message || 'Erreur lors de la création.'
  }
}

async function remove(m: Meeting) {
  if (!confirm(`Supprimer "${m.titre}" ?`)) return
  try {
    await api.delete(`/meetings/${m.id}`)
    await fetchMeetings()
  } catch (err) {
    console.error('Erreur:', err)
  }
}

const canManage = computed(() => auth.hasAnyRole(['Admin', 'RH']))

onMounted(fetchMeetings)
</script>

<template>
  <div class="meetings-page">
    <div class="page-header">
      <div class="header-left">
        <Video :size="24" />
        <h1>Réunions</h1>
      </div>
      <button v-if="canManage" class="btn-primary" @click="openCreate">
        <Plus :size="16" /> Nouvelle réunion
      </button>
    </div>

    <div v-if="loading" class="loading">Chargement...</div>
    <div v-else-if="meetings.length === 0" class="empty">
      <Video :size="48" class="empty-icon" />
      <p>Aucune réunion planifiée</p>
    </div>
    <div v-else class="meetings-list">
      <div v-for="m in meetings" :key="m.id" class="meeting-card">
        <div class="meeting-date-box">
          <span class="meeting-date-day">{{ new Date(m.date + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric' }) }}</span>
          <span class="meeting-date-month">{{ new Date(m.date + 'T00:00:00').toLocaleDateString('fr-FR', { month: 'short' }) }}</span>
        </div>
        <div class="meeting-body">
          <div class="meeting-title">{{ m.titre }}</div>
          <div class="meeting-meta">
            <span v-if="m.heure"><Clock :size="12" /> {{ m.heure?.slice(0, 5) }}</span>
            <span v-if="m.lieu"><MapPin :size="12" /> {{ m.lieu }}</span>
            <span class="statut-tag" :class="m.statut">{{ m.statut }}</span>
          </div>
          <div v-if="m.description" class="meeting-desc">{{ m.description }}</div>
        </div>
        <div v-if="canManage" class="meeting-actions">
          <button class="action-btn" @click="openEdit(m)" title="Modifier"><Pencil :size="14" /></button>
          <button class="action-btn danger" @click="remove(m)" title="Supprimer"><Trash2 :size="14" /></button>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
        <div class="modal-card">
          <div class="modal-header">
            <h3>{{ editing ? 'Modifier' : 'Nouvelle' }} réunion</h3>
            <button class="modal-close" @click="showModal = false"><X :size="16" /></button>
          </div>
          <div class="modal-body">
            <p v-if="errorMsg" class="form-error">{{ errorMsg }}</p>
            <label>
              Titre
              <input v-model="form.titre" placeholder="Titre de la réunion" />
            </label>
            <label>
              Description
              <textarea v-model="form.description" placeholder="Description (optionnelle)" rows="3"></textarea>
            </label>
            <div class="form-row">
              <label>
                Date
                <input v-model="form.date" type="date" />
              </label>
              <label>
                Heure
                <input v-model="form.heure" type="time" />
              </label>
            </div>
            <label>
              Lieu
              <input v-model="form.lieu" placeholder="Salle, visio, ..." />
            </label>
            <label v-if="editing">
              Statut
              <select v-model="form.statut">
                <option value="planifiee">Planifiée</option>
                <option value="terminee">Terminée</option>
                <option value="annulee">Annulée</option>
              </select>
            </label>
            <div class="modal-footer">
              <button class="btn-cancel" @click="showModal = false">Annuler</button>
              <button class="btn-save" @click="save"><Check :size="14" /> {{ editing ? 'Enregistrer' : 'Créer' }}</button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.meetings-page {
  max-width: 800px;
  margin: 0 auto;
}
.page-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.5rem;
}
.header-left {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}
.header-left h1 {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
  margin: 0;
}
.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: var(--primary);
  color: white;
  border: none;
  padding: 0.5rem 1rem;
  border-radius: var(--radius-sm);
  font-size: 0.85rem;
  cursor: pointer;
  font-weight: 500;
  font-family: inherit;
}
.btn-primary:hover { opacity: 0.9; }
.loading, .empty {
  text-align: center;
  padding: 3rem;
  color: var(--gray-500);
}
.empty-icon { color: var(--gray-300); margin-bottom: 1rem; }
.empty p { font-size: 0.95rem; }

.meetings-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}
.meeting-card {
  display: flex;
  gap: 1rem;
  padding: 1rem 1.25rem;
  background: var(--background-card);
  border-radius: var(--radius-md);
  border: 1px solid var(--gray-200);
  transition: all var(--transition);
}
.meeting-card:hover {
  border-color: var(--secondary);
  box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}
.meeting-date-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: var(--radius-md);
  background: var(--gray-100);
  flex-shrink: 0;
}
.meeting-date-day {
  font-size: 1.1rem;
  font-weight: 700;
  color: var(--gray-900);
  line-height: 1.1;
}
.meeting-date-month {
  font-size: 0.65rem;
  font-weight: 600;
  color: var(--gray-500);
  text-transform: uppercase;
}
.meeting-body { flex: 1; min-width: 0; }
.meeting-title {
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--gray-900);
  margin-bottom: 4px;
}
.meeting-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.75rem;
  font-size: 0.78rem;
  color: var(--gray-500);
  margin-bottom: 4px;
  align-items: center;
}
.meeting-meta span { display: inline-flex; align-items: center; gap: 3px; }
.statut-tag {
  display: inline-block;
  padding: 0.1rem 0.5rem;
  border-radius: var(--radius-md);
  font-size: 0.7rem;
  font-weight: 500;
  background: var(--gray-100);
  color: var(--gray-600);
}
.statut-tag.planifiee { background: var(--info-light); color: var(--info); }
.statut-tag.terminee { background: var(--success-light); color: var(--success); }
.statut-tag.annulee { background: var(--danger-light); color: var(--danger); }
.meeting-desc {
  font-size: 0.8rem;
  color: var(--gray-500);
  margin-top: 2px;
}
.meeting-actions {
  display: flex;
  flex-direction: column;
  gap: 4px;
  flex-shrink: 0;
}
.action-btn {
  width: 28px; height: 28px;
  display: flex; align-items: center; justify-content: center;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  color: var(--gray-500);
  cursor: pointer;
  transition: all 0.15s;
}
.action-btn:hover { border-color: var(--secondary); color: var(--secondary); }
.action-btn.danger:hover { border-color: var(--danger); color: var(--danger); }

/* Modal */
.modal-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.35);
  display: flex; align-items: center; justify-content: center;
  z-index: 1000;
}
.modal-card {
  background: var(--background-card);
  border-radius: var(--radius-md);
  width: 480px;
  max-width: 90vw;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 8px 32px rgba(0,0,0,0.15);
}
.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--gray-100);
}
.modal-header h3 { margin: 0; font-size: 1rem; font-weight: 600; }
.modal-close { background: none; border: none; color: var(--gray-400); cursor: pointer; }
.modal-close:hover { color: var(--gray-600); }
.modal-body { padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem; }
.form-error { color: var(--danger); font-size: 0.8rem; margin: 0; padding: 0.5rem; background: var(--danger-light); border-radius: var(--radius-md); }
.modal-body label { display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.8rem; font-weight: 500; color: var(--gray-700); }
.modal-body input, .modal-body textarea, .modal-body select {
  padding: 0.5rem 0.75rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  font-size: 0.85rem;
  font-family: inherit;
  color: var(--gray-900);
  transition: border-color 0.15s;
}
.modal-body input:focus, .modal-body textarea:focus, .modal-body select:focus {
  outline: none;
  border-color: var(--secondary);
}
.form-row { display: flex; gap: 1rem; }
.form-row label { flex: 1; }
.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 0.5rem;
  padding-top: 0.5rem;
}
.btn-cancel {
  padding: 0.4rem 0.9rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md);
  background: var(--background-card);
  font-size: 0.8rem;
  font-weight: 500;
  color: var(--gray-600);
  cursor: pointer;
  font-family: inherit;
}
.btn-save {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.4rem 0.9rem;
  border: none;
  border-radius: var(--radius-md);
  background: var(--primary);
  font-size: 0.8rem;
  font-weight: 500;
  color: white;
  cursor: pointer;
  font-family: inherit;
}
.btn-save:hover { opacity: 0.9; }
</style>
