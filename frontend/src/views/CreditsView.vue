<script setup>
import { ref, computed, onMounted } from 'vue'
import Icon from '../components/Icon.vue'
import { obtenerCreditos, crearClienteCredito, agregarCargoCredito, registrarAbonoCredito } from '../services/api'

const clientes = ref([])
const cargando = ref(false)
const error = ref('')
const mensaje = ref('')

const nuevoCliente = ref({
  nombre_cliente: '',
  telefono: '',
  direccion: '',
  saldo_pendiente: 0,
})

const abonosForm = ref({})
const cargosForm = ref({})

const dinero = (n) => Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })
const iniciales = (nombre) => String(nombre || '?').trim().split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase()
const totalCartera = computed(() => clientes.value.reduce((t, c) => t + Number(c.saldo_pendiente || 0), 0))

async function cargarCreditos() {
  cargando.value = true
  error.value = ''
  try {
    const lista = await obtenerCreditos()
    clientes.value = lista
    for (const c of lista) {
      if (!abonosForm.value[c.id]) abonosForm.value[c.id] = { monto: 0, nota: '' }
      if (!cargosForm.value[c.id]) cargosForm.value[c.id] = { monto: 0 }
    }
  } catch (err) {
    error.value = err.message || 'Error al cargar créditos'
  } finally {
    cargando.value = false
  }
}

async function guardarCliente() {
  error.value = ''
  mensaje.value = ''
  try {
    await crearClienteCredito({ ...nuevoCliente.value })
    mensaje.value = 'Cliente de crédito registrado.'
    nuevoCliente.value = { nombre_cliente: '', telefono: '', direccion: '', saldo_pendiente: 0 }
    await cargarCreditos()
  } catch (err) {
    error.value = err.message || 'No se pudo guardar el cliente'
  }
}

async function aplicarCargo(clienteId) {
  error.value = ''
  mensaje.value = ''
  const monto = Number(cargosForm.value[clienteId]?.monto || 0)
  try {
    await agregarCargoCredito(clienteId, { monto })
    mensaje.value = 'Nueva venta fiada sumada al saldo.'
    cargosForm.value[clienteId] = { monto: 0 }
    await cargarCreditos()
  } catch (err) {
    error.value = err.message || 'No se pudo registrar el cargo'
  }
}

async function aplicarAbono(clienteId) {
  error.value = ''
  mensaje.value = ''
  const datos = abonosForm.value[clienteId]
  try {
    await registrarAbonoCredito(clienteId, {
      monto: Number(datos.monto),
      nota: datos.nota || null,
    })
    mensaje.value = 'Abono aplicado correctamente.'
    abonosForm.value[clienteId] = { monto: 0, nota: '' }
    await cargarCreditos()
  } catch (err) {
    error.value = err.message || 'No se pudo aplicar el abono'
  }
}

onMounted(cargarCreditos)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Ventas a crédito y abonos</h1>
        <p>Registra clientes con crédito pendiente, suma nuevas ventas fiadas y aplica abonos.</p>
      </div>
      <div class="total card">
        <span class="ico-wrap"><Icon name="coins" :size="22" /></span>
        <div><span class="stat-label">Cartera pendiente</span><div class="stat-value num">{{ dinero(totalCartera) }}</div></div>
      </div>
    </header>

    <div class="card form-card">
      <h2 class="card-title"><span class="ico-wrap"><Icon name="user" :size="19" /></span> Nuevo cliente con crédito</h2>
      <form class="form-grid" @submit.prevent="guardarCliente">
        <label class="field"><span>Nombre del cliente</span><input v-model="nuevoCliente.nombre_cliente" class="input" required /></label>
        <label class="field"><span>Teléfono</span><input v-model="nuevoCliente.telefono" class="input" placeholder="Opcional" /></label>
        <label class="field"><span>Dirección</span><input v-model="nuevoCliente.direccion" class="input" placeholder="Opcional" /></label>
        <label class="field"><span>Saldo inicial (MXN)</span><input v-model.number="nuevoCliente.saldo_pendiente" type="number" step="0.01" min="0" class="input" required /></label>
        <button type="submit" class="btn btn-primary"><Icon name="plus" :size="18" /> Agregar cliente</button>
      </form>
      <p v-if="mensaje" class="notice notice-ok" role="status"><Icon name="check" :size="18" /> {{ mensaje }}</p>
      <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>
    </div>

    <div v-if="cargando" class="grid-cards" aria-live="polite" aria-label="Cargando cartera">
      <div v-for="n in 3" :key="n" class="skeleton" style="min-height: 260px"></div>
    </div>

    <div v-else-if="clientes.length === 0" class="status-box">
      <Icon name="wallet" :size="28" />
      <strong>Sin clientes con crédito</strong>
      <p>Cuando registres el primero aparecerá aquí con su saldo y su formulario de abonos.</p>
    </div>

    <div v-else class="grid-cards">
      <article v-for="cliente in clientes" :key="cliente.id" class="card cliente-card">
        <div class="who">
          <span class="avatar" aria-hidden="true">{{ iniciales(cliente.nombre_cliente) }}</span>
          <div>
            <h3>{{ cliente.nombre_cliente }}</h3>
            <p class="contact"><Icon name="phone" :size="14" /> {{ cliente.telefono || 'Sin teléfono' }}</p>
            <p class="contact"><Icon name="pin" :size="14" /> {{ cliente.direccion || 'Sin dirección' }}</p>
          </div>
        </div>

        <div :class="['saldo', { clear: Number(cliente.saldo_pendiente) === 0 }]">
          <span>Saldo pendiente</span>
          <strong class="num">{{ dinero(cliente.saldo_pendiente) }}</strong>
        </div>

        <form class="cargo-row" @submit.prevent="aplicarCargo(cliente.id)">
          <input v-model.number="cargosForm[cliente.id].monto" type="number" step="0.01" min="0.01" class="input" placeholder="Nuevo fiado ($)" required />
          <button type="submit" class="btn btn-secondary"><Icon name="plus" :size="16" /> Sumar fiado</button>
        </form>

        <form class="abono-form" @submit.prevent="aplicarAbono(cliente.id)">
          <label class="field"><span>Monto del abono</span><input v-model.number="abonosForm[cliente.id].monto" type="number" step="0.01" min="0.01" class="input" required /></label>
          <label class="field"><span>Nota</span><input v-model="abonosForm[cliente.id].nota" class="input" placeholder="Opcional" /></label>
          <button type="submit" class="btn btn-primary btn-block"><Icon name="coins" :size="18" /> Registrar abono</button>
        </form>
      </article>
    </div>
  </section>
</template>

<style scoped>
.form-card { margin-bottom: 1.75rem; }
.total { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.4rem; }
.total .ico-wrap { width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center; background: var(--ink); color: var(--saffron); }
.total .stat-value { font-size: 1.7rem; }

.cliente-card { display: flex; flex-direction: column; gap: 1.1rem; }
.who { display: flex; gap: 0.9rem; align-items: center; }
.avatar { width: 52px; height: 52px; flex: none; display: grid; place-items: center; border-radius: 17px; background: linear-gradient(135deg, var(--ink-3), var(--ink)); color: var(--saffron); font-family: var(--font-display); font-weight: 800; font-size: 1.1rem; }
.who h3 { font-size: 1.15rem; font-weight: 700; margin-bottom: 0.2rem; }
.contact { display: flex; align-items: center; gap: 0.4rem; margin: 0; font-size: 0.84rem; color: var(--muted); }

.saldo { display: flex; justify-content: space-between; align-items: baseline; padding: 0.95rem 1.1rem; border-radius: var(--radius-sm); background: var(--saffron-soft); color: var(--warn); font-weight: 600; font-size: 0.88rem; }
.saldo strong { font-family: var(--font-display); font-size: 1.6rem; letter-spacing: -0.03em; color: var(--ink); }
.saldo.clear { background: var(--ok-soft); color: var(--ok); }

.cargo-row { display: grid; grid-template-columns: 1fr auto; gap: 0.5rem; }
.abono-form { display: grid; gap: 0.75rem; margin-top: auto; padding-top: 0.75rem; border-top: 1px dashed var(--line); }
</style>
