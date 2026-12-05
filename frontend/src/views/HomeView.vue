<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { RouterLink } from 'vue-router'
import Icon from '../components/Icon.vue'
import { obtenerAlertas, obtenerResumenReporte } from '../services/api'

const resumen = ref(null)
const alertas = ref({ bajo_stock: [], proximos_caducar: [] })
const cargando = ref(true)
const error = ref('')
const animado = ref({ valor: 0, cartera: 0, salud: 0 })
const anillo = ref(0)

const dinero = (n) => Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })
const fecha = (f) => String(f).slice(0, 10)
const inicial = (t) => String(t || '?').trim().charAt(0).toUpperCase()

const saludo = computed(() => {
  const h = new Date().getHours()
  return h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches'
})
const palabras = computed(() => saludo.value.split(' '))
const hoyTexto = new Date().toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long' })
const hoy = hoyTexto.charAt(0).toUpperCase() + hoyTexto.slice(1)

const total = computed(() => Number(resumen.value?.total_productos || 0))
const bajos = computed(() => Number(resumen.value?.productos_bajo_stock || 0))
const salud = computed(() => (total.value ? Math.round(((total.value - bajos.value) / total.value) * 100) : 100))
const porCaducar = computed(() => alertas.value.proximos_caducar.length)
const colorSalud = computed(() => (salud.value >= 80 ? 'var(--primary)' : salud.value >= 50 ? 'var(--saffron-2)' : 'var(--danger)'))
const CIRC = 2 * Math.PI * 54

function dias(f) {
  const d = Math.ceil((new Date(fecha(f) + 'T00:00:00') - new Date()) / 86400000)
  return Number.isNaN(d) ? null : d
}
function etiquetaDias(f) {
  const d = dias(f)
  if (d === null) return fecha(f)
  if (d < 0) return 'Vencido'
  if (d === 0) return 'Hoy'
  if (d === 1) return 'Mañana'
  return `En ${d} días`
}
const pctStock = (i) => Math.min(100, (Number(i.stock_actual) / Math.max(Number(i.stock_minimo), 1)) * 100)

function contar(destino) {
  const ini = performance.now()
  const paso = (t) => {
    const p = Math.min(1, (t - ini) / 1200)
    const e = 1 - Math.pow(1 - p, 3)
    animado.value = {
      valor: destino.valor * e,
      cartera: destino.cartera * e,
      salud: Math.round(destino.salud * e),
    }
    if (p < 1) requestAnimationFrame(paso)
  }
  requestAnimationFrame(paso)
}

async function cargarPanel() {
  cargando.value = true
  error.value = ''
  try {
    const [resData, alertData] = await Promise.all([obtenerResumenReporte(), obtenerAlertas(7)])
    resumen.value = resData
    alertas.value = alertData
    await nextTick()
    requestAnimationFrame(() => { anillo.value = salud.value })
    contar({
      valor: Number(resData.valor_inventario || 0),
      cartera: Number(resData.cartera_creditos_pendiente || 0),
      salud: salud.value,
    })
  } catch (err) {
    error.value = err.message || 'No se pudo cargar el resumen inicial'
  } finally {
    cargando.value = false
  }
}

onMounted(cargarPanel)
</script>

<template>
  <section class="container home">
    <!-- Hero -->
    <div class="hero">
      <svg class="shelf" viewBox="0 0 300 250" aria-hidden="true">
        <g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path pathLength="1" d="M10 100h280M10 172h280M10 244h280" style="--d: 0s" />
          <rect pathLength="1" class="gold" x="26" y="54" width="30" height="46" rx="6" style="--d: 0.1s" />
          <rect pathLength="1" x="64" y="66" width="44" height="34" rx="6" style="--d: 0.2s" />
          <rect pathLength="1" class="mint" x="118" y="46" width="36" height="54" rx="8" style="--d: 0.3s" />
          <rect pathLength="1" x="164" y="60" width="52" height="40" rx="7" style="--d: 0.4s" />
          <rect pathLength="1" class="gold" x="226" y="48" width="30" height="52" rx="6" style="--d: 0.5s" />
          <rect pathLength="1" x="28" y="126" width="52" height="46" rx="7" style="--d: 0.3s" />
          <rect pathLength="1" class="gold" x="90" y="110" width="34" height="62" rx="8" style="--d: 0.4s" />
          <rect pathLength="1" x="134" y="130" width="46" height="42" rx="7" style="--d: 0.5s" />
          <rect pathLength="1" class="mint" x="190" y="118" width="40" height="54" rx="8" style="--d: 0.6s" />
          <circle pathLength="1" cx="262" cy="152" r="18" style="--d: 0.7s" />
          <rect pathLength="1" class="mint" x="38" y="190" width="70" height="54" rx="7" style="--d: 0.6s" />
          <rect pathLength="1" x="118" y="198" width="40" height="46" rx="7" style="--d: 0.7s" />
          <rect pathLength="1" class="gold" x="168" y="182" width="34" height="62" rx="8" style="--d: 0.8s" />
          <rect pathLength="1" x="212" y="202" width="56" height="42" rx="7" style="--d: 0.9s" />
        </g>
      </svg>

      <div class="hero-copy">
        <span class="hero-tag"><span class="live" aria-hidden="true"></span>{{ hoy }}</span>
        <h1 :aria-label="saludo">
          <span v-for="(w, i) in palabras" :key="w" class="word" aria-hidden="true"><span :style="{ animationDelay: 0.12 + i * 0.1 + 's' }">{{ w }}</span></span>
        </h1>
        <p class="lead">Así está Abarrotes Izaguirre hoy: existencias, lotes por vencer y dinero por cobrar.</p>
        <div class="hero-actions">
          <RouterLink to="/movimientos" class="btn btn-accent btn-lg"><Icon name="swap" :size="18" /> Registrar movimiento</RouterLink>
          <RouterLink to="/inventario" class="btn btn-ghost-light btn-lg"><Icon name="box" :size="18" /> Ver inventario</RouterLink>
        </div>
        <div v-if="resumen" class="status">
          <span :class="['chip', bajos > 0 ? 'chip-red' : 'chip-ok']">
            <Icon :name="bajos > 0 ? 'alert' : 'check-circle'" :size="16" />
            {{ bajos === 0 ? 'Nada por reponer' : bajos + (bajos === 1 ? ' producto por reponer' : ' productos por reponer') }}
          </span>
          <span :class="['chip', porCaducar > 0 ? 'chip-warn' : 'chip-ok']">
            <Icon :name="porCaducar > 0 ? 'clock' : 'check-circle'" :size="16" />
            {{ porCaducar === 0 ? 'Nada por caducar' : porCaducar + (porCaducar === 1 ? ' lote por caducar' : ' lotes por caducar') }}
          </span>
        </div>
      </div>
    </div>

    <div v-if="cargando" class="kpis" aria-live="polite" aria-label="Cargando indicadores">
      <div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>
    </div>

    <div v-else-if="error" class="status-box status-error" role="alert">
      <Icon name="alert" :size="28" />
      <strong>No se pudo cargar el panel</strong>
      <p>{{ error }}</p>
      <button type="button" class="btn btn-primary" @click="cargarPanel"><Icon name="refresh" :size="18" /> Reintentar</button>
    </div>

    <template v-else-if="resumen">
      <div class="kpis">
        <!-- Valor -->
        <article class="kpi k-gold">
          <div class="kpi-head"><span class="kpi-label">Valor del inventario</span><span class="kpi-ico"><Icon name="trend" :size="20" /></span></div>
          <strong class="kpi-value num">{{ dinero(animado.valor) }}</strong>
          <div class="kpi-foot"><span>{{ total }} {{ total === 1 ? 'producto registrado' : 'productos registrados' }}</span></div>
        </article>

        <!-- Salud -->
        <article class="kpi k-health">
          <div class="kpi-head"><span class="kpi-label">Salud del inventario</span><span class="kpi-ico"><Icon name="shield" :size="20" /></span></div>
          <div class="health-body">
            <div class="ring" role="img" :aria-label="`${salud}% de los productos sobre su mínimo`">
              <svg viewBox="0 0 128 128" aria-hidden="true">
                <circle cx="64" cy="64" r="54" class="ring-bg" />
                <circle cx="64" cy="64" r="54" class="ring-fg" :style="{ stroke: colorSalud, strokeDasharray: CIRC, strokeDashoffset: CIRC * (1 - anillo / 100) }" />
              </svg>
              <strong class="ring-num num">{{ animado.salud }}<small>%</small></strong>
            </div>
            <div class="health-info">
              <strong class="num">{{ total - bajos }} de {{ total }}</strong>
              <span>productos sobre su mínimo</span>
            </div>
          </div>
          <div class="kpi-foot">
            <span>{{ bajos === 0 ? 'Sin stock bajo' : bajos + ' con stock bajo' }}</span>
            <RouterLink to="/inventario" class="kpi-link">Ver <Icon name="arrow" :size="15" /></RouterLink>
          </div>
        </article>

        <!-- Por cobrar -->
        <article class="kpi k-ink">
          <div class="kpi-head"><span class="kpi-label">Por cobrar a clientes</span><span class="kpi-ico"><Icon name="wallet" :size="20" /></span></div>
          <strong class="kpi-value num">{{ dinero(animado.cartera) }}</strong>
          <div class="kpi-foot">
            <span>Ventas a crédito pendientes</span>
            <RouterLink to="/creditos" class="kpi-link">Registrar abono <Icon name="arrow" :size="15" /></RouterLink>
          </div>
        </article>
      </div>

      <div class="alerts">
        <div class="card panel">
          <h2 class="card-title"><span class="ico-wrap"><Icon name="alert" :size="19" /></span> Hay que reponer <span class="count num">{{ alertas.bajo_stock.length }}</span></h2>
          <p v-if="alertas.bajo_stock.length === 0" class="empty"><Icon name="check" :size="18" /> Todo el catálogo está sobre su mínimo.</p>
          <ul v-else class="rows">
            <li v-for="(item, i) in alertas.bajo_stock" :key="item.id" :style="{ '--i': i }">
              <span class="avatar av-red" aria-hidden="true">{{ inicial(item.nombre) }}</span>
              <div class="row-main">
                <strong>{{ item.nombre }}</strong>
                <div class="mini" role="img" :aria-label="`${item.stock_actual} de ${item.stock_minimo}`"><i :style="{ transform: `scaleX(${pctStock(item) / 100})` }"></i></div>
                <span class="num">Mínimo {{ item.stock_minimo }}</span>
              </div>
              <span class="pill pill-danger num"><b>{{ item.stock_actual }}</b> und.</span>
            </li>
          </ul>
          <RouterLink to="/inventario" class="panel-link">Ir al inventario <Icon name="arrow" :size="16" /></RouterLink>
        </div>

        <div class="card panel">
          <h2 class="card-title"><span class="ico-wrap"><Icon name="clock" :size="19" /></span> Próximos a caducar <span class="count num">{{ alertas.proximos_caducar.length }}</span></h2>
          <p v-if="alertas.proximos_caducar.length === 0" class="empty"><Icon name="check" :size="18" /> No hay lotes por vencer en 7 días.</p>
          <ul v-else class="rows">
            <li v-for="(lote, i) in alertas.proximos_caducar" :key="lote.id" :style="{ '--i': i }">
              <span class="avatar av-warn" aria-hidden="true">{{ inicial(lote.producto?.nombre) }}</span>
              <div class="row-main">
                <strong>{{ lote.producto?.nombre }}</strong>
                <span class="num">{{ lote.cantidad_disponible }} und. · {{ fecha(lote.fecha_caducidad) }}</span>
              </div>
              <span :class="['pill num', dias(lote.fecha_caducidad) <= 2 ? 'pill-danger' : 'pill-warn']"><Icon name="clock" :size="14" /> {{ etiquetaDias(lote.fecha_caducidad) }}</span>
            </li>
          </ul>
          <RouterLink to="/movimientos" class="panel-link">Registrar merma <Icon name="arrow" :size="16" /></RouterLink>
        </div>
      </div>
    </template>
  </section>
</template>

<style scoped>
.home { padding-top: 1.25rem; }

/* ---------- Hero ---------- */
.hero { position: relative; overflow: hidden; margin-bottom: 1.25rem; padding: 3.25rem 3.25rem 3rem; border-radius: 32px; color: #fff; background: radial-gradient(46rem 26rem at 100% 0%, rgba(18, 125, 114, 0.55), transparent 70%), var(--ink); }
.hero-copy { position: relative; z-index: 1; max-width: 41rem; }

.shelf { position: absolute; right: 2.5rem; top: 50%; width: min(34rem, 46%); transform: translateY(-50%); color: rgba(255, 255, 255, 0.3); pointer-events: none; }
.shelf :is(path, rect, circle) { stroke-dasharray: 1; stroke-dashoffset: 1; animation: draw 1.4s var(--d, 0s) var(--ease) forwards; }
.shelf .gold { fill: var(--saffron); fill-opacity: 0; animation: draw 1.4s var(--d, 0s) var(--ease) forwards, tint 0.7s calc(var(--d, 0s) + 1.1s) ease forwards; }
.shelf .mint { fill: var(--mint); fill-opacity: 0; animation: draw 1.4s var(--d, 0s) var(--ease) forwards, tint 0.7s calc(var(--d, 0s) + 1.1s) ease forwards; }
@keyframes draw { to { stroke-dashoffset: 0; } }
@keyframes tint { to { fill-opacity: 0.32; } }

.hero-tag { display: inline-flex; align-items: center; gap: 0.6rem; padding: 0.45rem 1rem; border-radius: 999px; background: rgba(255, 255, 255, 0.1); color: #d6e9e5; font-size: 0.88rem; font-weight: 700; animation: fade-up 0.5s var(--ease) both; }
.live { position: relative; width: 9px; height: 9px; border-radius: 50%; background: var(--mint); }
.live::after { content: ''; position: absolute; inset: 0; border-radius: 50%; background: var(--mint); animation: ping 2s ease-out infinite; }
@keyframes ping { from { transform: scale(1); opacity: 0.7; } to { transform: scale(3); opacity: 0; } }

.hero h1 { display: flex; flex-wrap: wrap; column-gap: 0.26em; margin: 1.1rem 0 1rem; font-size: clamp(3.2rem, 7.5vw, 6.4rem); font-weight: 800; line-height: 1; letter-spacing: -0.03em; }
.hero h1::after { display: none; }
.word { display: inline-block; overflow: hidden; padding: 0 0.04em 0.14em; margin: 0 -0.04em -0.14em; }
.word > span { display: inline-block; animation: word-up 0.8s var(--ease) both; }
.word:last-child > span { color: var(--saffron); }
@keyframes word-up { from { transform: translateY(105%); } }
.lead { max-width: 33rem; color: #bcd8d3; font-size: clamp(1.02rem, 1.5vw, 1.18rem); line-height: 1.55; animation: fade-up 0.6s 0.4s var(--ease) both; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 1.8rem; animation: fade-up 0.6s 0.5s var(--ease) both; }
@keyframes fade-up { from { opacity: 0; transform: translateY(14px); } }

.status { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 1.6rem; animation: fade-up 0.6s 0.65s var(--ease) both; }
.chip { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.45rem 0.9rem; border-radius: 999px; font-size: 0.84rem; font-weight: 700; }
.chip-ok { background: rgba(46, 230, 166, 0.14); color: #7ff0c6; }
.chip-red { background: rgba(255, 106, 77, 0.2); color: #ffb3a5; }
.chip-warn { background: rgba(255, 176, 32, 0.18); color: #ffd27a; }

/* ---------- KPIs ---------- */
.kpis { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.1rem; margin-bottom: 1.25rem; }
.kpi { display: grid; grid-template-rows: auto 1fr auto; min-height: 232px; padding: 1.5rem; border-radius: 24px; background: var(--surface); border: 1px solid var(--line); transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease); animation: fade-up 0.6s var(--ease) both; }
.kpis > :nth-child(1) { animation-delay: 0.55s; }
.kpis > :nth-child(2) { animation-delay: 0.63s; }
.kpis > :nth-child(3) { animation-delay: 0.71s; }
@media (hover: hover) { .kpi:hover { transform: translateY(-4px); box-shadow: var(--shadow); } }

.kpi-head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.kpi-label { font-size: 0.95rem; font-weight: 700; color: var(--muted); }
.kpi-ico { width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 13px; background: var(--primary-soft); color: var(--primary); }
.kpi-value { align-self: center; font-family: var(--font-display); font-size: clamp(2.2rem, 3.4vw, 3.1rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1; overflow-wrap: anywhere; }
.kpi-foot { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding-top: 0.9rem; border-top: 1px solid var(--line); font-size: 0.86rem; color: var(--muted); }
.kpi-link { display: inline-flex; align-items: center; gap: 0.35rem; flex: none; color: var(--primary); font-weight: 700; text-decoration: none; }
.kpi-link svg { transition: transform 0.2s; }
.kpi-link:hover svg { transform: translateX(3px); }

.k-gold { background: var(--saffron); border-color: var(--saffron); color: var(--ink); }
.k-gold .kpi-ico { background: rgba(6, 47, 44, 0.12); color: var(--ink); }
.k-gold .kpi-label { color: rgba(6, 47, 44, 0.8); }
.k-gold .kpi-foot { border-color: rgba(6, 47, 44, 0.18); color: rgba(6, 47, 44, 0.8); }

.health-body { display: flex; align-items: center; gap: 1.25rem; }
.ring { position: relative; width: 116px; height: 116px; flex: none; }
.ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
.ring circle { fill: none; stroke-width: 11; }
.ring-bg { stroke: #e6eee9; }
.ring-fg { stroke-linecap: round; transition: stroke-dashoffset 1.4s 0.4s var(--ease), stroke 0.3s; }
.ring-num { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-family: var(--font-display); font-size: 1.9rem; font-weight: 800; letter-spacing: -0.03em; line-height: 1; }
.ring-num small { align-self: center; margin: 0.35rem 0 0 1px; font-size: 0.95rem; font-weight: 700; color: var(--muted); }
.health-info { display: flex; flex-direction: column; gap: 0.2rem; min-width: 0; }
.health-info strong { font-family: var(--font-display); font-size: 1.6rem; font-weight: 800; letter-spacing: -0.02em; line-height: 1.1; }
.health-info span { font-size: 0.9rem; color: var(--muted); }

.k-ink { background: var(--ink-2); border-color: var(--ink-2); color: #fff; }
.k-ink .kpi-ico { background: rgba(255, 255, 255, 0.12); color: var(--saffron); }
.k-ink .kpi-label { color: #b6d6d1; }
.k-ink .kpi-foot { border-color: rgba(255, 255, 255, 0.16); color: #a9cbc6; }
.k-ink .kpi-link { color: var(--saffron); }

/* ---------- Alertas ---------- */
.alerts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem; }
.panel { display: flex; flex-direction: column; border-radius: 24px; box-shadow: none; border-color: var(--line); animation: fade-up 0.6s 0.9s var(--ease) both; }
.alerts > :nth-child(2) { animation-delay: 1s; }
.count { margin-left: auto; padding: 0.1rem 0.75rem; border-radius: 999px; background: var(--paper); font-size: 0.9rem; }
.empty { display: flex; align-items: center; gap: 0.5rem; margin: 0; padding: 1rem; border-radius: var(--radius-sm); background: var(--ok-soft); color: var(--ok); font-weight: 600; }
.rows { list-style: none; margin: 0; padding: 0; }
.rows li { display: flex; align-items: center; gap: 0.9rem; padding: 0.9rem 0; border-bottom: 1px solid var(--line); animation: fade-up 0.5s calc(1.05s + var(--i) * 0.07s) var(--ease) both; }
.rows li:first-child { padding-top: 0; }
.avatar { width: 40px; height: 40px; flex: none; display: grid; place-items: center; border-radius: 12px; font-family: var(--font-display); font-size: 1.05rem; font-weight: 800; }
.av-red { background: var(--danger-soft); color: var(--danger); }
.av-warn { background: var(--warn-soft); color: var(--warn); }
.row-main { display: flex; flex-direction: column; gap: 0.25rem; min-width: 0; flex: 1; }
.row-main strong { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.row-main > span { font-size: 0.82rem; color: var(--muted); }
.mini { height: 6px; max-width: 220px; border-radius: 6px; background: #e3e7e0; overflow: hidden; }
.mini i { display: block; width: 100%; height: 100%; border-radius: 6px; background: var(--danger); transform-origin: left; animation: grow 0.9s 1.25s var(--ease) both; }
@keyframes grow { from { transform: scaleX(0); } }
.pill { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.8rem; border-radius: 999px; font-size: 0.8rem; font-weight: 700; white-space: nowrap; }
.pill b { font-family: var(--font-display); font-size: 1.1rem; }
.pill-danger { background: var(--danger-soft); color: var(--danger); }
.pill-warn { background: var(--warn-soft); color: var(--warn); }
.panel-link { display: inline-flex; align-items: center; gap: 0.4rem; margin-top: auto; padding-top: 1.1rem; color: var(--primary); font-weight: 700; font-size: 0.9rem; text-decoration: none; }
.panel-link svg { transition: transform 0.2s; }
.panel-link:hover svg { transform: translateX(3px); }

@media (max-width: 1100px) {
  .kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .k-health { grid-column: 1 / -1; order: 3; }
  .shelf { opacity: 0.6; }
}
@media (max-width: 860px) {
  .hero { padding: 2.5rem 1.5rem; border-radius: 26px; }
  .shelf { right: -3rem; width: 24rem; opacity: 0.35; }
}
@media (max-width: 700px) {
  .alerts { grid-template-columns: 1fr; }
  .hero-actions .btn { flex: 1; }
}
@media (max-width: 560px) {
  .kpis { grid-template-columns: 1fr; }
  .k-health { order: 0; grid-column: auto; }
  .kpi { min-height: 200px; }
}
</style>