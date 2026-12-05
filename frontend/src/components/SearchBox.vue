<script setup>
import Icon from './Icon.vue'

defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Buscar producto, categoría o proveedor...' },
})

const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <div class="search-box">
    <label for="buscador-inventario" class="sr-only">Buscar en inventario</label>
    <Icon name="search" :size="20" class="lead" />
    <input
      id="buscador-inventario"
      type="search"
      class="input"
      :value="modelValue"
      :placeholder="placeholder"
      @input="emit('update:modelValue', $event.target.value)"
    />
  </div>
</template>

<style scoped>
.search-box { position: relative; }
.lead { position: absolute; left: 1.05rem; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; }
.input { padding: 0.95rem 1rem 0.95rem 3rem; border-radius: 999px; background: var(--surface); box-shadow: var(--shadow); }
</style>
