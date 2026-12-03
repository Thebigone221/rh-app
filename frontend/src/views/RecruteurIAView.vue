<script setup lang="ts">
import { ref, onMounted } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseBadge from '@/components/ui/BaseBadge.vue'
import { Upload, FileText, Brain, Mail, Briefcase, Star } from '@lucide/vue'

interface Offre { id: number; titre: string; description: string; competences_requises: string[] }

interface CVResult {
  nom: string
  email: string
  score_matching: number
  resume?: string
  competences: string[]
  experience?: string
}

const selectedFile = ref<File | null>(null)
const isDragging = ref(false)
const analysing = ref(false)
const result = ref<CVResult | null>(null)
const errorMessage = ref('')
const offres = ref<Offre[]>([])
const selectedOffreId = ref<number | null>(null)

onMounted(async () => {
  try {
    const res = await api.get('/offres', { params: { statut: 'ouvert', per_page: 50 } })
    offres.value = res.data.data ?? res.data
  } catch { /* ignore */ }
})

function onDragOver(e: DragEvent) {
  e.preventDefault()
  isDragging.value = true
}

function onDragLeave() {
  isDragging.value = false
}

function onDrop(e: DragEvent) {
  e.preventDefault()
  isDragging.value = false
  const file = e.dataTransfer?.files[0]
  if (file) {
    selectedFile.value = file
  }
}

function onFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files?.[0]) {
    selectedFile.value = input.files[0]
  }
}

async function analyzeCV() {
  if (!selectedFile.value || !selectedOffreId.value) return
  analysing.value = true
  errorMessage.value = ''
  result.value = null
  try {
    const formData = new FormData()
    formData.append('cv', selectedFile.value)
    formData.append('offre_id', String(selectedOffreId.value))
    const res = await api.post('/ia/match/cv', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    result.value = res.data
  } catch (err) {
    errorMessage.value = (err as { response?: { data?: { message?: string } } }).response?.data?.message ?? "Erreur lors de l'analyse du CV."
  } finally {
    analysing.value = false
  }
}
</script>

<template>
  <div class="recruteur-ia-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Recruteur IA</h2>
        <p class="page-subtitle">Analyse de CV par intelligence artificielle</p>
      </div>
    </div>

    <div class="upload-section">
      <BaseCard>
        <div class="offre-select-row">
          <label class="offre-label">Offre d'emploi</label>
          <select v-model="selectedOffreId" class="offre-select">
            <option :value="null" disabled>Sélectionnez une offre...</option>
            <option v-for="o in offres" :key="o.id" :value="o.id">{{ o.titre }}</option>
          </select>
        </div>

        <div
          class="upload-zone"
          :class="{ dragging: isDragging, 'has-file': selectedFile }"
          @dragover="onDragOver"
          @dragleave="onDragLeave"
          @drop="onDrop"
        >
          <input
            type="file"
            ref="fileInput"
            accept=".pdf,.doc,.docx"
            class="file-input"
            @change="onFileSelect"
          />
          <div v-if="!selectedFile" class="upload-placeholder">
            <span class="upload-icon"><Upload :size="40" /></span>
            <h3>Déposez votre CV ici</h3>
            <p>ou cliquez pour sélectionner un fichier</p>
            <span class="upload-hint">PDF, DOC ou DOCX - Max 10 Mo</span>
          </div>
          <div v-else class="file-selected">
            <span class="file-icon"><FileText :size="24" /></span>
            <div class="file-info">
              <strong>{{ selectedFile.name }}</strong>
              <span>{{ (selectedFile.size / 1024).toFixed(1) }} Ko</span>
            </div>
            <BaseButton variant="ghost" size="sm" @click="selectedFile = null">
              Retirer
            </BaseButton>
          </div>
        </div>

        <div v-if="errorMessage" class="error-banner">{{ errorMessage }}</div>

        <div class="upload-actions">
          <BaseButton
            variant="primary"
            size="lg"
            :loading="analysing"
            :disabled="!selectedFile || !selectedOffreId"
            @click="analyzeCV"
          >
            <Brain :size="18" />
            Analyser
          </BaseButton>
        </div>
      </BaseCard>
    </div>

    <div v-if="result" class="results-section">
      <h3 class="section-title">Résultat de l'analyse</h3>

      <BaseCard class="result-card">
        <div class="result-header">
          <div class="result-avatar">
            {{ result.nom.charAt(0) }}
          </div>
          <div class="result-identity">
            <h4 class="result-name">{{ result.nom }}</h4>
            <span class="result-email">
              <Mail :size="14" />
              {{ result.email }}
            </span>
          </div>
          <div class="result-score">
            <span class="score-circle" :class="result.score_matching >= 0.7 ? 'high' : result.score_matching >= 0.4 ? 'mid' : 'low'">
              {{ (result.score_matching * 100).toFixed(0) }}%
            </span>
            <span class="score-label">Match</span>
          </div>
        </div>

        <div v-if="result.resume" class="result-section">
          <h5>Résumé</h5>
          <p class="resume-text">{{ result.resume }}</p>
        </div>

        <div class="result-section">
          <h5>Compétences</h5>
          <div class="competences-list">
            <BaseBadge v-for="comp in result.competences" :key="comp" variant="info">
              {{ comp }}
            </BaseBadge>
          </div>
        </div>

        <div class="result-meta">
          <div class="meta-card">
            <Briefcase :size="18" />
            <div>
              <span class="meta-label">Expérience</span>
              <span class="meta-value">{{ result.experience }}</span>
            </div>
          </div>
          <div class="meta-card">
            <Star :size="18" />
            <div>
              <span class="meta-label">Score de matching</span>
              <span class="meta-value">{{ (result.score_matching * 100).toFixed(0) }}%</span>
            </div>
          </div>
        </div>
      </BaseCard>
    </div>
  </div>
</template>

<style scoped>
.recruteur-ia-page {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-family: "Bricolage Grotesque", sans-serif;
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--gray-900);
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}
.upload-zone {
  border: 2px dashed var(--gray-200);
  border-radius: var(--radius-lg);
  padding: 3rem 2rem;
  text-align: center;
  cursor: pointer;
  transition: all var(--transition);
  position: relative;
}
.upload-zone:hover,
.upload-zone.dragging {
  border-color: var(--primary);
  background: var(--primary-surface);
}
.upload-zone.has-file {
  border-style: solid;
  border-color: var(--primary);
  background: var(--primary-surface);
  padding: 1.25rem 1.5rem;
}
.file-input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}
.upload-placeholder {
  pointer-events: none;
}
.upload-icon {
  display: flex;
  justify-content: center;
  color: var(--gray-400);
  margin-bottom: 1rem;
}
.upload-placeholder h3 {
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--gray-800);
  margin-bottom: 0.25rem;
}
.upload-placeholder p {
  font-size: 0.88rem;
  color: var(--gray-500);
  margin-bottom: 0.5rem;
}
.upload-hint {
  font-size: 0.78rem;
  color: var(--gray-400);
}
.file-selected {
  display: flex;
  align-items: center;
  gap: 1rem;
  text-align: left;
  pointer-events: none;
}
.file-icon {
  color: var(--primary);
  flex-shrink: 0;
}
.file-info {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 0;
}
.file-info strong {
  font-size: 0.92rem;
  color: var(--gray-800);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.file-info span {
  font-size: 0.78rem;
  color: var(--gray-500);
}
.upload-actions {
  display: flex;
  justify-content: center;
  margin-top: 1.25rem;
}
.offre-select-row {
  margin-bottom: 1rem;
}
.offre-label {
  display: block;
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  margin-bottom: 0.35rem;
}
.offre-select {
  width: 100%;
  padding: 0.6rem 0.75rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-md, 6px);
  font-size: 0.9rem;
  color: var(--gray-800);
  background: var(--background-card);
}
.offre-select:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 2px var(--primary-light, rgba(79,70,229,0.15));
}
.error-banner {
  background: var(--danger-light);
  color: var(--danger);
  border: 1px solid var(--danger);
  border-radius: var(--radius-md, 6px);
  padding: 0.75rem 1rem;
  font-size: 0.88rem;
  margin-top: 1rem;
  text-align: center;
}
.section-title {
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--gray-800);
  margin-bottom: 0.75rem;
}
.result-card {
  border-left: 3px solid var(--primary);
}
.result-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
}
.result-avatar {
  width: 52px;
  height: 52px;
  border-radius: 50%;
  background: var(--primary-surface);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
  font-weight: 800;
  flex-shrink: 0;
}
.result-identity {
  flex: 1;
}
.result-name {
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--gray-900);
}
.result-email {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.82rem;
  color: var(--gray-500);
  margin-top: 0.15rem;
}
.result-score {
  text-align: center;
  flex-shrink: 0;
}
.score-circle {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  font-size: 1rem;
  font-weight: 800;
  font-family: monospace;
  border: 3px solid;
}
.score-circle.high {
  border-color: var(--success);
  color: var(--success);
  background: var(--success-light);
}
.score-circle.mid {
  border-color: var(--warning);
  color: var(--warning);
  background: var(--warning-light);
}
.score-circle.low {
  border-color: var(--danger);
  color: var(--danger);
  background: var(--danger-light);
}
.score-label {
  display: block;
  font-size: 0.72rem;
  color: var(--gray-500);
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-top: 0.35rem;
}
.result-section {
  margin-bottom: 1.25rem;
}
.result-section h5 {
  font-size: 0.82rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
  margin-bottom: 0.5rem;
}
.resume-text {
  font-size: 0.88rem;
  color: var(--gray-700);
  line-height: 1.6;
}
.competences-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.result-meta {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
  padding-top: 1rem;
  border-top: 1px solid var(--gray-100);
}
.meta-card {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  color: var(--gray-500);
}
.meta-card > div {
  display: flex;
  flex-direction: column;
}
.meta-label {
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--gray-500);
}
.meta-value {
  font-size: 0.95rem;
  font-weight: 700;
  color: var(--gray-900);
}
</style>
