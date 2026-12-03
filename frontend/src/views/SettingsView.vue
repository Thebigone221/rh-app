<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useTheme } from '@/stores/theme'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import { Settings, User, Palette, Shield, Sun, Moon, Camera, Save, Eye, EyeOff } from '@lucide/vue'

const activeTab = ref('profile')
const saving = ref(false)

const tabs = [
  { id: 'profile', label: 'Mon Profil', icon: User },
  { id: 'appearance', label: 'Apparence', icon: Palette },
  { id: 'security', label: 'Sécurité', icon: Shield },
]

const profile = ref({
  nom: '',
  email: '',
  telephone: '',
})

const avatar = ref<string | null>(null)
const avatarFile = ref<File | null>(null)

const { isDark: darkMode, setTheme, activePreset, setPrimaryColor, setCustomColor, customColor, COLOR_PRESETS, CUSTOM_ID } = useTheme()

const password = ref({
  current: '',
  newPass: '',
  confirm: '',
})

const showCurrent = ref(false)
const showNew = ref(false)
const showConfirm = ref(false)

onMounted(async () => {
  try {
    const res = await api.get('/user')
    const u = res.data.data || res.data
    if (u) {
      profile.value.nom = u.name || ''
      profile.value.email = u.email || ''
      profile.value.telephone = u.telephone || ''
      avatar.value = u.avatar_url || null
    }
  } catch { /* noop */ }
})

async function saveProfile() {
  if (saving.value) return
  saving.value = true
  try {
    await api.put('/user', { name: profile.value.nom, email: profile.value.email, telephone: profile.value.telephone })
  } catch { /* noop */ } finally {
    saving.value = false
  }
}

function onAvatarChange(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return
  avatarFile.value = file
  avatar.value = URL.createObjectURL(file)
  uploadAvatar(file)
}

async function uploadAvatar(file: File) {
  const formData = new FormData()
  formData.append('avatar', file)
  try {
    const res = await api.post('/user/avatar', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    if (res.data?.avatar_url) {
      avatar.value = res.data.avatar_url
    }
  } catch { /* noop */ }
}

async function changePassword() {
  if (password.value.newPass !== password.value.confirm) return
  if (saving.value) return
  saving.value = true
  try {
    await api.put('/user/password', { current_password: password.value.current, password: password.value.newPass, password_confirmation: password.value.confirm })
    password.value = { current: '', newPass: '', confirm: '' }
  } catch {} finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="settings-page">
    <header class="page-header">
      <div class="header-text">
        <div class="title-row">
          <Settings :size="28" class="header-icon" />
          <h1>Paramètres</h1>
        </div>
        <p class="subtitle">Configuration du compte</p>
      </div>
    </header>

    <nav class="tabs">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        :class="['tab-btn', { active: activeTab === tab.id }]"
        @click="activeTab = tab.id"
      >
        <component :is="tab.icon" :size="16" />
        {{ tab.label }}
      </button>
    </nav>

    <div class="tab-content">
      <BaseCard v-if="activeTab === 'profile'" class="content-card">
        <h2 class="section-title">Mon Profil</h2>

        <div class="avatar-section">
          <div v-if="avatar" class="avatar-image">
            <img :src="avatar" alt="Avatar" />
          </div>
          <div v-else class="avatar-placeholder">
            <User :size="40" />
          </div>
          <div class="avatar-actions">
            <label class="avatar-upload-btn">
              <Camera :size="14" />
              Changer la photo
              <input type="file" accept="image/*" class="file-input-hidden" @change="onAvatarChange" />
            </label>
            <span class="avatar-hint">JPG, PNG. Max 2 Mo.</span>
          </div>
        </div>

        <form class="form-grid" @submit.prevent="saveProfile">
          <BaseInput
            v-model="profile.nom"
            label="Nom complet"
            placeholder="Votre nom"
          />
          <BaseInput
            v-model="profile.email"
            label="Email"
            placeholder="email@entreprise.com"
            readonly
          />
          <BaseInput
            v-model="profile.telephone"
            label="Téléphone"
            placeholder="+225 00 00 00 00"
          />

          <div class="form-actions">
            <BaseButton variant="primary" type="submit" :disabled="saving">
              <Save :size="16" />
              {{ saving ? 'Enregistrement...' : 'Sauvegarder' }}
            </BaseButton>
          </div>
        </form>
      </BaseCard>

      <BaseCard v-if="activeTab === 'appearance'" class="content-card">
        <h2 class="section-title">Apparence</h2>

        <div class="color-section first">
          <h3 class="color-title">Mode d'affichage</h3>
          <p class="color-desc">Choisissez entre le thème clair et le thème sombre</p>
          <div class="theme-cards">
            <button
              :class="['theme-card', { active: !darkMode }]"
              @click="setTheme(false)"
            >
              <Sun :size="22" />
              <div class="theme-card-body">
                <span class="theme-card-label">Thème clair</span>
                <span class="theme-card-desc">Interface lumineuse</span>
              </div>
              <span v-if="!darkMode" class="theme-card-check">✓</span>
            </button>
            <button
              :class="['theme-card', { active: darkMode }]"
              @click="setTheme(true)"
            >
              <Moon :size="22" />
              <div class="theme-card-body">
                <span class="theme-card-label">Thème sombre</span>
                <span class="theme-card-desc">Interface nocturne</span>
              </div>
              <span v-if="darkMode" class="theme-card-check">✓</span>
            </button>
          </div>
        </div>

        <div class="color-section">
          <h3 class="color-title">Couleur principale</h3>
          <p class="color-desc">Personnalisez la couleur dominante de l'application</p>
          <div class="color-grid">
            <button
              v-for="preset in COLOR_PRESETS"
              :key="preset.id"
              :class="['color-swatch', { active: activePreset.id === preset.id }]"
              :style="{ '--swatch': preset.colors['--primary'] }"
              :title="preset.label"
              @click="setPrimaryColor(preset.id)"
            >
              <span class="swatch-circle"></span>
              <span class="swatch-label">{{ preset.label }}</span>
              <span v-if="activePreset.id === preset.id" class="swatch-check">✓</span>
            </button>
            <div
              :class="['color-swatch', 'custom-swatch', { active: activePreset.id === CUSTOM_ID }]"
              :style="{ '--swatch': customColor }"
            >
              <span class="swatch-circle"></span>
              <span class="swatch-label">Personnalisée</span>
              <input
                type="color"
                :value="activePreset.id === CUSTOM_ID ? customColor : '#0b4a36'"
                class="color-picker-inline"
                title="Choisir une couleur"
                @input="setCustomColor(($event.target as HTMLInputElement).value)"
              />
              <span v-if="activePreset.id === CUSTOM_ID" class="swatch-check">✓</span>
            </div>
          </div>
        </div>
      </BaseCard>

      <BaseCard v-if="activeTab === 'security'" class="content-card">
        <h2 class="section-title">Changer le mot de passe</h2>

        <form class="form-grid" @submit.prevent="changePassword">
          <div class="form-group full-width">
            <label class="form-label">Mot de passe actuel</label>
            <div class="password-field">
              <input
                v-model="password.current"
                :type="showCurrent ? 'text' : 'password'"
                class="input"
                placeholder="Entrez votre mot de passe actuel"
              />
              <button
                type="button"
                class="eye-btn"
                @click="showCurrent = !showCurrent"
              >
                <EyeOff v-if="showCurrent" :size="18" />
                <Eye v-else :size="18" />
              </button>
            </div>
          </div>

          <BaseInput
            v-model="password.newPass"
            :type="showNew ? 'text' : 'password'"
            label="Nouveau mot de passe"
            placeholder="Entrez un nouveau mot de passe"
          />
          <BaseInput
            v-model="password.confirm"
            :type="showConfirm ? 'text' : 'password'"
            label="Confirmer le mot de passe"
            placeholder="Confirmez le nouveau mot de passe"
          />

          <div class="form-actions">
            <BaseButton variant="primary" type="submit" :disabled="saving">
              <Shield :size="16" />
              {{ saving ? 'Modification...' : 'Modifier le mot de passe' }}
            </BaseButton>
          </div>
        </form>
      </BaseCard>
    </div>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap');

.settings-page {
  max-width: 800px;
  margin: 0 auto;
  padding: 32px 24px;
  background: var(--background);
  min-height: 100vh;
  font-family: "Bricolage Grotesque", sans-serif;
}

.page-header {
  margin-bottom: 28px;
}

.title-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-icon {
  color: var(--primary);
}

h1 {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 28px;
  color: var(--text-primary);
  margin: 0;
}

.subtitle {
  font-size: 14px;
  color: var(--text-secondary);
  margin: 4px 0 0 40px;
}

.tabs {
  display: flex;
  gap: 4px;
  border-bottom: 2px solid var(--gray-200);
  margin-bottom: 24px;
}

.tab-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  border: none;
  background: transparent;
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 14px;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
  border-bottom: 2px solid transparent;
  margin-bottom: -2px;
  transition: all 0.2s ease;
}

.tab-btn:hover {
  color: var(--primary);
}

.tab-btn.active {
  color: var(--primary);
  border-bottom-color: var(--primary);
  font-weight: 600;
}

.content-card {
  padding: 32px;
}

.section-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 20px;
  color: var(--text-primary);
  margin: 0 0 24px 0;
}

.avatar-section {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 28px;
  padding-bottom: 24px;
  border-bottom: 1px solid var(--border-light);
}

.avatar-placeholder {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: var(--gray-100);
  display: flex;
  align-items: center;
  justify-content: center;
  color: var(--text-muted);
  flex-shrink: 0;
}

.avatar-image {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  overflow: hidden;
  flex-shrink: 0;
  border: 2px solid var(--border-color);
}

.avatar-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.avatar-upload-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 8px 16px;
  border: 1px solid var(--gray-300);
  border-radius: var(--radius-md);
  font-size: 13px;
  font-weight: 500;
  color: var(--gray-700);
  cursor: pointer;
  transition: all 0.2s;
  background: var(--background-card);
}

.avatar-upload-btn:hover {
  border-color: var(--primary);
  color: var(--primary);
}

.file-input-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  overflow: hidden;
}

.avatar-actions {
  display: flex;
  flex-direction: column;
  gap: 6px;
  position: relative;
}

.avatar-hint {
  font-size: 12px;
  color: var(--text-muted);
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
}

.full-width {
  grid-column: 1 / -1;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--gray-700);
}

.input {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid var(--gray-300);
  border-radius: var(--radius-md);
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 14px;
  color: var(--text-primary);
  background: var(--surface-input);
  outline: none;
  transition: border-color 0.2s;
  box-sizing: border-box;
}

.input:focus {
  border-color: var(--primary);
}

.input[readonly] {
  background: var(--surface-input);
  color: var(--text-secondary);
  cursor: not-allowed;
  opacity: 0.7;
}

.password-field {
  position: relative;
  display: flex;
  align-items: center;
}

.password-field .input {
  width: 100%;
  padding-right: 44px;
}

.eye-btn {
  position: absolute;
  right: 12px;
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  display: flex;
  align-items: center;
}

.eye-btn:hover {
  color: var(--primary);
}

.file-upload {
  position: relative;
  display: inline-flex;
  align-items: center;
  padding: 10px 16px;
  border: 2px dashed var(--gray-300);
  border-radius: var(--radius-md);
  cursor: pointer;
  transition: border-color 0.2s;
}

.file-upload:hover {
  border-color: var(--primary);
}

.file-input {
  position: absolute;
  inset: 0;
  opacity: 0;
  cursor: pointer;
}

.file-text {
  font-size: 14px;
  color: var(--text-secondary);
}

.color-section {
  margin-top: 24px;
  padding-top: 20px;
  border-top: 1px solid var(--border-light);
}
.color-section.first {
  border-top: none;
  margin-top: 0;
  padding-top: 0;
}

.color-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  margin: 0 0 2px;
}

.color-desc {
  font-size: 12px;
  color: var(--text-muted);
  margin: 0 0 14px;
}

/* ── Theme cards ── */
.theme-cards {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}
.theme-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
  border: 1.5px solid var(--border-color);
  border-radius: var(--radius-md);
  background: var(--background-card);
  cursor: pointer;
  font-family: inherit;
  text-align: left;
  transition: all 0.2s;
  position: relative;
  color: var(--text-muted);
}
.theme-card:hover {
  border-color: var(--primary);
}
.theme-card.active {
  border-color: var(--primary);
  background: color-mix(in srgb, var(--primary) 8%, var(--background-card));
  color: var(--text-primary);
}
.theme-card.active svg {
  color: var(--primary);
}
.theme-card-body {
  display: flex;
  flex-direction: column;
  gap: 2px;
  flex: 1;
}
.theme-card-label {
  font-size: 14px;
  font-weight: 600;
  color: inherit;
}
.theme-card-desc {
  font-size: 11px;
  color: var(--text-muted);
}
.theme-card-check {
  font-size: 14px;
  color: var(--primary);
  font-weight: 700;
  flex-shrink: 0;
}

/* ── Color presets grid ── */
.color-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.color-swatch {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border: 1.5px solid var(--border-color);
  border-radius: var(--radius-md);
  background: var(--background-card);
  cursor: pointer;
  font-family: inherit;
  font-size: 13px;
  color: var(--text-secondary);
  transition: all 0.2s;
  position: relative;
}

.color-swatch:hover {
  border-color: var(--primary);
  color: var(--text-primary);
}

.color-swatch.active {
  border-color: var(--primary);
  background: color-mix(in srgb, var(--primary) 8%, var(--background-card));
  color: var(--text-primary);
  font-weight: 600;
}

.custom-swatch {
  cursor: default;
  padding-right: 6px;
}

.swatch-circle {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--swatch);
  flex-shrink: 0;
  border: 1px solid var(--border-color);
}

.swatch-label {
  white-space: nowrap;
}

.swatch-check {
  margin-left: 2px;
  font-size: 12px;
  color: var(--primary);
}

.color-picker-inline {
  width: 28px;
  height: 28px;
  border: none;
  border-radius: 50%;
  padding: 0;
  cursor: pointer;
  flex-shrink: 0;
  background: none;
  overflow: hidden;
}
.color-picker-inline::-webkit-color-swatch-wrapper {
  padding: 2px;
}
.color-picker-inline::-webkit-color-swatch {
  border: 1px solid var(--border-color);
  border-radius: 50%;
}
.color-picker-inline::-moz-color-swatch {
  border: 1px solid var(--border-color);
  border-radius: 50%;
}

.form-actions {
  grid-column: 1 / -1;
  display: flex;
  justify-content: flex-end;
  padding-top: 8px;
}

</style>
