<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { Building2, Mail, Lock, AlertTriangle } from '@lucide/vue'

interface ApiError {
  response?: { data?: { message?: string } }
}

const auth = useAuthStore()
const router = useRouter()

const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await auth.login(email.value, password.value)
    router.push('/dashboard')
  } catch (e: unknown) {
    error.value = (e as ApiError).response?.data?.message || 'Email ou mot de passe incorrect'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <div class="login-bg">
      <div class="brand-section">
        <div class="brand-mark">
          <span class="brand-logo"><Building2 :size="22" /></span>
          <span class="brand-word">SMART-HR</span>
        </div>
        <h1>SIRH Intelligent</h1>
        <p class="sur-titre">Registre du personnel</p>
        <p class="brand-sub">Le SIRH nouvelle génération qui anticipe, automatise et centralise votre gestion RH.</p>
        <div class="bg-rule"></div>
      </div>
    </div>
    <div class="login-form-section">
      <div class="form-container">
        <div class="cardsheet">
          <div class="form-header">
            <p class="sig-line">Attestation de connexion</p>
            <h2>Bienvenue</h2>
            <p>Connectez-vous à votre espace</p>
          </div>
          <form @submit.prevent="handleLogin" class="login-form">
            <div class="form-group">
              <label for="email">Adresse email</label>
              <div class="input-wrapper">
                <span class="input-icon"><Mail :size="18" /></span>
                <input
                  id="email"
                  v-model="email"
                  type="email"
                  required
                  placeholder="admin@sonatel.sn"
                  autocomplete="email"
                />
              </div>
            </div>
            <div class="form-group">
              <label for="password">Mot de passe</label>
              <div class="input-wrapper">
                <span class="input-icon"><Lock :size="18" /></span>
                <input
                  id="password"
                  v-model="password"
                  type="password"
                  required
                  placeholder="••••••••"
                  autocomplete="current-password"
                />
              </div>
            </div>
            <Transition name="fade">
              <div v-if="error" class="error-message">
                <AlertTriangle :size="16" /> {{ error }}
              </div>
            </Transition>
            <button type="submit" :disabled="loading" class="btn-login">
              <span v-if="loading" class="spinner" />
              <span v-else>Se connecter</span>
            </button>
          </form>
          <p class="register-link">
            Pas encore de compte ?
            <router-link to="/register">Créer un compte</router-link>
          </p>
        </div>
        <div class="demo-accounts">
          <p class="demo-title">Comptes de démonstration</p>
          <div class="demo-item"><span class="demo-role">Admin</span> admin@sonatel.sn</div>
          <div class="demo-item"><span class="demo-role">RH</span> rh@sonatel.sn</div>
          <div class="demo-item"><span class="demo-role">Employé</span> employe@sonatel.sn</div>
          <div class="demo-item"><span class="demo-pass">Mot de passe</span> password</div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.login-page {
  display: flex;
  min-height: 100vh;
  background: linear-gradient(135deg, #07301f 0%, #0b4a36 100%);
}
.login-bg {
  flex: 1.2;
  background:
    repeating-linear-gradient(0deg, transparent 0 31px, rgba(246, 244, 236, .06) 31px 32px),
    linear-gradient(135deg, #07301f 0%, #0b4a36 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
  padding: 3rem;
}
.brand-section {
  text-align: center;
  color: #f6f4ec;
  z-index: 1;
  position: relative;
}
.brand-mark {
  display: inline-flex;
  align-items: center;
  gap: 0.7rem;
  margin-bottom: 2.2rem;
}
.brand-logo {
  width: 44px;
  height: 44px;
  background: #f6f4ec;
  color: #07301f;
  border-radius: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 3px 3px 0 rgba(0, 0, 0, 0.25);
}
.brand-logo svg { color: #96741d; }
.brand-word {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.02rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.14em;
}
.brand-section h1 {
  font-size: 2.3rem;
  font-weight: 700;
  margin-bottom: 0.5rem;
  letter-spacing: 0.005em;
  font-family: "Bricolage Grotesque", sans-serif;
}
.sur-titre {
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.16em;
  font-weight: 700;
  color: #e8c66a;
  margin-bottom: 1rem;
}
.brand-sub {
  font-size: 1rem;
  opacity: 0.78;
  max-width: 380px;
  line-height: 1.6;
  margin: 0 auto;
}
.bg-rule {
  position: relative;
  height: 3px;
  width: 140px;
  margin: 2.2rem auto 0;
  background: #96741d;
}
.login-form-section {
  width: 520px;
  background: var(--background, #f6f4ec);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 3rem 2.5rem;
  border-left: 1px solid rgba(246, 244, 236, 0.2);
}
.form-container {
  width: 100%;
  max-width: 400px;
}
.cardsheet {
  position: relative;
  background: #fffef9;
  border: 1px solid #17231d;
  border-radius: 0;
  box-shadow: 6px 6px 0 rgba(23, 35, 29, .12);
  padding: 1.9rem 1.8rem 1.6rem;
  margin-bottom: 1.5rem;
}
.cardsheet::before {
  content: "";
  position: absolute;
  top: 6px;
  left: 6px;
  right: -1px;
  height: 2px;
  background: #96741d;
}
.form-header {
  margin-bottom: 1.6rem;
  text-align: center;
}
.sig-line {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-size: 0.72rem;
  color: #5c6a61;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin-bottom: 0.6rem;
}
.form-header h2 {
  font-size: 1.5rem;
  font-weight: 700;
  color: #17231d;
  margin-bottom: 0.3rem;
  font-family: "Bricolage Grotesque", sans-serif;
}
.form-header p:last-child {
  color: #5c6a61;
  font-size: 0.9rem;
}
.form-group {
  margin-bottom: 1.15rem;
}
.form-group label {
  display: block;
  font-size: 0.84rem;
  font-weight: 600;
  color: #17231d;
  margin-bottom: 0.4rem;
}
.input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}
.input-icon {
  position: absolute;
  left: 0.8rem;
  display: flex;
  align-items: center;
  color: #5c6a61;
  pointer-events: none;
}
.input-wrapper input {
  width: 100%;
  padding: 0.65rem 0.8rem 0.65rem 2.4rem;
  border: 1px solid #cfccbc;
  border-radius: 2px;
  font-size: 0.9rem;
  font-family: "Bricolage Grotesque", sans-serif;
  color: #17231d;
  transition: border-color var(--transition), box-shadow var(--transition);
  outline: none;
  background: #fffefb;
}
.input-wrapper input:focus {
  border-color: #0b4a36;
  box-shadow: 0 0 0 3px rgba(150, 116, 29, .18);
  background: #fffefb;
}
.error-message {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.6rem 0.8rem;
  background: #f7e7e2;
  color: #6e2417;
  border: 0 0 0 4px #b3402a;
  border-left: 4px solid #b3402a;
  border-radius: 2px;
  font-size: 0.85rem;
  font-weight: 500;
  margin-bottom: 1rem;
}
.btn-login {
  width: 100%;
  padding: 0.75rem;
  background: #0b4a36;
  color: white;
  border: none;
  border-radius: 2px;
  font-size: 0.9rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  cursor: pointer;
  transition: background var(--transition);
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: "Bricolage Grotesque", sans-serif;
}
.btn-login:hover:not(:disabled) {
  background: #07301f;
}
.btn-login:disabled { opacity: 0.6; cursor: not-allowed; }
.spinner {
  width: 18px;
  height: 18px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.register-link {
  text-align: center;
  margin-top: 1.1rem;
  font-size: 0.85rem;
  color: #5c6a61;
}
.register-link a {
  color: #0b4a36;
  font-weight: 600;
}
.demo-accounts {
  padding: 1rem 1.1rem;
  background: #e8efe9;
  border-radius: 2px;
  border: 1px solid #0b4a36;
}
.demo-title {
  font-size: 0.66rem;
  font-weight: 700;
  color: #0b4a36;
  text-transform: uppercase;
  letter-spacing: 0.11em;
  margin-bottom: 0.6rem;
}
.demo-item {
  font-size: 0.8rem;
  color: #17231d;
  font-family: "Spline Sans Mono", "Consolas", monospace;
  padding: 0.12rem 0;
  font-variant-numeric: tabular-nums;
}
.demo-role, .demo-pass {
  display: inline-block;
  width: 80px;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}
.demo-role { color: #0b4a36; }
.demo-pass { color: #5c6a61; }

.fade-enter-active, .fade-leave-active { transition: opacity 0.3s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
@media (max-width: 900px) {
  .login-bg { display: none; }
  .login-form-section { width: 100%; border-left: none; }
}
</style>
