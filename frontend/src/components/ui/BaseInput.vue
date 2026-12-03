<script setup lang="ts">
let _uid = 0

const props = defineProps<{
  label?: string
  modelValue: string | number
  type?: string
  placeholder?: string
  error?: string
  required?: boolean
  id?: string
  name?: string
}>()
defineEmits<{ 'update:modelValue': [value: string | number] }>()

const inputId = props.id || `base-input-${++_uid}`
</script>

<template>
  <div class="base-input-group">
    <label v-if="label" :for="inputId" class="input-label">
      {{ label }}
      <span v-if="required" class="required">*</span>
    </label>
    <input
      :id="inputId"
      :name="name || inputId"
      :type="type || 'text'"
      :value="modelValue"
      @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      :placeholder="placeholder"
      :required="required"
      class="base-input"
      :class="{ 'input-error': error }"
    />
    <span v-if="error" class="error-text">{{ error }}</span>
  </div>
</template>

<style scoped>
.base-input-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}
.input-label {
  font-size: 0.83rem;
  font-weight: 600;
  color: var(--text-secondary);
}
.required { color: var(--danger); margin-left: 2px; }
.base-input {
  padding: 0.6rem 0.8rem;
  border: 1px solid var(--border-color);
  border-radius: 2px;
  font-size: 0.88rem;
  font-family: "Bricolage Grotesque", sans-serif;
  color: var(--text-primary);
  transition: border-color var(--transition), box-shadow var(--transition);
  outline: none;
  background: var(--surface-input);
}
.base-input:focus {
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(var(--primary-r), 0.14);
}
.base-input.input-error {
  border-color: var(--danger);
}
.base-input.input-error:focus {
  box-shadow: 0 0 0 3px rgba(220,38,38,0.1);
}
.error-text {
  font-size: 0.78rem;
  color: var(--danger);
}
</style>
