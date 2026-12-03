<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

interface Demande {
  id: number
  titre: string
  description: string | null
  statut: string
  date_signature: string | null
  commentaire: string | null
  created_at: string
  demandeur: { id: number; name: string }
  signataire: { id: number; name: string }
}

const demandes = ref<Demande[]>([])
const loading = ref(true)
const showCreate = ref(false)
const newDemande = ref({ signataire_id: null as number | null, titre: '', description: '' })
const users = ref<{ id: number; name: string }[]>([])
const saving = ref(false)
const actionLoadingId = ref<number | null>(null)
const mySignature = ref<string | null>(null)

const statutColors: Record<string, 'default' | 'success' | 'warning' | 'danger' | 'info'> = {
  en_attente: 'warning',
  signee: 'success',
  refusee: 'danger',
}

async function load() {
  loading.value = true
  try {
    const [demRes, sigRes, userRes] = await Promise.all([
      api.get('/signatures/demandes'),
      api.get('/signatures/mine'),
      api.get('/user?all=1'),
    ])
    demandes.value = demRes.data.data
    mySignature.value = sigRes.data.data?.image_data || null

    if (userRes.data?.users) {
      users.value = userRes.data.users
    } else {
      const empRes = await api.get('/employes?per_page=200')
      users.value = empRes.data.data.map((e: { user?: { id?: number }; full_name: string }) => ({ id: e.user?.id, name: e.full_name })).filter((u: { id?: number; name: string }) => u.id)
    }
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

async function createDemande() {
  if (!newDemande.value.signataire_id || !newDemande.value.titre) return
  saving.value = true
  try {
    await api.post('/signatures/demandes', newDemande.value)
    showCreate.value = false
    newDemande.value = { signataire_id: null, titre: '', description: '' }
    load()
  } catch (e) {
    console.error(e)
  } finally {
    saving.value = false
  }
}

async function signer(demande: Demande) {
  if (actionLoadingId.value === demande.id) return
  if (!confirm("Confirmer la signature ?")) return
  actionLoadingId.value = demande.id
  try {
    await api.post(`/signatures/demandes/${demande.id}/signer`)
    load()
  } catch (e) {
    alert((e as { response?: { data?: { message?: string } } }).response?.data?.message || "Erreur")
  } finally {
    actionLoadingId.value = null
  }
}

async function refuser(demande: Demande) {
  if (actionLoadingId.value === demande.id) return
  const commentaire = prompt("Motif du refus (optionnel) :")
  if (commentaire === null) return
  actionLoadingId.value = demande.id
  try {
    await api.post(`/signatures/demandes/${demande.id}/refuser`, { commentaire })
    load()
  } catch (e) {
    alert((e as { response?: { data?: { message?: string } } }).response?.data?.message || "Erreur")
  } finally {
    actionLoadingId.value = null
  }
}

onMounted(load)
</script>

<template>
  <div class="sig-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Signatures</h2>
        <p class="page-subtitle">{{ demandes.length }} demande(s)</p>
      </div>
      <BaseButton variant="primary" size="md" @click="showCreate = true" v-if="auth.hasAnyRole(['Admin', 'RH'])">
        + Nouvelle demande
      </BaseButton>
    </div>

    <BaseCard>
      <div v-if="loading" class="loading-state">
        <div class="spinner" />
        <span>Chargement...</span>
      </div>

      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Titre</th>
              <th>Demandeur</th>
              <th>Signataire</th>
              <th>Date</th>
              <th>Statut</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="d in demandes" :key="d.id">
              <td><strong>{{ d.titre }}</strong></td>
              <td>{{ d.demandeur?.name }}</td>
              <td>{{ d.signataire?.name }}</td>
              <td>{{ new Date(d.created_at).toLocaleDateString('fr-FR') }}</td>
              <td>
                <BaseBadge :variant="statutColors[d.statut] || 'default'">
                  {{ d.statut === 'en_attente' ? 'En attente' : d.statut === 'signee' ? 'Signé' : 'Refusé' }}
                </BaseBadge>
              </td>
              <td class="td-actions">
                <button v-if="d.statut === 'en_attente' && d.signataire?.id === auth.user?.id" class="btn-action btn-sign" :disabled="actionLoadingId === d.id" @click="signer(d)">{{ actionLoadingId === d.id ? '...' : 'Signer' }}</button>
                <button v-if="d.statut === 'en_attente' && d.signataire?.id === auth.user?.id" class="btn-action btn-reject" :disabled="actionLoadingId === d.id" @click="refuser(d)">{{ actionLoadingId === d.id ? '...' : 'Refuser' }}</button>
              </td>
            </tr>
            <tr v-if="demandes.length === 0">
              <td colspan="6" class="empty-row">Aucune demande de signature</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <div v-if="showCreate" class="modal-overlay" @click.self="showCreate = false">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Nouvelle demande de signature</h3>
          <button class="modal-close" @click="showCreate = false">&times;</button>
        </div>
        <div class="modal-body">
          <div class="modal-field">
            <label>Signataire *</label>
            <select v-model="newDemande.signataire_id">
              <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
            </select>
          </div>
          <div class="modal-field">
            <label>Titre *</label>
            <input v-model="newDemande.titre" type="text" />
          </div>
          <div class="modal-field">
            <label>Description</label>
            <textarea v-model="newDemande.description" rows="2"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn-cancel" @click="showCreate = false">Annuler</button>
          <button class="btn-generate" @click="createDemande" :disabled="saving || !newDemande.titre || !newDemande.signataire_id">
            {{ saving ? 'Envoi...' : 'Envoyer' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.sig-page { display: flex; flex-direction: column; gap: 1rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.page-subtitle { font-size: 0.9rem; color: var(--gray-500); margin-top: 0.25rem; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.table-wrapper { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
thead th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--gray-500); border-bottom: 2px solid var(--gray-100); white-space: nowrap; }
tbody td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--gray-50); color: var(--gray-800); }
tbody tr:hover { background: var(--gray-50); }
.empty-row { text-align: center; padding: 2rem; color: var(--gray-400); }
.th-actions { width: 140px; }
.td-actions { display: flex; gap: 0.4rem; }
.btn-action { padding: 0.3rem 0.7rem; border-radius: var(--radius-sm); font-size: 0.78rem; cursor: pointer; border: 1px solid; font-family: inherit; background: var(--background-card); }
.btn-sign { color: var(--success); border-color: var(--success); }
.btn-sign:hover { background: var(--success); color: white; }
.btn-reject { color: var(--danger); border-color: var(--danger); }
.btn-reject:hover { background: var(--danger); color: white; }
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal-content { background: var(--background-card); border-radius: var(--radius-md); width: 90%; max-width: 440px; box-shadow: 0 8px 30px rgba(0,0,0,0.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-light); }
.modal-header h3 { margin: 0; font-size: 1.05rem; color: var(--text-primary); }
.modal-close { background: none; border: none; font-size: 1.5rem; cursor: pointer; color: var(--text-muted); padding: 0 4px; }
.modal-body { padding: 1.25rem 1.5rem; }
.modal-field { margin-bottom: 1rem; }
.modal-field label { display: block; font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 0.3rem; font-weight: 500; }
.modal-field input, .modal-field select, .modal-field textarea { width: 100%; padding: 0.6rem 0.75rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; box-sizing: border-box; font-family: inherit; background: var(--surface-input); color: var(--text-primary); }
.modal-field textarea { resize: vertical; }
.modal-footer { display: flex; justify-content: flex-end; gap: 0.75rem; padding: 1rem 1.5rem; border-top: 1px solid var(--border-light); }
.btn-cancel { padding: 0.5rem 1rem; border: 1px solid var(--border-color); background: var(--background-card); border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; color: var(--text-secondary); font-family: inherit; }
.btn-generate { padding: 0.5rem 1.25rem; background: var(--text-primary); color: white; border: none; border-radius: var(--radius-md); cursor: pointer; font-size: 0.9rem; font-family: inherit; }
.btn-generate:disabled { opacity: 0.6; cursor: not-allowed; }
</style>
