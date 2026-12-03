<script setup lang="ts" generic="T extends Record<string, unknown>">
defineProps<{
  columns: { key: string; label: string; sortable?: boolean }[]
  rows: T[]
  loading?: boolean
}>()
</script>

<template>
  <div class="table-wrapper">
    <table class="base-table">
      <thead>
        <tr>
          <th v-for="col in columns" :key="col.key">
            {{ col.label }}
          </th>
        </tr>
      </thead>
      <tbody v-if="!loading">
        <tr v-for="(row, i) in rows" :key="i">
          <slot name="row" :row="row" />
        </tr>
      </tbody>
    </table>
    <div v-if="loading" class="table-loading">
      <div class="spinner" />
      <span>Chargement...</span>
    </div>
    <div v-else-if="rows.length === 0" class="table-empty">
      Aucune donnée
    </div>
  </div>
</template>

<style scoped>
.table-wrapper {
  overflow-x: auto;
  border-radius: var(--radius-sm);
  border: 1px solid var(--gray-200);
  background: var(--background-card);
}
.base-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.86rem;
}
thead {
  background: transparent;
}
th {
  padding: 0.7rem 1rem;
  text-align: left;
  font-weight: 700;
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--gray-500);
  border-top: 2px solid var(--gray-900);
  border-bottom: 1px solid var(--gray-900);
  white-space: nowrap;
}
td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--gray-200);
  color: var(--gray-800);
}
tbody tr {
  transition: background var(--transition);
}
tbody tr:last-child td {
  border-bottom: none;
}
tbody tr:hover {
  background: var(--gray-50);
}
.table-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.75rem;
  padding: 3rem;
  color: var(--gray-500);
}
.table-empty {
  text-align: center;
  padding: 3rem;
  color: var(--gray-400);
}
.spinner {
  width: 20px;
  height: 20px;
  border: 2px solid var(--gray-200);
  border-top-color: var(--primary);
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
</style>
