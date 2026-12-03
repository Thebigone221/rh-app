<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="register-container">
    <div class="register-card">
      <p class="sig-line">SIRH Intelligent</p>
      <h1>RH Sonatel</h1>
      <h2>Inscription</h2>
      <div class="info-box">
        <p>L'inscription publique est désactivée.</p>
        <p>Les comptes sont créés par votre gestionnaire RH. Si vous n'avez pas encore accès, veuillez contacter votre responsable ou le service RH.</p>
      </div>
      <p class="login-link">
        <router-link to="/login">Retour à la connexion</router-link>
      </p>
    </div>
  </div>
</template>
<style scoped>
.register-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 80vh;
}
.register-card {
  background: var(--background-card);
  padding: 2.5rem;
  border-radius: 0;
  border: 1px solid var(--gray-900);
  box-shadow: 6px 6px 0 rgba(23, 35, 29, 0.12);
  width: 100%;
  max-width: 400px;
  position: relative;
}
.register-card::before {
  content: "";
  position: absolute;
  top: 6px;
  left: 6px;
  right: -1px;
  height: 2px;
  background: #96741d;
}
.sig-line {
  font-family: "Spline Sans Mono", "Consolas", monospace;
  font-size: 0.72rem;
  color: #5c6a61;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  text-align: center;
  margin-bottom: 0.6rem;
}
h1 {
  color: var(--primary);
  text-align: center;
  margin-bottom: 0.25rem;
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.5rem;
}
h2 {
  color: var(--gray-500);
  text-align: center;
  margin-bottom: 2rem;
  font-weight: 500;
  font-size: 1rem;
}
.info-box {
  background: var(--primary-surface);
  border-left: 4px solid var(--primary);
  border-radius: 0;
  padding: 1.25rem;
  text-align: center;
  color: var(--primary);
  line-height: 1.5;
}
.info-box p { margin: 0.5rem 0; }
.login-link { text-align: center; margin-top: 1.5rem; }
.login-link a { color: var(--primary); font-weight: 600; }
</style>
