<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Icon from '../components/Icon.vue'
import { obtenerProductos, obtenerMovimientos, registrarMovimiento, tienePermiso, getStoredUser } from '../services/api'

const route = useRoute()
const productos = ref([])
const movimientos = ref([])
const cargando = ref(false)
const error = ref('')
const aviso = ref('')
const ultimoTicket = ref(null)

const puedeRegistrarEntrada = computed(() => tienePermiso('registrar_entrada'))
const usuarioActual = computed(() => getStoredUser())

const tiposMov = {
  entrada: { icon: 'down', cls: 'badge-ok', label: 'Entrada' },
  salida: { icon: 'up', cls: 'badge-warn', label: 'Salida / Venta' },
  merma: { icon: 'trash', cls: 'badge-danger', label: 'Merma' },
}

const opciones = computed(() => {
  const todas = [
    { value: 'entrada', icon: 'down', label: 'Entrada', desc: 'Mercancía que llega' },
    { value: 'salida', icon: 'up', label: 'Salida / Venta', desc: 'Sale del mostrador' },
    { value: 'merma', icon: 'trash', label: 'Merma', desc: 'Dañado o perdido' },
  ]
  return puedeRegistrarEntrada.value ? todas : todas.filter((o) => o.value !== 'entrada')
})

const form = ref({
  producto_id: route.query.productoId ? Number(route.query.productoId) : '',
  tipo: tienePermiso('registrar_entrada') ? 'entrada' : 'salida',
  cantidad: 1,
  fecha_caducidad: '',
  motivo_merma: 'danado',
  observaciones: '',
})

const productoSeleccionado = computed(() =>
  productos.value.find((p) => Number(p.id) === Number(form.value.producto_id)) || null
)

const precioUnitario = computed(() => Number(productoSeleccionado.value?.precio || 0))
const cantidadValida = computed(() => Math.max(0, Number(form.value.cantidad || 0)))

const costoTotalEstimado = computed(() => cantidadValida.value * precioUnitario.value)

const stockActual = computed(() => Number(productoSeleccionado.value?.stock_actual ?? 0))
const stockProyectado = computed(() =>
  form.value.tipo === 'entrada' ? stockActual.value + cantidadValida.value : stockActual.value - cantidadValida.value
)
const sinStock = computed(() => form.value.tipo !== 'entrada' && stockProyectado.value < 0)
const tieneExtra = computed(() => form.value.tipo === 'entrada' || form.value.tipo === 'merma')
const puedeEnviar = computed(() => Boolean(productoSeleccionado.value) && cantidadValida.value >= 1)

const dinero = (n) =>
  Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })

function cambiarCantidad(delta) {
  form.value.cantidad = Math.max(1, Number(form.value.cantidad || 0) + delta)
}

function construirTicketDesdeMovimiento(mov, fallbackProducto = null) {
  const prod = mov.producto || fallbackProducto || productoSeleccionado.value
  const cantidad = Number(mov.cantidad ?? form.value.cantidad ?? 0)
  const precio = Number(prod?.precio ?? precioUnitario.value ?? 0)
  const total = cantidad * precio
  const fechaStr = mov.created_at
    ? String(mov.created_at).slice(0, 16).replace('T', ' ')
    : new Date().toISOString().slice(0, 16).replace('T', ' ')

  return {
    folio: `TKT-${String(mov.id || Date.now()).padStart(5, '0')}`,
    fecha: fechaStr,
    tipo: mov.tipo || form.value.tipo,
    productoNombre: prod?.nombre || `Producto #${mov.producto_id}`,
    categoria: prod?.categoria || 'General',
    cantidad,
    precioUnitario: precio,
    total,
    motivoMerma: mov.motivo_merma || null,
    observaciones: mov.observaciones || '',
    cajero: mov.usuario?.name || usuarioActual.value?.name || 'Cajero',
    rol: mov.usuario?.rol || usuarioActual.value?.rol || 'cajero',
  }
}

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
  const prodSnapshot = productoSeleccionado.value ? { ...productoSeleccionado.value } : null
  try {
    const payload = {
      producto_id: Number(form.value.producto_id),
      tipo: form.value.tipo,
      cantidad: Number(form.value.cantidad),
      fecha_caducidad:
        form.value.tipo === 'entrada' && form.value.fecha_caducidad
          ? form.value.fecha_caducidad
          : null,
      motivo_merma: form.value.tipo === 'merma' ? form.value.motivo_merma : null,
      observaciones: form.value.observaciones || null,
    }
    const creado = await registrarMovimiento(payload)
    ultimoTicket.value = construirTicketDesdeMovimiento(creado, prodSnapshot)
    aviso.value =
      form.value.tipo === 'salida'
        ? `Venta registrada por ${dinero(ultimoTicket.value.total)}. Ticket listo para descargar en PNG.`
        : 'Movimiento registrado y existencias actualizadas. Ticket listo para descargar en PNG.'
    form.value.cantidad = 1
    form.value.observaciones = ''
    await cargarDatos()
  } catch (err) {
    error.value = err.message || 'No se pudo registrar el movimiento'
  }
}

function abrirTicketDeFila(m) {
  const prod = productos.value.find((p) => Number(p.id) === Number(m.producto_id)) || m.producto
  ultimoTicket.value = construirTicketDesdeMovimiento(m, prod)
}

function descargarTicketPng() {
  const t = ultimoTicket.value
  if (!t) return

  const width = 460
  const height = 640
  const canvas = document.createElement('canvas')
  canvas.width = width
  canvas.height = height
  const ctx = canvas.getContext('2d')

  // Fondo tipo ticket térmico limpio
  ctx.fillStyle = '#ffffff'
  ctx.fillRect(0, 0, width, height)

  // Encabezado oscuro Abarrotes Izaguirre
  ctx.fillStyle = '#062f2c'
  ctx.fillRect(0, 0, width, 112)

  ctx.fillStyle = '#ffb020'
  ctx.font = 'bold 22px sans-serif'
  ctx.textAlign = 'center'
  ctx.fillText('ABARROTES IZAGUIRRE', width / 2, 46)

  ctx.fillStyle = '#d9f3ee'
  ctx.font = '13px sans-serif'
  ctx.fillText('Miscelánea · Comprobante de Operación', width / 2, 72)

  ctx.fillStyle = '#9ac4be'
  ctx.font = '12px monospace'
  ctx.fillText(`Folio: ${t.folio}`, width / 2, 95)

  let y = 145
  ctx.textAlign = 'left'
  ctx.fillStyle = '#11221f'
  ctx.font = '14px monospace'

  const lineaPunteada = (py) => {
    ctx.save()
    ctx.setLineDash([6, 6])
    ctx.strokeStyle = '#9fb5b0'
    ctx.beginPath()
    ctx.moveTo(28, py)
    ctx.lineTo(width - 28, py)
    ctx.stroke()
    ctx.restore()
  }

  const filaDato = (label, valor, py, boldVal = false) => {
    ctx.fillStyle = '#5c726d'
    ctx.font = '13px sans-serif'
    ctx.textAlign = 'left'
    ctx.fillText(label, 28, py)

    ctx.fillStyle = '#11221f'
    ctx.font = boldVal ? 'bold 14px monospace' : '14px monospace'
    ctx.textAlign = 'right'
    ctx.fillText(String(valor), width - 28, py)
  }

  const tipoTexto =
    t.tipo === 'salida' ? 'VENTA / SALIDA' : t.tipo === 'entrada' ? 'ENTRADA LOTE' : 'MERMA / PÉRDIDA'

  filaDato('Fecha:', t.fecha, y)
  y += 28
  filaDato('Tipo:', tipoTexto, y, true)
  y += 28
  filaDato('Atendió:', `${t.cajero} (${t.rol})`, y)
  y += 22

  lineaPunteada(y)
  y += 30

  ctx.fillStyle = '#5c726d'
  ctx.font = 'bold 12px sans-serif'
  ctx.textAlign = 'left'
  ctx.fillText('DETALLE DEL PRODUCTO', 28, y)
  y += 26

  ctx.fillStyle = '#11221f'
  ctx.font = 'bold 16px sans-serif'
  ctx.fillText(t.productoNombre.slice(0, 32), 28, y)
  y += 22

  ctx.fillStyle = '#5c726d'
  ctx.font = '13px sans-serif'
  ctx.fillText(`Categoría: ${t.categoria}`, 28, y)
  y += 30

  filaDato('Cantidad:', `${t.cantidad} und.`, y, true)
  y += 28
  filaDato('Precio unitario:', dinero(t.precioUnitario), y)
  y += 28

  if (t.motivoMerma) {
    filaDato('Motivo merma:', t.motivoMerma, y, true)
    y += 28
  }

  if (t.observaciones) {
    ctx.fillStyle = '#5c726d'
    ctx.font = '12px sans-serif'
    ctx.textAlign = 'left'
    ctx.fillText(`Nota: ${String(t.observaciones).slice(0, 44)}`, 28, y)
    y += 26
  }

  lineaPunteada(y)
  y += 38

  // Recuadro de total
  ctx.fillStyle = '#eef4ef'
  ctx.fillRect(28, y - 24, width - 56, 62)

  ctx.fillStyle = '#062f2c'
  ctx.font = 'bold 15px sans-serif'
  ctx.textAlign = 'left'
  ctx.fillText(t.tipo === 'salida' ? 'TOTAL DE LA VENTA' : 'IMPORTE TOTAL', 42, y + 12)

  ctx.fillStyle = '#0a8478'
  ctx.font = 'bold 24px monospace'
  ctx.textAlign = 'right'
  ctx.fillText(dinero(t.total), width - 42, y + 14)

  y += 78
  ctx.fillStyle = '#5c726d'
  ctx.font = '13px sans-serif'
  ctx.textAlign = 'center'
  ctx.fillText('¡Gracias por su compra en Abarrotes Izaguirre!', width / 2, y)

  const link = document.createElement('a')
  link.download = `ticket_${t.folio.toLowerCase()}.png`
  link.href = canvas.toDataURL('image/png')
  link.click()
}

onMounted(cargarDatos)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Entradas, salidas y mermas</h1>
        <p>Registra ventas en mostrador, entradas con lote FIFO y mermas. Cada movimiento genera su ticket en PNG.</p>
      </div>
    </header>

    <div class="layout">
      <!-- Formulario -->
      <form class="card form" @submit.prevent="enviarMovimiento">
        <div class="block">
          <span class="lbl">1 · Tipo de movimiento</span>
          <div class="types" role="radiogroup" aria-label="Tipo de movimiento" :style="{ '--n': opciones.length }">
            <label v-for="o in opciones" :key="o.value" :class="['type', 't-' + o.value, { on: form.tipo === o.value }]">
              <input v-model="form.tipo" type="radio" :value="o.value" />
              <span class="type-ico"><Icon :name="o.icon" :size="20" /></span>
              <span class="type-txt"><b>{{ o.label }}</b><small>{{ o.desc }}</small></span>
            </label>
          </div>
        </div>

        <div class="block">
          <label class="lbl" for="mv-producto">2 · Producto</label>
          <select id="mv-producto" v-model="form.producto_id" class="select" required>
            <option v-for="p in productos" :key="p.id" :value="p.id">
              {{ p.nombre }} · {{ dinero(p.precio) }} c/u (stock: {{ p.stock_actual }})
            </option>
          </select>
        </div>

        <div class="block">
          <span class="lbl">3 · Detalles</span>
          <div class="fields">
            <div class="field">
              <label for="mv-cant">Cantidad</label>
              <div class="stepper">
                <button type="button" aria-label="Quitar una unidad" :disabled="cantidadValida <= 1" @click="cambiarCantidad(-1)">−</button>
                <input id="mv-cant" v-model.number="form.cantidad" type="number" min="1" inputmode="numeric" required />
                <button type="button" aria-label="Agregar una unidad" @click="cambiarCantidad(1)">+</button>
              </div>
            </div>

            <div v-if="form.tipo === 'entrada'" class="field">
              <label for="mv-cad">Fecha de caducidad</label>
              <input id="mv-cad" v-model="form.fecha_caducidad" type="date" class="input" />
            </div>

            <div v-if="form.tipo === 'merma'" class="field">
              <label for="mv-motivo">Motivo de la merma</label>
              <select id="mv-motivo" v-model="form.motivo_merma" class="select">
                <option value="danado">Dañado</option>
                <option value="caducado">Caducado</option>
                <option value="extraviado">Extraviado</option>
              </select>
            </div>

            <div :class="['field', { wide: tieneExtra }]">
              <label for="mv-obs">Observaciones</label>
              <input id="mv-obs" v-model="form.observaciones" class="input" placeholder="Opcional" />
            </div>
          </div>
        </div>

        <p v-if="sinStock" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> Solo hay {{ stockActual }} en existencia. Reduce la cantidad.</p>
        <p v-if="aviso" class="notice notice-ok" role="status"><Icon name="check" :size="18" /> {{ aviso }}</p>
        <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>

        <!-- Visible solo en móvil: el botón principal vive en el resumen en escritorio -->
        <button type="submit" class="submit submit-mobile" :disabled="!puedeEnviar">
          <Icon name="check" :size="18" />
          {{ form.tipo === 'salida' ? `Cobrar ${dinero(costoTotalEstimado)}` : `Registrar ${form.tipo}` }}
        </button>
      </form>

      <!-- Resumen -->
      <aside class="side">
        <div class="summary">
          <span class="s-kicker">Resumen</span>
          <h2 class="s-name">{{ productoSeleccionado?.nombre || 'Selecciona un producto' }}</h2>
          <span :class="['badge', tiposMov[form.tipo]?.cls]"><Icon :name="tiposMov[form.tipo]?.icon" :size="14" /> {{ tiposMov[form.tipo]?.label }}</span>

          <dl class="s-rows">
            <div><dt>Precio unitario</dt><dd class="num">{{ dinero(precioUnitario) }}</dd></div>
            <div><dt>Cantidad</dt><dd class="num">× {{ cantidadValida }}</dd></div>
            <div>
              <dt>Existencias</dt>
              <dd class="num">{{ stockActual }} <span class="arrow">→</span> <b :class="{ bad: sinStock }">{{ productoSeleccionado ? stockProyectado : '—' }}</b></dd>
            </div>
          </dl>

          <div class="s-total">
            <span>{{ form.tipo === 'salida' ? 'Total a cobrar' : 'Importe estimado' }}</span>
            <strong class="num">{{ dinero(costoTotalEstimado) }}</strong>
          </div>

          <button type="button" class="submit submit-desktop" :disabled="!puedeEnviar" @click="enviarMovimiento">
            <Icon name="check" :size="18" />
            {{ form.tipo === 'salida' ? 'Cobrar y registrar venta' : `Registrar ${form.tipo}` }}
          </button>
        </div>

        <div v-if="ultimoTicket" class="ticket">
          <div class="ticket-top">
            <span class="ticket-ico"><Icon name="receipt" :size="20" /></span>
            <div>
              <strong>Ticket {{ ultimoTicket.folio }}</strong>
              <small>{{ ultimoTicket.productoNombre }} · {{ ultimoTicket.cantidad }} und.</small>
            </div>
          </div>
          <div class="ticket-total"><span>Total</span><strong class="num">{{ dinero(ultimoTicket.total) }}</strong></div>
          <button type="button" class="btn btn-secondary ticket-btn" @click="descargarTicketPng">
            <Icon name="receipt" :size="18" /> Descargar PNG
          </button>
        </div>
      </aside>
    </div>

    <!-- Historial -->
    <div v-if="cargando" class="skeleton" style="min-height: 280px; margin-top: 1.25rem" aria-live="polite" aria-label="Cargando historial"></div>

    <div v-else class="card history">
      <h2 class="card-title">
        <span class="ico-wrap"><Icon name="clock" :size="19" /></span> Bitácora e historial
        <span class="count num">{{ movimientos.length }}</span>
      </h2>
      <div v-if="movimientos.length === 0" class="status-box">
        <strong>Aún no hay movimientos</strong>
        <p>Registra una entrada o salida para empezar el historial.</p>
      </div>
      <div v-else class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Producto</th>
              <th>Tipo</th>
              <th class="r">Cant.</th>
              <th class="r">Importe</th>
              <th>Usuario</th>
              <th>Detalle</th>
              <th class="r">Ticket</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in movimientos" :key="m.id">
              <td class="num muted nowrap">{{ String(m.created_at || '').slice(0, 16).replace('T', ' ') }}</td>
              <td class="strong">{{ m.producto?.nombre || `Producto #${m.producto_id}` }}</td>
              <td>
                <span :class="['badge', tiposMov[m.tipo]?.cls]">
                  <Icon :name="tiposMov[m.tipo]?.icon || 'swap'" :size="14" />
                  {{ tiposMov[m.tipo]?.label || m.tipo }}
                </span>
              </td>
              <td class="num r strong">{{ m.cantidad }}</td>
              <td class="num r strong">
                {{ dinero(Number(m.cantidad || 0) * Number(m.producto?.precio ?? productos.find(p => Number(p.id) === Number(m.producto_id))?.precio ?? 0)) }}
              </td>
              <td class="muted">{{ m.usuario ? `${m.usuario.name} (${m.usuario.rol})` : 'Sistema' }}</td>
              <td class="muted">{{ m.motivo_merma ? `Merma: ${m.motivo_merma}` : (m.observaciones || '—') }}</td>
              <td class="r">
                <button type="button" class="tbtn" @click="abrirTicketDeFila(m)">
                  <Icon name="receipt" :size="15" /> Ver
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</template>

<style scoped>
.layout { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 1.25rem; align-items: start; }

/* ---------- Formulario ---------- */
.form { display: flex; flex-direction: column; gap: 1.6rem; padding: 1.75rem; border-radius: 24px; box-shadow: none; }
.block { display: flex; flex-direction: column; gap: 0.65rem; }
.lbl { font-size: 0.82rem; font-weight: 800; letter-spacing: 0.02em; color: var(--muted); }

.types { display: grid; grid-template-columns: repeat(var(--n), minmax(0, 1fr)); gap: 0.75rem; }
.type { position: relative; display: flex; align-items: center; gap: 0.8rem; padding: 0.95rem 1rem; border: 1.5px solid var(--line); border-radius: 16px; background: #fff; cursor: pointer; transition: border-color 0.18s, background-color 0.18s, box-shadow 0.18s; }
.type:hover { border-color: #b4c7bf; }
.type input { position: absolute; opacity: 0; pointer-events: none; }
.type:focus-within { box-shadow: 0 0 0 3px rgba(10, 132, 120, 0.25); }
.type-ico { width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 12px; background: var(--paper); color: var(--muted); transition: background-color 0.18s, color 0.18s; }
.type-txt { display: flex; flex-direction: column; min-width: 0; line-height: 1.25; }
.type-txt b { font-size: 0.95rem; font-weight: 800; color: var(--ink); }
.type-txt small { font-size: 0.78rem; color: var(--muted); }
.type.on { border-color: var(--primary); background: #f3fbf8; }
.type.on .type-ico { background: var(--primary); color: #fff; }
.type.t-salida.on { border-color: var(--saffron-2); background: #fff9ec; }
.type.t-salida.on .type-ico { background: var(--saffron); color: var(--ink); }
.type.t-merma.on { border-color: var(--danger); background: #fff6f4; }
.type.t-merma.on .type-ico { background: var(--danger); color: #fff; }

.fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
.field { display: flex; flex-direction: column; gap: 0.4rem; }
.field.wide { grid-column: 1 / -1; }
.field label { font-size: 0.82rem; font-weight: 700; color: var(--ink-2); }

.stepper { display: flex; align-items: stretch; height: 48px; border: 1.5px solid var(--line); border-radius: var(--radius-sm); background: #f8fbf9; overflow: hidden; transition: border-color 0.2s, box-shadow 0.2s; }
.stepper:focus-within { border-color: var(--primary); box-shadow: 0 0 0 4px rgba(10, 132, 120, 0.16); background: #fff; }
.stepper button { width: 48px; flex: none; border: 0; background: transparent; font-size: 1.4rem; font-weight: 600; line-height: 1; color: var(--primary); cursor: pointer; transition: background-color 0.15s; }
.stepper button:hover:not(:disabled) { background: var(--primary-soft); }
.stepper button:disabled { color: #b4c2bd; cursor: not-allowed; }
.stepper input { flex: 1; min-width: 0; border: 0; background: transparent; text-align: center; font-size: 1.05rem; font-weight: 800; font-family: var(--font-display); color: var(--ink); -moz-appearance: textfield; appearance: textfield; }
.stepper input:focus { outline: none; }
.stepper input::-webkit-outer-spin-button, .stepper input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

.form .notice { margin-top: 0; }

/* ---------- Resumen ---------- */
.side { position: sticky; top: 84px; display: flex; flex-direction: column; gap: 1rem; }
.summary { display: flex; flex-direction: column; align-items: flex-start; gap: 0.7rem; padding: 1.6rem; border-radius: 24px; background: var(--ink-2); color: #fff; }
.s-kicker { font-size: 0.78rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: var(--saffron); }
.s-name { font-size: 1.45rem; font-weight: 800; letter-spacing: -0.02em; line-height: 1.15; overflow-wrap: anywhere; }
.s-rows { width: 100%; margin: 0.6rem 0 0; display: flex; flex-direction: column; }
.s-rows > div { display: flex; justify-content: space-between; align-items: baseline; gap: 1rem; padding: 0.7rem 0; border-top: 1px solid rgba(255, 255, 255, 0.12); font-size: 0.92rem; }
.s-rows dt { color: #a9cbc6; }
.s-rows dd { margin: 0; font-weight: 700; }
.arrow { margin: 0 0.15rem; color: #7fa9a3; }
.s-rows b { color: var(--mint); }
.s-rows b.bad { color: #ff9b8a; }
.s-total { width: 100%; display: flex; flex-direction: column; gap: 0.25rem; margin-top: 0.4rem; padding: 1.1rem 0 0.3rem; border-top: 1px solid rgba(255, 255, 255, 0.12); }
.s-total span { font-size: 0.86rem; font-weight: 700; color: #a9cbc6; }
.s-total strong { font-family: var(--font-display); font-size: clamp(2.2rem, 4vw, 2.9rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1; color: #fff; }

.submit { display: inline-flex; align-items: center; justify-content: center; gap: 0.55rem; width: 100%; min-height: 52px; padding: 0 1.25rem; border: 0; border-radius: 14px; font-family: inherit; font-size: 1rem; font-weight: 800; cursor: pointer; transition: transform 0.15s var(--ease), background-color 0.2s, opacity 0.2s; }
.submit:active:not(:disabled) { transform: scale(0.985); }
.submit:disabled { opacity: 0.45; cursor: not-allowed; }
.submit-desktop { margin-top: 0.8rem; background: var(--saffron); color: var(--ink); }
.submit-desktop:hover:not(:disabled) { background: #ffc13d; }
.submit-mobile { display: none; background: var(--primary); color: #fff; }
.submit-mobile:hover:not(:disabled) { background: var(--primary-hover); }

.ticket { padding: 1.25rem 1.4rem; border: 1.5px dashed #9fc4bc; border-radius: 20px; background: #f3fbf8; animation: fade-in 0.35s ease both; }
.ticket-top { display: flex; align-items: center; gap: 0.8rem; }
.ticket-top div { display: flex; flex-direction: column; min-width: 0; }
.ticket-top small { color: var(--muted); font-size: 0.82rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ticket-ico { width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 12px; background: var(--primary-soft); color: var(--primary); }
.ticket-total { display: flex; justify-content: space-between; align-items: baseline; margin: 1rem 0; padding: 0.8rem 0; border-block: 1px dashed #9fc4bc; }
.ticket-total span { font-weight: 700; color: var(--muted); }
.ticket-total strong { font-family: var(--font-display); font-size: 1.5rem; font-weight: 800; color: var(--primary); }
.ticket-btn { width: 100%; justify-content: center; }

/* ---------- Historial ---------- */
.history { margin-top: 1.25rem; padding: 1.75rem; border-radius: 24px; box-shadow: none; }
.count { margin-left: auto; padding: 0.1rem 0.75rem; border-radius: 999px; background: var(--paper); font-size: 0.9rem; }
.table-wrap { overflow-x: auto; margin: 0 -0.5rem; }
.table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.table th { padding: 0.7rem 0.75rem; text-align: left; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.03em; text-transform: uppercase; color: var(--muted); background: var(--paper); white-space: nowrap; }
.table th:first-child { border-radius: 10px 0 0 10px; }
.table th:last-child { border-radius: 0 10px 10px 0; }
.table td { padding: 0.85rem 0.75rem; border-bottom: 1px solid var(--line); }
.table tbody tr { transition: background-color 0.15s; }
.table tbody tr:hover { background: #f6f9f6; }
.table tbody tr:last-child td { border-bottom: 0; }
.r { text-align: right !important; }
.muted { color: var(--muted); }
.strong { font-weight: 700; }
.nowrap { white-space: nowrap; }
.tbtn { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.75rem; border: 1.5px solid var(--line); border-radius: 10px; background: #fff; color: var(--ink-2); font-family: inherit; font-size: 0.82rem; font-weight: 700; cursor: pointer; transition: border-color 0.15s, color 0.15s, background-color 0.15s; }
.tbtn:hover { border-color: var(--primary); color: var(--primary); background: var(--primary-soft); }

@media (max-width: 1000px) {
  .layout { grid-template-columns: 1fr; }
  .side { position: static; }
  .submit-mobile { display: inline-flex; }
  .submit-desktop { display: none; }
}
@media (max-width: 640px) {
  .form, .history { padding: 1.25rem; }
  .types { grid-template-columns: 1fr; }
  .fields { grid-template-columns: 1fr; }
}
</style>