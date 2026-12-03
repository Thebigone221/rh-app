<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import { Camera, User } from '@lucide/vue'

const auth = useAuthStore()

const currentPassword = ref('')
const newPassword = ref('')
const newPasswordConfirmation = ref('')
const loading = ref(false)
const error = ref('')
const success = ref('')
const avatarFile = ref<File | null>(null)
const avatarPreview = ref<string | null>(null)
const uploading = ref(false)

onMounted(() => {
  avatarPreview.value = auth.user?.avatar_url || null
})

async function onAvatarChange(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file || !auth.user) return
  avatarFile.value = file
  avatarPreview.value = URL.createObjectURL(file)
  const formData = new FormData()
  formData.append('avatar', file)
  uploading.value = true
  try {
    const res = await api.post('/user/avatar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    if (res.data?.avatar_url) {
      auth.user.avatar = res.data.avatar
      auth.user.avatar_url = res.data.avatar_url
      avatarPreview.value = res.data.avatar_url
    }
  } catch {
    avatarPreview.value = auth.user?.avatar_url || null
  } finally {
    uploading.value = false
  }
}

async function changePassword() {
  error.value = ''
  success.value = ''
  if (newPassword.value.length < 8) {
    error.value = 'Le mot de passe doit contenir au moins 8 caractères.'
    return
  }
  if (newPassword.value !== newPasswordConfirmation.value) {
    error.value = 'Les mots de passe ne correspondent pas.'
    return
  }
  loading.value = true
  try {
    await api.put('/user/password', {
      current_password: currentPassword.value,
      password: newPassword.value,
      password_confirmation: newPasswordConfirmation.value,
    })
    success.value = 'Mot de passe modifié avec succès.'
    currentPassword.value = ''
    newPassword.value = ''
    newPasswordConfirmation.value = ''
  } catch (e) {
    error.value = (e as { response?: { data?: { message?: string } } }).response?.data?.message || 'Erreur lors du changement de mot de passe.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="profile-page">
    <div class="page-heading">
      <h2 class="page-title">Profil</h2>
    </div>

    <BaseCard>
      <div class="profile-header">
        <div class="avatar-wrapper">
          <img v-if="avatarPreview" :src="avatarPreview" alt="Avatar" class="avatar-img" />
          <div v-else class="avatar-placeholder">
            <User :size="28" />
          </div>
          <label class="avatar-edit" :class="{ uploading }">
            <Camera :size="14" />
            <input type="file" accept="image/*" class="file-input" @change="onAvatarChange" />
          </label>
        </div>
        <div class="profile-info">
          <h3>{{ auth.user?.name }}</h3>
          <p>{{ auth.user?.email }}</p>
          <span class="role-badge">{{ auth.userRoles?.[0] || 'Utilisateur' }}</span>
        </div>
      </div>
    </BaseCard>

    <BaseCard>
      <h3 class="section-title">Changer le mot de passe</h3>
      <form @submit.prevent="changePassword" class="password-form">
        <div class="field">
          <label>Mot de passe actuel</label>
          <input v-model="currentPassword" type="password" required />
        </div>
        <div class="field">
          <label>Nouveau mot de passe</label>
          <input v-model="newPassword" type="password" required minlength="8" />
        </div>
        <div class="field">
          <label>Confirmer le nouveau mot de passe</label>
          <input v-model="newPasswordConfirmation" type="password" required />
        </div>
        <p v-if="error" class="error-msg">{{ error }}</p>
        <p v-if="success" class="success-msg">{{ success }}</p>
        <BaseButton variant="primary" type="submit" :disabled="loading || !currentPassword || !newPassword">
          {{ loading ? 'Modification...' : 'Modifier le mot de passe' }}
        </BaseButton>
      </form>
    </BaseCard>
  </div>
</template>

<style scoped>
.profile-page { display: flex; flex-direction: column; gap: 1.25rem; }
.page-heading { display: flex; align-items: center; justify-content: space-between; }
.page-title { font-size: 1.5rem; font-weight: 700; color: var(--gray-900); }
.profile-header { display: flex; align-items: center; gap: 1.25rem; }

.avatar-wrapper {
  position: relative;
  width: 80px;
  height: 80px;
  flex-shrink: 0;
}
.avatar-img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid var(--gray-100);
}
.avatar-placeholder {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  background: var(--primary-surface);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
}
.avatar-edit {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  border: 2px solid white;
  transition: opacity var(--transition);
}
.avatar-edit:hover { opacity: 0.85; }
.avatar-edit.uploading { opacity: 0.5; pointer-events: none; }
.file-input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
  width: 100%;
  height: 100%;
}

.profile-info h3 { margin: 0; font-size: 1.15rem; color: var(--gray-900); }
.profile-info p { margin: 0.15rem 0; color: var(--gray-500); font-size: 0.9rem; }
.role-badge { display: inline-block; padding: 0.2rem 0.6rem; background: var(--primary-surface); color: var(--primary); border-radius: var(--radius-sm); font-size: 0.78rem; font-weight: 600; text-transform: capitalize; }
.section-title { font-size: 1.05rem; font-weight: 600; color: var(--gray-800); margin-bottom: 1rem; }
.password-form { display: flex; flex-direction: column; gap: 1rem; max-width: 400px; }
.field label { display: block; font-size: 0.82rem; color: var(--gray-600); margin-bottom: 0.3rem; font-weight: 500; }
.field input { width: 100%; padding: 0.55rem 0.7rem; border: 1px solid var(--gray-200); border-radius: var(--radius-md); font-size: 0.9rem; font-family: inherit; box-sizing: border-box; }
.field input:focus { outline: none; border-color: var(--primary); }
.error-msg { color: var(--danger); font-size: 0.85rem; }
.success-msg { color: var(--success); font-size: 0.85rem; font-weight: 500; }
</style>
