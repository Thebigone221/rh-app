<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import api from '@/services/api'
import BaseCard from '@/components/ui/BaseCard.vue'
import BaseButton from '@/components/ui/BaseButton.vue'
import BaseInput from '@/components/ui/BaseInput.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import { Plus, Edit3, Trash2 } from '@lucide/vue'

interface RefItem {
  id: number
  code: string
  libelle: string
}

type TabKey = 'types_contrat' | 'types_conge' | 'motifs_depart' | 'categories'

interface Tab {
  key: TabKey
  label: string
  endpoint: string
}

const tabs: Tab[] = [
  { key: 'types_contrat', label: 'Types de contrat', endpoint: '/referentiels/types-contrat' },
  { key: 'types_conge', label: 'Types de congé', endpoint: '/referentiels/types-conge' },
  { key: 'motifs_depart', label: 'Motifs de départ', endpoint: '/referentiels/motifs-depart' },
  { key: 'categories', label: 'Catégories', endpoint: '/referentiels/categories' },
]

const activeTab = ref<TabKey>('types_contrat')
const items = ref<RefItem[]>([])
const loading = ref(true)
const showForm = ref(false)
const editing = ref<RefItem | null>(null)
const form = ref({ code: '', libelle: '' })
const saving = ref(false)

const currentTab = computed(() => tabs.find(t => t.key === activeTab.value)!)

async function fetchItems() {
  loading.value = true
  items.value = []
  try {
    const res = await api.get(currentTab.value.endpoint)
    items.value = res.data.data ?? res.data
  } finally {
    loading.value = false
  }
}

function switchTab(key: TabKey) {
  activeTab.value = key
  showForm.value = false
  fetchItems()
}

function openCreate() {
  editing.value = null
  form.value = { code: '', libelle: '' }
  showForm.value = true
}

function openEdit(item: RefItem) {
  editing.value = item
  form.value = { code: item.code, libelle: item.libelle }
  showForm.value = true
}

async function save() {
  saving.value = true
  try {
    if (editing.value) {
      await api.put(`${currentTab.value.endpoint}/${editing.value.id}`, form.value)
    } else {
      await api.post(currentTab.value.endpoint, form.value)
    }
    showForm.value = false
    await fetchItems()
  } finally {
    saving.value = false
  }
}

async function remove(id: number) {
  if (!confirm('Supprimer cet élément ?')) return
  try {
    await api.delete(`${currentTab.value.endpoint}/${id}`)
    await fetchItems()
  } catch { /* noop */ }
}

onMounted(fetchItems)
</script>

<template>
  <div class="ref-tables-page">
    <div class="page-heading">
      <div>
        <h2 class="page-title">Référentiels</h2>
        <p class="page-subtitle">Tables de référence</p>
      </div>
    </div>

    <BaseCard>
      <div class="tabs-bar">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          class="tab-btn"
          :class="{ active: activeTab === tab.key }"
          @click="switchTab(tab.key)"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="tab-toolbar">
        <span class="tab-count">{{ items.length }} élément(s)</span>
        <BaseButton variant="primary" size="sm" @click="openCreate">
          <Plus :size="14" /> Nouveau
        </BaseButton>
      </div>

      <div v-if="loading" class="loading-state">
        <div class="spinner" />
        <span>Chargement...</span>
      </div>

      <div v-else class="table-wrapper">
        <table class="data-table">
          <thead>
            <tr>
              <th>Code</th>
              <th>Libellé</th>
              <th class="th-actions">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in items" :key="item.id">
              <td>
                <span class="code-chip">{{ item.code }}</span>
              </td>
              <td><strong>{{ item.libelle }}</strong></td>
              <td class="td-actions">
                <button class="btn-action btn-edit" @click="openEdit(item)">
                  <Edit3 :size="13" /> Modifier
                </button>
                <button class="btn-action btn-delete" @click="remove(item.id)">
                  <Trash2 :size="13" /> Supprimer
                </button>
              </td>
            </tr>
            <tr v-if="items.length === 0">
              <td colspan="3" class="empty-row">Aucun élément dans ce référentiel</td>
            </tr>
          </tbody>
        </table>
      </div>
    </BaseCard>

    <BaseModal :show="showForm" :title="editing ? 'Modifier l\'élément' : 'Nouvel élément'" @close="showForm = false">
      <div class="form-fields">
        <BaseInput
          v-model="form.code"
          label="Code"
          placeholder="Ex: CDI"
          required
        />
        <BaseInput
          v-model="form.libelle"
          label="Libellé"
          placeholder="Ex: Contrat à durée indéterminée"
          required
        />
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="showForm = false">Annuler</BaseButton>
        <BaseButton variant="primary" @click="save" :disabled="saving || !form.code || !form.libelle">
          {{ saving ? 'Enregistrement...' : 'Enregistrer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<style scoped>
.ref-tables-page {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
.page-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.page-title {
  font-size: 1.5rem;
  font-weight: 700;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--gray-900);
}
.page-subtitle {
  font-size: 0.9rem;
  color: var(--gray-500);
  margin-top: 0.25rem;
}
.tabs-bar {
  display: flex;
  gap: 0.25rem;
  border-bottom: 2px solid var(--gray-100);
  margin-bottom: 1rem;
}
.tab-btn {
  padding: 0.6rem 1rem;
  border: none;
  background: none;
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--gray-500);
  cursor: pointer;
  position: relative;
  transition: color 0.15s;
  font-family: "Bricolage Grotesque", sans-serif;
}
.tab-btn::after {
  content: '';
  position: absolute;
  bottom: -2px;
  left: 0;
  right: 0;
  height: 2px;
  background: transparent;
  border-radius: 1px;
  transition: background 0.15s;
}
.tab-btn:hover {
  color: var(--gray-800);
}
.tab-btn.active {
  color: var(--primary);
}
.tab-btn.active::after {
  background: var(--primary);
}
.tab-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.75rem;
}
.tab-count {
  font-size: 0.82rem;
  color: var(--gray-500);
  font-weight: 500;
}
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.spinner {
  width: 24px;
  height: 24px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.table-wrapper {
  overflow-x: auto;
}
.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.88rem;
}
thead th {
  padding: 0.75rem 1rem;
  text-align: left;
  font-weight: 600;
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: var(--gray-500);
  border-bottom: 1px solid var(--gray-200);
  white-space: nowrap;
}
tbody td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--gray-50);
  color: var(--gray-800);
}
tbody tr {
  transition: background 0.15s;
}
tbody tr:hover {
  background: var(--gray-50);
}
tbody tr:last-child td {
  border-bottom: none;
}
.code-chip {
  display: inline-block;
  padding: 0.2rem 0.65rem;
  background: var(--gray-100);
  color: var(--gray-700);
  border-radius: var(--radius-sm);
  font-size: 0.8rem;
  font-weight: 700;
  font-family: "Spline Sans Mono", "Consolas", monospace;
  letter-spacing: 0.02em;
}
.th-actions {
  width: 180px;
  text-align: center;
}
.td-actions {
  display: flex;
  gap: 0.4rem;
  justify-content: center;
}
.btn-action {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.3rem 0.7rem;
  border: 1px solid var(--gray-200);
  border-radius: var(--radius-sm);
  font-size: 0.78rem;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
  background: var(--background-card);
}
.btn-edit {
  color: var(--primary);
  border-color: var(--primary);
}
.btn-edit:hover {
  background: var(--primary);
  color: white;
}
.btn-delete {
  color: var(--danger);
  border-color: var(--danger);
}
.btn-delete:hover {
  background: var(--danger);
  color: white;
}
.empty-row {
  text-align: center;
  padding: 2rem;
  color: var(--gray-400);
}
.form-fields {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
</style>
