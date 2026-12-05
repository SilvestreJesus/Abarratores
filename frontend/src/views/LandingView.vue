<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { RouterLink } from 'vue-router'
import Icon from '../components/Icon.vue'
import LogoMark from '../components/LogoMark.vue'
import { getToken } from '../services/api'

const autenticado = computed(() => Boolean(getToken()))
const destino = computed(() => (autenticado.value ? '/panel' : '/login'))
const scrolled = ref(false)

const destacadas = [
  { icon: 'layers', visual: 'lotes', titulo: 'Inventario con lógica FIFO', texto: 'Cada entrada crea un lote con su fecha de caducidad. Las salidas y mermas descuentan siempre el lote más antiguo, sin que tengas que pensarlo.' },
  { icon: 'bars', visual: 'barras', titulo: 'Reportes y corte de caja', texto: 'Ventas, abonos, mermas y valor del inventario por día, con control por proveedor y exportación a CSV.' },
]

const funciones = [
  { icon: 'bell', titulo: 'Alertas de stock mínimo', texto: 'Define el mínimo de cada producto y mira de un vistazo qué hay que reponer.' },
  { icon: 'clock', titulo: 'Control de caducidad', texto: 'Los lotes que vencen en los próximos 7 días aparecen en tu panel antes de volverse merma.' },
  { icon: 'wallet', titulo: 'Créditos y abonos', texto: 'Registra ventas fiadas, aplica abonos y sabe en todo momento cuánto te deben.' },
  { icon: 'shield', titulo: 'Roles y permisos', texto: 'Administrador, cajero y almacenista: cada quien ve y hace solo lo que le corresponde.' },
  { icon: 'receipt', titulo: 'Bitácora de movimientos', texto: 'Cada entrada, salida y merma queda registrada con usuario y fecha.' },
]

const pasos = [
  { n: 1, icon: 'down', titulo: 'Registra tu mercancía', texto: 'Da de alta tus productos y captura las entradas con proveedor y fecha de caducidad.' },
  { n: 2, icon: 'swap', titulo: 'Vende y controla', texto: 'Registra salidas, ventas a crédito y mermas. Cada movimiento queda guardado con usuario y fecha.' },
  { n: 3, icon: 'trend', titulo: 'Revisa y decide', texto: 'Consulta alertas, cartera por cobrar y el corte del día para reponer a tiempo.' },
]

const roles = [
  { icon: 'shield', titulo: 'Administrador / Dueño', texto: 'Acceso total al negocio.', puntos: ['Usuarios y roles', 'Reportes y corte de caja', 'Productos, créditos e inventario'] },
  { icon: 'wallet', titulo: 'Cajero / Vendedor', texto: 'Pensado para el mostrador.', puntos: ['Consulta de precios y existencias', 'Ventas a crédito y abonos', 'Salidas y mermas'] },
  { icon: 'box', titulo: 'Almacenista', texto: 'Pensado para la bodega.', puntos: ['Entradas por proveedor con caducidad', 'Alta y edición de productos', 'Control de salidas'] },
]

function irA(id) {
  document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

let ticking = false
function alScroll() {
  if (ticking) return
  ticking = true
  requestAnimationFrame(() => {
    scrolled.value = window.scrollY > 12
    ticking = false
  })
}

onMounted(() => {
  window.addEventListener('scroll', alScroll, { passive: true })
  alScroll()
})
onBeforeUnmount(() => window.removeEventListener('scroll', alScroll))
</script>

<template>
  <div class="landing">
    <header :class="['nav', { scrolled }]">
      <div class="nav-in">
        <RouterLink to="/" class="brand" aria-label="Abarrotes Izaguirre">
          <LogoMark :size="38" />
          <span class="brand-text">
            <span class="brand-name">Izaguirre</span>
            <span class="brand-sub">Abarrotes y miscelánea</span>
          </span>
        </RouterLink>

        <nav class="nav-links" aria-label="Secciones">
          <a href="#funciones" @click.prevent="irA('funciones')">Funciones</a>
          <a href="#como-funciona" @click.prevent="irA('como-funciona')">Cómo funciona</a>
          <a href="#roles" @click.prevent="irA('roles')">Roles</a>
        </nav>

        <RouterLink :to="destino" class="btn btn-accent btn-sm">{{ autenticado ? 'Ir al panel' : 'Iniciar sesión' }}</RouterLink>
      </div>
    </header>

    <!-- Hero -->
    <section class="hero">
      <div class="hero-in">
        <div class="hero-copy">
          <h1>Tu negocio,<br /><span class="gold">siempre bajo control.</span></h1>
          <p class="sub">Inventario por lotes, alertas de caducidad, créditos a clientes y corte de caja. Todo en un solo lugar, simple de usar desde el mostrador.</p>
          <div class="hero-cta">
            <RouterLink :to="destino" class="btn btn-accent btn-lg">{{ autenticado ? 'Ir a mi panel' : 'Entrar al sistema' }} <Icon name="arrow" :size="18" /></RouterLink>
            <a href="#funciones" class="btn btn-ghost-light btn-lg" @click.prevent="irA('funciones')">Conocer más</a>
          </div>
          <ul class="points">
            <li><Icon name="check-circle" :size="18" /> Inventario FIFO</li>
            <li><Icon name="check-circle" :size="18" /> Alertas de caducidad</li>
            <li><Icon name="check-circle" :size="18" /> Créditos y abonos</li>
          </ul>
        </div>

        <div class="mock" role="img" aria-label="Vista de ejemplo del panel de control">
          <div class="mock-bar">
            <i></i><i></i><i></i>
            <span>Panel · Abarrotes Izaguirre</span>
            <em>Vista de ejemplo</em>
          </div>
          <div class="mock-body">
            <div class="m-kpis">
              <div class="m-kpi m-main">
                <small>Valor del inventario</small>
                <strong class="num">$48,320.00</strong>
                <div class="m-track"><i></i></div>
                <small class="m-foot">92% de productos sobre su mínimo</small>
              </div>
              <div class="m-side">
                <div class="m-kpi m-red"><small>Con stock bajo</small><strong class="num">3</strong></div>
                <div class="m-kpi"><small>Por cobrar</small><strong class="num">$2,150.00</strong></div>
              </div>
            </div>
            <div class="m-lists">
              <div class="m-list">
                <h4>Hay que reponer</h4>
                <p><span>Leche entera 1 L</span><b class="r">4 und.</b></p>
                <p><span>Huevo blanco 30 pzas</span><b class="r">2 und.</b></p>
                <p><span>Aceite vegetal 1 L</span><b class="r">3 und.</b></p>
              </div>
              <div class="m-list">
                <h4>Próximos a caducar</h4>
                <p><span>Yogurt natural 1 kg</span><b class="o">Mañana</b></p>
                <p><span>Jamón de pavo 250 g</span><b class="o">En 3 días</b></p>
                <p><span>Pan de caja</span><b class="o">En 5 días</b></p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Funciones -->
    <section id="funciones" class="section">
      <div class="head">
        <h2>Todo lo que necesitas para llevar tu negocio</h2>
        <p>Sin hojas de cálculo ni cuadernos. Cada pantalla resuelve una tarea del día a día.</p>
      </div>

      <div class="grid">
        <article v-for="(f, i) in destacadas" :key="f.titulo" :class="['feat', 'feat-big', i === 0 ? 'f-dark' : 'f-gold']">
          <div class="feat-text">
            <span class="f-ico"><Icon :name="f.icon" :size="22" /></span>
            <h3>{{ f.titulo }}</h3>
            <p>{{ f.texto }}</p>
          </div>
          <div v-if="f.visual === 'lotes'" class="viz lotes" aria-hidden="true">
            <div><b>Lote 1</b><i style="--w: 78%"></i><em>Sale primero</em></div>
            <div><b>Lote 2</b><i style="--w: 52%"></i></div>
            <div><b>Lote 3</b><i style="--w: 30%"></i></div>
          </div>
          <div v-else class="viz barras" aria-hidden="true">
            <i style="--h: 38%"></i><i style="--h: 62%"></i><i style="--h: 48%"></i><i style="--h: 84%"></i><i style="--h: 70%"></i><i style="--h: 100%"></i><i style="--h: 76%"></i>
          </div>
        </article>

        <article v-for="f in funciones" :key="f.titulo" class="feat">
          <span class="f-ico"><Icon :name="f.icon" :size="22" /></span>
          <h3>{{ f.titulo }}</h3>
          <p>{{ f.texto }}</p>
        </article>
      </div>
    </section>

    <!-- Cómo funciona -->
    <section id="como-funciona" class="dark">
      <div class="dark-in">
        <div class="head">
          <h2>Tres pasos, cero complicaciones</h2>
        </div>
        <ol class="steps">
          <li v-for="p in pasos" :key="p.n" class="step">
            <div class="step-top">
              <span class="s-ico"><Icon :name="p.icon" :size="22" /></span>
              <span class="s-num">{{ p.n }}</span>
            </div>
            <h3>{{ p.titulo }}</h3>
            <p>{{ p.texto }}</p>
          </li>
        </ol>
      </div>
    </section>

    <!-- Roles -->
    <section id="roles" class="section">
      <div class="head">
        <h2>Cada persona, su acceso</h2>
        <p>Da a tu equipo solo las herramientas que necesita para trabajar.</p>
      </div>
      <div class="roles">
        <article v-for="r in roles" :key="r.titulo" class="role">
          <span class="f-ico"><Icon :name="r.icon" :size="22" /></span>
          <h3>{{ r.titulo }}</h3>
          <p class="r-sub">{{ r.texto }}</p>
          <ul>
            <li v-for="p in r.puntos" :key="p"><Icon name="check-circle" :size="18" /> {{ p }}</li>
          </ul>
        </article>
      </div>
    </section>

    <!-- Llamada final -->
    <section class="final">
      <div class="final-in">
        <h2>Listo para ordenar tu negocio</h2>
        <p>Inicia sesión y revisa cómo está tu inventario ahora mismo.</p>
        <RouterLink :to="destino" class="btn btn-lg final-btn">{{ autenticado ? 'Ir a mi panel' : 'Iniciar sesión' }} <Icon name="arrow" :size="18" /></RouterLink>
      </div>
    </section>

    <footer class="foot">
      <div class="foot-in">
        <span class="brand-sm"><LogoMark :size="28" /> Abarrotes Izaguirre</span>
        <span>Control de inventario para abarrotes y misceláneas.</span>
        <RouterLink :to="destino">{{ autenticado ? 'Panel' : 'Iniciar sesión' }}</RouterLink>
      </div>
    </footer>
  </div>
</template>

<style scoped>
.landing { overflow-x: clip; }
.gold { color: var(--saffron); }

/* ---------- Navegación ---------- */
.nav { position: fixed; top: 0; left: 0; right: 0; z-index: 50; transition: background-color 0.25s, box-shadow 0.25s; }
.nav.scrolled { background: var(--ink); box-shadow: 0 1px 0 rgba(255, 255, 255, 0.08); }
.nav-in { max-width: 1200px; height: 72px; margin: 0 auto; padding: 0 1.5rem; display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 1rem; }
.nav-in > .btn { justify-self: end; }
.brand { display: inline-flex; align-items: center; gap: 0.7rem; justify-self: start; color: #fff; text-decoration: none; }
.brand svg { flex: none; border-radius: 11px; }
.brand-text { display: flex; flex-direction: column; }
.brand-name { font-family: var(--font-display); font-weight: 800; font-size: 1.3rem; letter-spacing: -0.02em; line-height: 1; }
.brand-sub { margin-top: 0.25rem; font-size: 0.72rem; font-weight: 600; color: #a9d0ca; }
.nav-links { display: flex; gap: 0.25rem; }
.nav-links a { padding: 0.5rem 1rem; border-radius: 10px; font-size: 0.92rem; font-weight: 700; color: #d3e6e2; text-decoration: none; transition: background-color 0.15s, color 0.15s; }
.nav-links a:hover { background: rgba(255, 255, 255, 0.1); color: #fff; }

/* ---------- Hero ---------- */
.hero { position: relative; padding: 8.5rem 1.5rem 6rem; color: #fff; background: radial-gradient(60rem 36rem at 90% 0%, rgba(18, 125, 114, 0.55), transparent 70%), var(--ink); }
.hero-in { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr); align-items: center; gap: 3.5rem; }
.hero h1 { font-size: clamp(2.8rem, 5.4vw, 4.6rem); font-weight: 800; line-height: 1.02; letter-spacing: -0.03em; text-wrap: balance; }
.sub { max-width: 34rem; margin-top: 1.5rem; font-size: clamp(1.05rem, 1.6vw, 1.2rem); line-height: 1.55; color: #c3dcd8; }
.hero-cta { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-top: 2.1rem; }
.points { display: flex; flex-wrap: wrap; gap: 0.6rem 1.5rem; margin: 2.1rem 0 0; padding: 0; list-style: none; font-size: 0.92rem; font-weight: 600; color: #b3d2cd; }
.points li { display: inline-flex; align-items: center; gap: 0.45rem; }
.points svg { color: var(--mint); }

.hero-copy > *, .mock { animation: enter 0.6s var(--ease) both; }
.hero-copy > :nth-child(2) { animation-delay: 0.06s; }
.hero-copy > :nth-child(3) { animation-delay: 0.12s; }
.hero-copy > :nth-child(4) { animation-delay: 0.18s; }
.mock { animation-delay: 0.14s; }
@keyframes enter { from { opacity: 0; transform: translateY(14px); } }

/* Vista previa */
.mock { border-radius: 20px; overflow: hidden; background: #fff; color: var(--text); text-align: left; box-shadow: 0 0 0 1px rgba(255, 255, 255, 0.14), 0 40px 80px -30px rgba(0, 0, 0, 0.7); }
.mock-bar { display: flex; align-items: center; gap: 0.4rem; padding: 0.8rem 1rem; border-bottom: 1px solid var(--line); font-size: 0.75rem; font-weight: 600; color: var(--muted); }
.mock-bar i { width: 10px; height: 10px; border-radius: 50%; background: #ff5f57; }
.mock-bar i:nth-child(2) { background: #febc2e; }
.mock-bar i:nth-child(3) { background: #28c840; }
.mock-bar span { margin-left: 0.7rem; }
.mock-bar em { margin-left: auto; font-style: normal; padding: 0.15rem 0.65rem; border-radius: 999px; background: var(--saffron-soft); color: var(--warn); font-size: 0.68rem; font-weight: 800; }
.mock-body { display: flex; flex-direction: column; gap: 0.75rem; padding: 1.1rem; background: var(--paper); }
.m-kpis { display: grid; grid-template-columns: 1.4fr 1fr; gap: 0.75rem; }
.m-side { display: grid; gap: 0.75rem; }
.m-kpi { display: flex; flex-direction: column; justify-content: center; padding: 0.95rem 1.1rem; border-radius: 14px; background: #fff; border: 1px solid var(--line); }
.m-kpi small { font-size: 0.72rem; font-weight: 700; color: var(--muted); }
.m-kpi strong { margin-top: 0.15rem; font-family: var(--font-display); font-size: clamp(1.05rem, 2vw, 1.5rem); font-weight: 800; letter-spacing: -0.02em; line-height: 1.1; }
.m-main { background: var(--ink-2); border-color: var(--ink-2); color: #fff; }
.m-main small { color: #b6d6d1; }
.m-main strong { font-size: clamp(1.4rem, 2.8vw, 2rem); }
.m-track { height: 6px; margin-top: 0.7rem; border-radius: 6px; background: rgba(255, 255, 255, 0.16); overflow: hidden; }
.m-track i { display: block; width: 92%; height: 100%; border-radius: 6px; background: var(--saffron); }
.m-foot { margin-top: 0.4rem; font-size: 0.68rem !important; font-weight: 600 !important; }
.m-red { background: #fff6f4; border-color: #f2c6bd; }
.m-red strong { color: var(--danger); }
.m-lists { display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem; }
.m-list { padding: 0.9rem 1rem; border-radius: 14px; background: #fff; border: 1px solid var(--line); }
.m-list h4 { margin-bottom: 0.3rem; font-size: 0.84rem; font-weight: 700; }
.m-list p { display: flex; justify-content: space-between; gap: 0.5rem; padding: 0.45rem 0; border-top: 1px solid var(--line); font-size: 0.75rem; color: var(--muted); }
.m-list span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.m-list b { font-weight: 800; white-space: nowrap; }
.m-list b.r { color: var(--danger); }
.m-list b.o { color: var(--warn); }

/* ---------- Secciones ---------- */
.section { max-width: 1200px; margin: 0 auto; padding: 6.5rem 1.5rem 5.5rem; scroll-margin-top: 72px; }
.head { max-width: 42rem; margin: 0 auto 3rem; text-align: center; }
.head h2 { font-size: clamp(2rem, 4.2vw, 3.1rem); font-weight: 800; line-height: 1.08; letter-spacing: -0.03em; text-wrap: balance; color: var(--ink); }
.head p { margin-top: 1rem; font-size: 1.12rem; line-height: 1.55; color: var(--muted); }

.grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 1.1rem; }
.feat { grid-column: span 2; display: flex; flex-direction: column; gap: 0.55rem; padding: 1.75rem; border-radius: 22px; background: #fff; border: 1px solid var(--line); }
.feat-big { grid-column: span 3; flex-direction: row; align-items: center; justify-content: space-between; gap: 1.5rem; padding: 2rem; border: 0; }
.feat:nth-child(n+6) { grid-column: span 3; }
.feat-text { display: flex; flex-direction: column; gap: 0.55rem; flex: 1; min-width: 0; }
.feat h3 { margin-top: 0.8rem; font-size: 1.3rem; font-weight: 800; letter-spacing: -0.02em; line-height: 1.15; }
.feat p { font-size: 0.98rem; line-height: 1.55; color: var(--muted); }
.f-ico { width: 46px; height: 46px; flex: none; display: grid; place-items: center; border-radius: 14px; background: var(--primary-soft); color: var(--primary); }
.f-dark { background: var(--ink-2); color: #fff; }
.f-dark p { color: #b6d6d1; }
.f-dark .f-ico { background: var(--saffron); color: var(--ink); }
.f-gold { background: var(--saffron); color: var(--ink); }
.f-gold p { color: rgba(6, 47, 44, 0.8); }
.f-gold .f-ico { background: var(--ink-2); color: var(--saffron); }

.viz { flex: none; width: 42%; }
.lotes { display: flex; flex-direction: column; gap: 0.85rem; }
.lotes div { display: grid; grid-template-columns: 3.6rem 1fr; align-items: center; gap: 0.6rem; font-size: 0.8rem; color: #b6d6d1; }
.lotes b { font-weight: 700; }
.lotes i { display: block; height: 12px; width: var(--w); border-radius: 12px; background: var(--mint); }
.lotes div:nth-child(1) i { background: var(--saffron); }
.lotes em { grid-column: 2; margin-top: -0.4rem; font-style: normal; font-size: 0.72rem; font-weight: 800; color: var(--saffron); }
.barras { height: 130px; display: flex; align-items: flex-end; gap: 0.45rem; }
.barras i { flex: 1; height: var(--h); border-radius: 7px 7px 3px 3px; background: var(--ink-2); }
.barras i:nth-child(6) { background: #fff; }

/* Cómo funciona */
.dark { color: #fff; background: var(--ink-2); scroll-margin-top: 72px; }
.dark-in { max-width: 1200px; margin: 0 auto; padding: 6rem 1.5rem; }
.dark .head h2 { color: #fff; }
.steps { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.1rem; }
.step { padding: 1.75rem; border-radius: 22px; background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.12); }
.step-top { display: flex; align-items: center; justify-content: space-between; }
.s-ico { width: 46px; height: 46px; display: grid; place-items: center; border-radius: 14px; background: var(--saffron); color: var(--ink); }
.s-num { font-family: var(--font-display); font-size: 2.6rem; font-weight: 800; line-height: 1; color: rgba(255, 176, 32, 0.55); }
.step h3 { margin: 1.4rem 0 0.5rem; font-size: 1.3rem; font-weight: 800; letter-spacing: -0.02em; }
.step p { line-height: 1.55; color: #b6d6d1; }

/* Roles */
.roles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.1rem; }
.role { display: flex; flex-direction: column; padding: 1.75rem; border-radius: 22px; background: #fff; border: 1px solid var(--line); }
.role h3 { margin-top: 1.2rem; font-size: 1.3rem; font-weight: 800; letter-spacing: -0.02em; }
.r-sub { margin: 0.3rem 0 1.1rem; color: var(--muted); }
.role ul { list-style: none; margin: 0; padding: 1.1rem 0 0; display: flex; flex-direction: column; gap: 0.7rem; border-top: 1px solid var(--line); }
.role li { display: flex; align-items: flex-start; gap: 0.6rem; font-size: 0.95rem; font-weight: 600; }
.role li svg { flex: none; margin-top: 0.1rem; color: var(--primary); }

/* Final */
.final { max-width: 1200px; margin: 0 auto 5.5rem; padding: 0 1.5rem; }
.final-in { padding: 4.5rem 1.5rem; border-radius: 28px; text-align: center; color: var(--ink); background: var(--saffron); }
.final h2 { font-size: clamp(2rem, 4.2vw, 3.1rem); font-weight: 800; letter-spacing: -0.03em; line-height: 1.08; text-wrap: balance; }
.final p { margin: 1rem 0 2rem; font-size: 1.12rem; color: rgba(6, 47, 44, 0.85); }
.final-btn { background: var(--ink); color: #fff; }
.final-btn:hover { background: var(--ink-2); }

.foot { background: var(--ink); color: #a9d0ca; }
.foot-in { max-width: 1200px; margin: 0 auto; padding: 1.6rem 1.5rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1.5rem; font-size: 0.88rem; }
.foot-in a { color: var(--saffron); font-weight: 700; text-decoration: none; }
.foot-in a:hover { text-decoration: underline; }
.brand-sm { display: inline-flex; align-items: center; gap: 0.6rem; font-family: var(--font-display); font-weight: 800; font-size: 1.05rem; color: #fff; }
.brand-sm svg { border-radius: 8px; }

@media (max-width: 1000px) {
  .hero { padding: 7rem 1.25rem 4.5rem; }
  .hero-in { grid-template-columns: 1fr; gap: 3rem; }
  .sub { max-width: 40rem; }
  .grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .feat, .feat:nth-child(n+6) { grid-column: span 1; }
  .feat-big { grid-column: 1 / -1; }
  .steps, .roles { grid-template-columns: 1fr; }
}
@media (max-width: 760px) {
  .nav-links, .brand-sub { display: none; }
  .nav-in { grid-template-columns: 1fr auto; }
  .section { padding: 4.5rem 1.25rem 3.5rem; }
  .dark-in { padding: 4.5rem 1.25rem; }
  .grid { grid-template-columns: 1fr; }
  .feat-big { flex-direction: column; align-items: stretch; }
  .viz { width: 100%; }
}
@media (max-width: 520px) {
  .m-kpis, .m-lists { grid-template-columns: 1fr; }
  .final-in { padding: 3.5rem 1.25rem; border-radius: 22px; }
}
@media (prefers-reduced-motion: reduce) {
  .hero-copy > *, .mock { animation: none; }
}
</style>
