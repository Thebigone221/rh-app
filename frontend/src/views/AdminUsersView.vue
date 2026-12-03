<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseStatCard from '@/components/ui/BaseStatCard.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { Users, UserCheck, UserX, Plus, Search, Trash2, Shield } from '@lucide/vue'

interface User {
  id: number
  nom: string
  email: string
  role: string
  statut: string
  is_protected?: boolean
  avatar_url?: string
}

const loading = ref(true)
const searchQuery = ref('')
const showNewUserModal = ref(false)
const users = ref<User[]>([])
const saving = ref(false)

const newUser = ref<{ nom: string; email: string; role: string; password?: string }>({
  nom: '',
  email: '',
  role: 'Employe',
  password: '',
})

const showPasswordResult = ref(false)
const createdUserInfo = ref({ email: '', password: '' })
const showResetPwdModal = ref(false)
const resetPwdInfo = ref({ email: '', password: '' })

const totalUsers = computed(() => users.value.length)
const activeUsers = computed(() => users.value.filter(u => u.statut === 'Actif').length)
const inactiveUsers = computed(() => users.value.filter(u => u.statut === 'Inactif').length)

const filteredUsers = computed(() => {
  const q = searchQuery.value.toLowerCase()
  if (!q) return users.value
  return users.value.filter(
    u => u.nom.toLowerCase().includes(q) || u.email.toLowerCase().includes(q)
  )
})

async function loadUsers() {
  loading.value = true
  try {
    const res = await api.get('/admin/users')
    users.value = res.data.data ?? res.data ?? []
  } catch {
    users.value = []
  } finally {
    loading.value = false
  }
}

async function addUser() {
  if (!newUser.value.nom || !newUser.value.email) {
    alert('Veuillez remplir tous les champs')
    return
  }
  saving.value = true
  try {
    const body: Record<string, string> = { nom: newUser.value.nom, email: newUser.value.email, role: newUser.value.role }
    if (newUser.value.password) body.password = newUser.value.password
    const res = await api.post('/admin/users', body)
    users.value.push({
      id: res.data.data.id,
      nom: res.data.data.nom,
      email: res.data.data.email,
      role: res.data.data.role,
      statut: 'Actif',
    })
    createdUserInfo.value = { email: res.data.data.email, password: res.data.data.password }
    showPasswordResult.value = true
  } catch (e: unknown) {
    const err = e as { response?: { data?: { message?: string } } }
    alert(err.response?.data?.message || 'Erreur lors de la création')
  } finally {
    saving.value = false
  }
}

function resetForm() {
  newUser.value = { nom: '', email: '', role: 'Employe', password: '' }
  showPasswordResult.value = false
  createdUserInfo.value = { email: '', password: '' }
  showNewUserModal.value = false
}

function generatePassword() {
  const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789@#$!'
  let pwd = ''
  for (let i = 0; i < 14; i++) {
    pwd += chars.charAt(Math.floor(Math.random() * chars.length))
  }
  newUser.value.password = pwd
}

async function toggleStatut(user: User) {
  try {
    const res = await api.put(`/admin/users/${user.id}/toggle-status`)
    user.statut = res.data.data.statut
  } catch {
    alert('Erreur lors du changement de statut')
  }
}

async function deleteUser(id: number) {
  if (!confirm('Supprimer cet utilisateur ?')) return
  try {
    await api.delete(`/admin/users/${id}`)
    users.value = users.value.filter(u => u.id !== id)
  } catch {
    alert('Erreur lors de la suppression')
  }
}

async function resetUserPassword(user: User) {
  try {
    const res = await api.post(`/admin/users/${user.id}/reset-password`)
    resetPwdInfo.value = { email: user.email, password: res.data.data.password }
    showResetPwdModal.value = true
  } catch {
    alert("Erreur lors de la réinitialisation du mot de passe")
  }
}

const roleVariants: Record<string, 'danger' | 'warning' | 'info' | 'default'> = {
  Admin: 'danger', RH: 'warning', Manager: 'info', Employe: 'default',
}

function getRoleVariant(role: string): 'danger' | 'warning' | 'info' | 'default' {
  return roleVariants[role] || 'default'
}

onMounted(loadUsers)
</script>

<template>
  <div class="admin-users-page">
    <header class="page-header">
      <div class="header-left">
        <div class="title-row">
          <Users :size="28" class="header-icon" />
          <h1>Gestion utilisateurs</h1>
        </div>
        <p class="subtitle">Administration des comptes</p>
      </div>
      <BaseButton variant="primary" @click="showNewUserModal = true">
        <Plus :size="16" />
        Nouvel utilisateur
      </BaseButton>
    </header>

    <div class="stats-row">
      <BaseStatCard title="Total utilisateurs" :value="totalUsers" icon="users" variant="primary" />
      <BaseStatCard title="Actifs" :value="activeUsers" icon="check-circle" variant="success" />
      <BaseStatCard title="Inactifs" :value="inactiveUsers" icon="user-x" variant="info" />
    </div>

    <BaseCard class="content-card">
      <div class="toolbar">
        <div class="search-box">
          <Search :size="16" class="search-icon" />
          <input v-model="searchQuery" type="text" placeholder="Rechercher un utilisateur…" class="search-input" />
        </div>
      </div>

      <div v-if="loading" class="loading-state">
        <div class="spinner" /><span>Chargement...</span>
      </div>

      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Utilisateur</th>
              <th>Email</th>
              <th>Rôle</th>
              <th>Statut</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in filteredUsers" :key="user.id">
              <td class="cell-user">
                  <div class="user-cell">
                    <div class="avatar-sm">
                      <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.nom" class="avatar-sm-img" />
                      <span v-else>{{ user.nom.charAt(0) }}</span>
                    </div>
                    {{ user.nom }}
                  <span v-if="user.is_protected" class="protected-badge" title="Admin protégé">🔒</span>
                </div>
              </td>
              <td>{{ user.email }}</td>
              <td>
                <BaseBadge :variant="getRoleVariant(user.role)">
                  <Shield :size="12" />
                  {{ user.role }}
                </BaseBadge>
              </td>
              <td>
                <BaseBadge :variant="user.statut === 'Actif' ? 'success' : 'default'">
                  {{ user.statut }}
                </BaseBadge>
              </td>
              <td class="cell-actions">
                <button class="icon-btn reset-btn" :disabled="user.is_protected" :title="user.is_protected ? 'Admin protégé' : 'Réinitialiser le mot de passe'" @click="resetUserPassword(user)">
                  <Shield :size="14" />
                </button>
                <button
                  :class="['toggle-btn', user.statut === 'Actif' ? 'active-toggle' : 'inactive-toggle']"
                  :disabled="user.is_protected"
                  :title="user.is_protected ? 'Admin protégé' : (user.statut === 'Actif' ? 'Désactiver' : 'Activer')"
                  @click="toggleStatut(user)"
                >
                  <UserCheck v-if="user.statut === 'Actif'" :size="14" />
                  <UserX v-else :size="14" />
                  {{ user.statut === 'Actif' ? 'Désactiver' : 'Activer' }}
                </button>
                <button class="icon-btn delete-btn" :disabled="user.is_protected" :title="user.is_protected ? 'Admin protégé' : 'Supprimer'" @click="deleteUser(user.id)">
                  <Trash2 :size="15" />
                </button>
              </td>
            </tr>
            <tr v-if="filteredUsers.length === 0">
              <td colspan="5" class="empty-state">Aucun utilisateur trouvé</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <Teleport to="body">
      <div v-if="showNewUserModal" class="modal-overlay" @click.self="resetForm">
        <div class="modal">
          <template v-if="!showPasswordResult">
            <div class="modal-header">
              <h3>Nouvel utilisateur</h3>
              <button class="close-btn" @click="resetForm">✕</button>
            </div>
            <form class="modal-form" @submit.prevent="addUser">
              <BaseInput v-model="newUser.nom" label="Nom complet" placeholder="Nom et prénom" />
              <BaseInput v-model="newUser.email" label="Email" type="email" placeholder="email@entreprise.com" />
              <div class="form-group">
                <label class="form-label">Rôle</label>
                <select v-model="newUser.role" class="select">
                  <option value="Admin">Admin</option>
                  <option value="RH">RH</option>
                  <option value="Manager">Manager</option>
                  <option value="Employe">Employé</option>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Mot de passe <span class="label-hint">(optionnel - généré automatiquement si vide)</span></label>
                <div class="pwd-row">
                  <input v-model="newUser.password" type="text" class="select" placeholder="Laisser vide pour générer" />
                  <button type="button" class="gen-btn" @click="generatePassword" title="Générer un mot de passe">Générer</button>
                </div>
              </div>
              <div class="modal-actions">
                <BaseButton variant="outline" type="button" @click="resetForm">Annuler</BaseButton>
                <BaseButton variant="primary" type="submit" :disabled="saving">
                  <Plus :size="16" />
                  {{ saving ? 'Création...' : 'Créer' }}
                </BaseButton>
              </div>
            </form>
          </template>
          <template v-else>
            <div class="modal-header">
              <h3>Compte créé</h3>
              <button class="close-btn" @click="resetForm">✕</button>
            </div>
            <div class="password-result">
              <div class="result-icon">✓</div>
              <p class="result-msg">L'utilisateur a été créé avec succès.</p>
              <div class="result-detail">
                <div class="result-field"><span class="result-label">Email</span><span class="result-value">{{ createdUserInfo.email }}</span></div>
                <div class="result-field"><span class="result-label">Mot de passe</span><code class="result-pwd">{{ createdUserInfo.password }}</code></div>
              </div>
              <p class="result-warn">Copiez ces informations. Le mot de passe ne sera plus affiché.</p>
            </div>
            <div class="modal-actions" style="justify-content:center; padding-top:0">
              <BaseButton variant="primary" @click="resetForm">Fermer</BaseButton>
            </div>
          </template>
        </div>
      </div>
    </Teleport>

    <Teleport to="body">
      <div v-if="showResetPwdModal" class="modal-overlay" @click.self="showResetPwdModal = false">
        <div class="modal">
          <div class="modal-header">
            <h3>Mot de passe réinitialisé</h3>
            <button class="close-btn" @click="showResetPwdModal = false">✕</button>
          </div>
          <div class="password-result">
            <div class="result-icon">↻</div>
            <p class="result-msg">Nouveau mot de passe pour <strong>{{ resetPwdInfo.email }}</strong></p>
            <div class="result-detail">
              <div class="result-field">
                <span class="result-label">Nouveau mot de passe</span>
                <code class="result-pwd">{{ resetPwdInfo.password }}</code>
              </div>
            </div>
            <p class="result-warn">Copiez-le maintenant. Il ne sera plus affiché.</p>
          </div>
          <div class="modal-actions" style="justify-content:center">
            <BaseButton variant="primary" @click="showResetPwdModal = false">Fermer</BaseButton>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.admin-users-page {
  max-width: 1000px;
  margin: 0 auto;
  padding: 32px 24px;
  background: var(--background);
  min-height: 100vh;
  font-family: "Bricolage Grotesque", sans-serif;
}
.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 28px;
}
.title-row { display: flex; align-items: center; gap: 12px; }
.header-icon { color: var(--primary); }
h1 { font-family: "Bricolage Grotesque", sans-serif; font-size: 28px; color: var(--text-primary); margin: 0; }
.subtitle { font-size: 14px; color: var(--text-secondary); margin: 4px 0 0 40px; }
.stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
.content-card { padding: 24px 28px; }
.toolbar { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
.search-box { position: relative; flex: 1; max-width: 360px; }
.search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--gray-400); }
.search-input { width: 100%; padding: 10px 14px 10px 38px; border: 1px solid var(--gray-300); border-radius: var(--radius-md); font-family: "Bricolage Grotesque", sans-serif; font-size: 14px; color: var(--gray-900); outline: none; transition: border-color 0.2s; background: var(--surface-input); box-sizing: border-box; }
.search-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.table-wrapper { overflow-x: auto; }
.loading-state { display: flex; align-items: center; justify-content: center; gap: 0.75rem; padding: 3rem; color: var(--gray-500); }
.spinner { width: 24px; height: 24px; border: 2px solid var(--gray-200); border-top-color: var(--primary); border-radius: 50%; animation: spin 0.6s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.data-table { width: 100%; border-collapse: collapse; }
.data-table th { text-align: left; font-size: 12px; font-weight: 600; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.5px; padding: 10px 16px; border-bottom: 2px solid var(--gray-100); }
.th-actions { text-align: right; }
.data-table td { padding: 14px 16px; font-size: 14px; color: var(--gray-700); border-bottom: 1px solid var(--gray-50); }
.data-table tbody tr:hover { background: var(--surface-hover); }
.cell-user { font-weight: 600; color: var(--text-primary); }
.user-cell { display: flex; align-items: center; gap: 10px; }
.protected-badge { font-size: 14px; opacity: 0.7; }
.avatar-sm { width: 32px; height: 32px; border-radius: 50%; background: var(--primary); color: white; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; overflow: hidden; }
.avatar-sm-img { width: 100%; height: 100%; object-fit: cover; }
.cell-actions { text-align: right; white-space: nowrap; }
.toggle-btn { display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border: none; border-radius: var(--radius-md); font-family: "Bricolage Grotesque", sans-serif; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; }
.toggle-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.active-toggle { background: var(--danger-light); color: var(--danger); }
.active-toggle:hover { background: var(--danger); color: white; }
.inactive-toggle { background: var(--success-light); color: var(--success); }
.inactive-toggle:hover { background: var(--success); color: white; }
.icon-btn { background: none; border: none; padding: 6px; border-radius: var(--radius-md); cursor: pointer; color: var(--text-muted); display: inline-flex; align-items: center; transition: all 0.2s; margin-left: 6px; }
.icon-btn:disabled { opacity: 0.3; cursor: not-allowed; }
.icon-btn:disabled:hover { background: none; color: var(--text-muted); }
.icon-btn:hover { background: var(--danger-light); color: var(--danger); }
.reset-btn { color: var(--text-muted); }
.reset-btn:hover { background: var(--warning-light); color: var(--warning); }
.empty-state { text-align: center; padding: 40px 16px !important; color: var(--text-muted); font-style: italic; }
.modal-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; z-index: 1000; }
.modal { background: var(--background-card); border-radius: var(--radius-md); padding: 32px; width: 100%; max-width: 460px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15); }
.modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
.modal-header h3 { font-family: "Bricolage Grotesque", sans-serif; font-size: 20px; color: var(--text-primary); margin: 0; }
.close-btn { background: none; border: none; font-size: 18px; color: var(--text-muted); cursor: pointer; padding: 4px 8px; border-radius: var(--radius-md); }
.close-btn:hover { background: var(--gray-100); color: var(--gray-700); }
.modal-form { display: flex; flex-direction: column; gap: 18px; }
.form-group { display: flex; flex-direction: column; gap: 6px; }
.form-label { font-size: 13px; font-weight: 600; color: var(--text-secondary); }
.select { padding: 10px 14px; border: 1px solid var(--gray-300); border-radius: var(--radius-md); font-family: "Bricolage Grotesque", sans-serif; font-size: 14px; color: var(--gray-900); background: var(--surface-input); outline: none; cursor: pointer; }
.select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.1); }
.modal-actions { display: flex; justify-content: flex-end; gap: 10px; padding-top: 8px; }
.label-hint { font-weight: 400; color: var(--text-muted); font-size: 12px; }
.pwd-row { display: flex; gap: 8px; }
.pwd-row .select { flex: 1; }
.gen-btn { padding: 10px 16px; background: var(--gray-100); border: 1px solid var(--gray-300); border-radius: var(--radius-md); font-family: "Bricolage Grotesque", sans-serif; font-size: 13px; font-weight: 600; color: var(--gray-700); cursor: pointer; white-space: nowrap; transition: all 0.2s; }
.gen-btn:hover { background: var(--gray-200); border-color: var(--gray-400); }
.password-result { text-align: center; padding: 16px 0; }
.result-icon { width: 48px; height: 48px; border-radius: 50%; background: var(--success-light); color: var(--success); display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 22px; font-weight: 700; }
.result-msg { font-size: 15px; color: var(--text-primary); margin: 0 0 20px; }
.result-detail { background: var(--gray-50); border-radius: var(--radius-md); padding: 16px 20px; text-align: left; display: flex; flex-direction: column; gap: 10px; margin-bottom: 16px; }
.result-field { display: flex; justify-content: space-between; align-items: center; }
.result-label { font-size: 13px; font-weight: 600; color: var(--text-secondary); }
.result-value { font-size: 14px; color: var(--text-primary); }
.result-pwd { font-size: 15px; font-weight: 700; color: var(--primary); background: var(--danger-light); padding: 4px 12px; border-radius: var(--radius-md); font-family: 'JetBrains Mono', monospace; letter-spacing: 0.5px; }
.result-warn { font-size: 12px; color: var(--danger); margin: 0; }
</style>
