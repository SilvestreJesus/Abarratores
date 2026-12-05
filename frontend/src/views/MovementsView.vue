<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Icon from '../components/Icon.vue'
import { obtenerProductos, obtenerMovimientos, registrarMovimiento, tienePermiso } from '../services/api'

const route = useRoute()
const productos = ref([])
const movimientos = ref([])
const cargando = ref(false)
const error = ref('')
const aviso = ref('')

const puedeRegistrarEntrada = computed(() => tienePermiso('registrar_entrada'))

const tiposMov = {
  entrada: { icon: 'down', cls: 'badge-ok', label: 'Entrada' },
  salida: { icon: 'up', cls: 'badge-warn', label: 'Salida' },
  merma: { icon: 'trash', cls: 'badge-danger', label: 'Merma' },
}

const form = ref({
  producto_id: route.query.productoId ? Number(route.query.productoId) : '',
  tipo: tienePermiso('registrar_entrada') ? 'entrada' : 'salida',
  cantidad: 1,
  fecha_caducidad: '',
  motivo_merma: 'danado',
  observaciones: '',
})

async function cargarDatos() {
  cargando.value = true
  error.value = ''
  try {
    const [prods, movs] = await Promise.all([obtenerProductos(), obtenerMovimientos()])
    productos.value = prods
    movimientos.value = movs
    if (!form.value.producto_id && prods.length > 0) {
      form.value.producto_id = prods[0].id
    }
  } catch (err) {
    error.value = err.message || 'Error al cargar movimientos'
  } finally {
    cargando.value = false
  }
}

async function enviarMovimiento() {
  error.value = ''
  aviso.value = ''
  try {
    const payload = {
      producto_id: Number(form.value.producto_id),
      tipo: form.value.tipo,
      cantidad: Number(form.value.cantidad),
      fecha_caducidad: form.value.tipo === 'entrada' && form.value.fecha_caducidad ? form.value.fecha_caducidad : null,
      motivo_merma: form.value.tipo === 'merma' ? form.value.motivo_merma : null,
      observaciones: form.value.observaciones || null,
    }
    await registrarMovimiento(payload)
    aviso.value = 'Movimiento registrado y existencias actualizadas.'
    form.value.cantidad = 1
    form.value.observaciones = ''
    await cargarDatos()
  } catch (err) {
    error.value = err.message || 'No se pudo registrar el movimiento'
  }
}

onMounted(cargarDatos)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Entradas, salidas y mermas</h1>
        <p>Cada movimiento actualiza existencias y queda auditado con usuario y fecha. Las salidas y mermas descuentan primero el lote más antiguo (FIFO).</p>
      </div>
    </header>

    <div class="card form-card">
      <h2 class="card-title"><span class="ico-wrap"><Icon name="swap" :size="19" /></span> Registrar movimiento</h2>
      <form class="form-grid" @submit.prevent="enviarMovimiento">
        <div class="field field-wide">
          <span>Tipo de movimiento</span>
          <div class="segmented" :style="{ gridTemplateColumns: puedeRegistrarEntrada ? 'repeat(3, 1fr)' : 'repeat(2, 1fr)' }" role="radiogroup" aria-label="Tipo de movimiento">
            <label v-if="puedeRegistrarEntrada"><input v-model="form.tipo" type="radio" value="entrada" /><Icon name="down" :size="18" /> Entrada</label>
            <label><input v-model="form.tipo" type="radio" value="salida" /><Icon name="up" :size="18" /> Salida / Venta</label>
            <label><input v-model="form.tipo" type="radio" value="merma" /><Icon name="trash" :size="18" /> Merma</label>
          </div>
        </div>

        <label class="field field-wide">
          <span>Producto</span>
          <select v-model="form.producto_id" class="select" required>
            <option v-for="p in productos" :key="p.id" :value="p.id">{{ p.nombre }} (stock: {{ p.stock_actual }})</option>
          </select>
        </label>

        <label class="field"><span>Cantidad</span><input v-model.number="form.cantidad" type="number" min="1" class="input" required /></label>

        <label v-if="form.tipo === 'entrada'" class="field"><span>Fecha de caducidad</span><input v-model="form.fecha_caducidad" type="date" class="input" /></label>

        <label v-if="form.tipo === 'merma'" class="field">
          <span>Motivo de la merma</span>
          <select v-model="form.motivo_merma" class="select">
            <option value="danado">Dañado</option>
            <option value="caducado">Caducado</option>
            <option value="extraviado">Extraviado</option>
          </select>
        </label>

        <label class="field"><span>Observaciones</span><input v-model="form.observaciones" class="input" placeholder="Opcional" /></label>

        <button type="submit" class="btn btn-primary"><Icon name="check" :size="18" /> Registrar {{ form.tipo }}</button>
      </form>
      <p v-if="aviso" class="notice notice-ok" role="status"><Icon name="check" :size="18" /> {{ aviso }}</p>
      <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>
    </div>

    <div v-if="cargando" class="skeleton" style="min-height: 280px" aria-live="polite" aria-label="Cargando historial"></div>

    <div v-else class="card">
      <h2 class="card-title"><span class="ico-wrap"><Icon name="clock" :size="19" /></span> Bitácora e historial de movimientos</h2>
      <div v-if="movimientos.length === 0" class="status-box"><strong>Aún no hay movimientos</strong><p>Registra una entrada o salida para empezar el historial.</p></div>
      <div v-else class="table-wrap">
        <table class="table">
          <thead><tr><th>Fecha</th><th>Producto</th><th>Tipo</th><th class="r">Cantidad</th><th>Usuario / Rol</th><th>Detalle</th></tr></thead>
          <tbody>
            <tr v-for="m in movimientos" :key="m.id">
              <td class="num muted">{{ String(m.created_at || '').slice(0, 16).replace('T', ' ') }}</td>
              <td class="strong">{{ m.producto?.nombre || `Producto #${m.producto_id}` }}</td>
              <td>
                <span :class="['badge', tiposMov[m.tipo]?.cls]"><Icon :name="tiposMov[m.tipo]?.icon || 'swap'" :size="14" /> {{ tiposMov[m.tipo]?.label || m.tipo }}</span>
              </td>
              <td class="num r strong">{{ m.cantidad }}</td>
              <td class="muted">{{ m.usuario ? `${m.usuario.name} (${m.usuario.rol})` : 'Sistema' }}</td>
              <td class="muted">{{ m.motivo_merma ? `Merma: ${m.motivo_merma}` : (m.observaciones || '—') }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<style scoped>
.form-card { margin-bottom: 1.75rem; }
.table-wrap { overflow-x: auto; margin: 0 -0.5rem; }
.table { width: 100%; border-collapse: collapse; font-size: 0.93rem; }
.table th { padding: 0.7rem 0.75rem; text-align: left; font-size: 0.8rem; font-weight: 700; color: var(--muted); border-bottom: 2px solid var(--line); white-space: nowrap; }
.table td { padding: 0.9rem 0.75rem; border-bottom: 1px solid var(--line); }
.table tbody tr { transition: background 0.15s; }
.table tbody tr:hover { background: #f6f8f4; }
.table tbody tr:last-child td { border-bottom: 0; }
.r { text-align: right !important; }
.muted { color: var(--muted); }
.strong { font-weight: 700; }
</style>
