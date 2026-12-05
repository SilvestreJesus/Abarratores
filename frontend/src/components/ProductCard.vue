<script setup>
import { computed } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({
  producto: { type: Object, required: true },
  puedeEditar: { type: Boolean, default: false },
  puedeEliminar: { type: Boolean, default: false },
})

const emit = defineEmits(['seleccionar-movimiento', 'editar-producto', 'eliminar-producto'])

const stock = computed(() => Number(props.producto.stock_actual))
const minimo = computed(() => Number(props.producto.stock_minimo))
const esStockBajo = computed(() => stock.value <= minimo.value)

const escala = computed(() => Math.max(minimo.value * 3, stock.value, 1))
const llenado = computed(() => Math.min(100, (stock.value / escala.value) * 100))
const marcaMinimo = computed(() => (minimo.value / escala.value) * 100)

const loteMasProximo = computed(() => {
  const lotes = props.producto.lotes || []
  return lotes.length > 0 ? lotes[0] : null
})

const diasParaCaducar = computed(() => {
  const fecha = loteMasProximo.value?.fecha_caducidad
  if (!fecha) return null
  const dias = Math.ceil((new Date(String(fecha).slice(0, 10) + 'T00:00:00') - new Date()) / 86400000)
  return Number.isNaN(dias) ? null : dias
})

const claseCaducidad = computed(() => {
  if (diasParaCaducar.value === null) return ''
  if (diasParaCaducar.value <= 3) return 'badge-danger'
  if (diasParaCaducar.value <= 14) return 'badge-warn'
  return 'badge-ok'
})
</script>

<template>
  <article :class="['card product-card', { low: esStockBajo }]">
    <div class="card-top">
      <span class="tile" aria-hidden="true"><Icon name="box" :size="24" /></span>
      <div class="head">
        <span class="category">{{ producto.categoria }}</span>
        <h3 class="title">{{ producto.nombre }}</h3>
      </div>
      <span class="price num"><small>$</small>{{ Number(producto.precio).toFixed(2) }}</span>
    </div>

    <div class="gauge-block">
      <div class="gauge-head">
        <span class="stock num"><strong>{{ stock }}</strong> en existencia</span>
        <span :class="['badge', esStockBajo ? 'badge-danger' : 'badge-ok']">
          <Icon :name="esStockBajo ? 'alert' : 'check'" :size="14" />
          {{ esStockBajo ? 'Stock bajo' : 'Disponible' }}
        </span>
      </div>
      <div class="gauge" role="img" :aria-label="`Existencia ${stock}, mínimo ${minimo}`">
        <div class="gauge-fill" :style="{ width: llenado + '%' }"></div>
        <span class="gauge-min" :style="{ left: marcaMinimo + '%' }"></span>
      </div>
      <span class="gauge-legend num">Mínimo configurado: {{ minimo }}</span>
    </div>

    <ul class="meta">
      <li><Icon name="truck" :size="17" /><span>{{ producto.proveedor || 'Proveedor sin especificar' }}</span></li>
      <li><Icon name="pin" :size="17" /><span>{{ producto.ubicacion || 'Anaquel general' }}</span></li>
      <li v-if="loteMasProximo && loteMasProximo.fecha_caducidad">
        <Icon name="clock" :size="17" />
        <span class="num">Caduca {{ String(loteMasProximo.fecha_caducidad).slice(0, 10) }}</span>
        <span v-if="diasParaCaducar !== null" :class="['badge', claseCaducidad]">
          {{ diasParaCaducar < 0 ? 'Vencido' : diasParaCaducar === 0 ? 'Hoy' : `${diasParaCaducar} d` }}
        </span>
      </li>
    </ul>

    <div class="card-actions">
      <button type="button" class="btn btn-secondary btn-block" @click="emit('seleccionar-movimiento', producto)">
        <Icon name="swap" :size="18" />
        Movimiento
      </button>

      <div v-if="puedeEditar || puedeEliminar" class="admin-row">
        <button v-if="puedeEditar" type="button" class="btn btn-secondary btn-sm" @click="emit('editar-producto', producto)">
          <Icon name="settings" :size="16" /> Editar / Mínimo
        </button>
        <button v-if="puedeEliminar" type="button" class="btn btn-danger-outline btn-sm" @click="emit('eliminar-producto', producto)">
          <Icon name="trash" :size="16" /> Eliminar
        </button>
      </div>
    </div>
  </article>
</template>

<style scoped>
.product-card { display: flex; flex-direction: column; gap: 1.15rem; transition: transform 0.25s ease, box-shadow 0.25s ease; }
.product-card:hover { transform: translateY(-3px); box-shadow: 0 2px 4px rgba(11, 39, 38, 0.06), 0 22px 44px -18px rgba(11, 39, 38, 0.32); }
.product-card.low { border-color: #f0c9c4; }

.tile { width: 52px; height: 52px; flex: none; display: grid; place-items: center; border-radius: 16px; background: linear-gradient(145deg, var(--ink-3), var(--ink)); color: var(--saffron); box-shadow: 0 10px 20px -10px var(--ink); }
.low .tile { background: linear-gradient(145deg, #e8603f, var(--danger)); color: #fff; box-shadow: 0 10px 20px -10px var(--danger); }
.head { flex: 1; min-width: 0; }
.card-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; }
.category { font-size: 0.8rem; font-weight: 600; color: var(--primary); }
.title { margin: 0.2rem 0 0; font-size: 1.2rem; font-weight: 700; line-height: 1.2; }
.price { font-family: var(--font-display); font-size: 1.7rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1; white-space: nowrap; }
.price small { font-size: 0.9rem; font-weight: 700; color: var(--muted); margin-right: 0.1rem; vertical-align: 0.5em; }

.gauge-block { display: flex; flex-direction: column; gap: 0.6rem; padding: 1rem; border-radius: var(--radius-sm); background: var(--paper); }
.gauge-head { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; }
.stock { font-size: 0.88rem; color: var(--muted); }
.stock strong { font-family: var(--font-display); font-size: 1.5rem; color: var(--text); margin-right: 0.15rem; }
.gauge { position: relative; height: 10px; border-radius: 999px; background: #d6dcd4; overflow: visible; }
.gauge-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--ink-3), var(--primary)); transition: width 0.6s cubic-bezier(0.2, 0.8, 0.2, 1); }
.low .gauge-fill { background: linear-gradient(90deg, #e8603f, var(--danger)); }
.gauge-min { position: absolute; top: -4px; bottom: -4px; width: 2px; border-radius: 2px; background: var(--ink); transform: translateX(-1px); }
.gauge-legend { font-size: 0.76rem; color: var(--muted); }

.meta { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.6rem; }
.meta li { display: flex; align-items: center; gap: 0.6rem; font-size: 0.9rem; color: #33433f; }
.meta svg { color: var(--muted); flex: none; }
.meta .badge { margin-left: auto; }

.card-actions { margin-top: auto; display: flex; flex-direction: column; gap: 0.5rem; }
.admin-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; }
.btn-sm { padding: 0.55rem 0.75rem; font-size: 0.82rem; }
.btn-danger-outline { background: #fff; color: var(--danger); border-color: #efb9b3; }
.btn-danger-outline:hover { background: var(--danger-soft); }
</style>
