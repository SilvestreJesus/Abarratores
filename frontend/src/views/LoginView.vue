<script setup>
import { ref, computed } from 'vue'
import { useRouter, useRoute, RouterLink } from 'vue-router'
import Icon from '../components/Icon.vue'
import LogoMark from '../components/LogoMark.vue'
import { loginUsuario } from '../services/api'

const router = useRouter()
const route = useRoute()

const email = ref('admin@izaguirre.com')
const password = ref('admin1234')
const recordar = ref(true)
const verPass = ref(false)
const cargando = ref(false)
const error = ref('')

const cuentasDemo = [
  { rol: 'Administrador', icon: 'shield', email: 'admin@izaguirre.com', pass: 'admin1234' },
  { rol: 'Cajero', icon: 'wallet', email: 'cajero@izaguirre.com', pass: 'cajero1234' },
  { rol: 'Almacenista', icon: 'box', email: 'almacen@izaguirre.com', pass: 'almacen1234' },
]

const cuentaActiva = computed(() => cuentasDemo.find((c) => c.email === email.value)?.email)

const beneficios = [
  { icon: 'layers', titulo: 'Inventario con lógica FIFO', texto: 'Las salidas descuentan siempre el lote más antiguo.' },
  { icon: 'clock', titulo: 'Alertas de caducidad', texto: 'Detecta lotes por vencer antes de que sean merma.' },
  { icon: 'wallet', titulo: 'Créditos y abonos', texto: 'Sabe cuánto te deben y quién ya pagó.' },
]

function llenarDemo(cuenta) {
  email.value = cuenta.email
  password.value = cuenta.pass
  error.value = ''
}

async function iniciarSesion() {
  cargando.value = true
  error.value = ''
  try {
    await loginUsuario({ email: email.value, password: password.value }, recordar.value)
    const destino = typeof route.query.redirect === 'string' && route.query.redirect !== '/login'
      ? route.query.redirect
      : '/panel'
    router.push(destino)
  } catch (err) {
    error.value = err.message || 'No se pudo iniciar sesión'
  } finally {
    cargando.value = false
  }
}
</script>

<template>
  <section class="login-page">
    <div class="login-shell">
      <aside class="side">
        <svg class="side-art" viewBox="0 0 300 240" aria-hidden="true">
          <g fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 98h272M14 168h272M14 236h272" />
            <rect x="28" y="52" width="30" height="46" rx="6" /><rect x="66" y="64" width="44" height="34" rx="6" />
            <rect x="120" y="44" width="36" height="54" rx="8" /><rect x="166" y="58" width="52" height="40" rx="7" />
            <rect x="30" y="124" width="52" height="44" rx="7" /><rect x="92" y="108" width="34" height="60" rx="8" />
            <rect x="136" y="128" width="46" height="40" rx="7" /><circle cx="262" cy="150" r="18" />
          </g>
        </svg>

        <div class="side-top">
          <span class="brand"><LogoMark :size="38" /> Abarrotes Izaguirre</span>
          <RouterLink to="/" class="home-link"><Icon name="arrow-left" :size="15" /> Inicio</RouterLink>
        </div>

        <div class="side-body">
          <span class="tag"><span class="live"></span> Control de inventarios</span>
          <h1>Cada producto,<br />cada lote,<br /><span class="gold">bajo control.</span></h1>
          <p>Entra para consultar existencias, registrar movimientos y dar seguimiento a tus créditos.</p>

          <ul class="benefits">
            <li v-for="(b, i) in beneficios" :key="b.titulo" :style="{ animationDelay: 0.25 + i * 0.1 + 's' }">
              <span class="b-ico"><Icon :name="b.icon" :size="20" /></span>
              <div><strong>{{ b.titulo }}</strong><span>{{ b.texto }}</span></div>
            </li>
          </ul>
        </div>

        <span class="status"><span class="dot"></span> Sistema disponible</span>
      </aside>

      <div class="form-side">
        <div class="form-wrap">
          <span class="hello">Bienvenido de nuevo</span>
          <h2>Inicia sesión</h2>
          <p class="lead">Ingresa tus datos para entrar al panel de tu miscelánea.</p>

          <form class="login-form" @submit.prevent="iniciarSesion">
            <label class="field">
              <span>Correo electrónico</span>
              <div class="control">
                <Icon name="mail" :size="19" class="lead-ico" />
                <input v-model="email" type="email" class="input" placeholder="tucorreo@izaguirre.com" autocomplete="username" required />
              </div>
            </label>

            <label class="field">
              <span>Contraseña</span>
              <div class="control">
                <Icon name="lock" :size="19" class="lead-ico" />
                <input v-model="password" :type="verPass ? 'text' : 'password'" class="input" placeholder="Tu contraseña" autocomplete="current-password" required />
                <button type="button" class="eye" :aria-label="verPass ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="verPass = !verPass">
                  <Icon :name="verPass ? 'eye-off' : 'eye'" :size="19" />
                </button>
              </div>
            </label>

            <label class="check-row">
              <input v-model="recordar" type="checkbox" />
              <span class="box" aria-hidden="true"><Icon name="check" :size="14" /></span>
              <span>Mantener sesión iniciada en este equipo</span>
            </label>

            <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>

            <button type="submit" class="submit" :disabled="cargando">
              <span>{{ cargando ? 'Entrando...' : 'Entrar al sistema' }}</span>
              <span class="go"><Icon name="arrow" :size="18" /></span>
            </button>
          </form>

          <div class="demo">
            <span class="demo-title">Acceso rápido con cuentas de prueba</span>
            <div class="demo-grid">
              <button v-for="c in cuentasDemo" :key="c.email" type="button" :class="['demo-card', { on: cuentaActiva === c.email }]" @click="llenarDemo(c)">
                <Icon :name="c.icon" :size="20" />
                <span>{{ c.rol }}</span>
              </button>
            </div>
          </div>

          <span class="secure"><Icon name="lock" :size="14" /> Acceso seguro</span>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.login-page { min-height: 100vh; display: grid; place-items: center; padding: 2rem 1.25rem; background: radial-gradient(60rem 36rem at 15% 0%, rgba(240, 163, 26, 0.22), transparent 60%), radial-gradient(50rem 34rem at 100% 100%, rgba(29, 86, 80, 0.7), transparent 60%), #061a19; }

.login-shell { width: 100%; max-width: 1080px; display: grid; grid-template-columns: 1.05fr 1fr; overflow: hidden; border-radius: 34px; background: #fff; box-shadow: 0 50px 100px -30px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(255, 255, 255, 0.08); animation: rise 0.8s cubic-bezier(0.2, 0.8, 0.2, 1) both; }

/* Panel izquierdo */
.side { position: relative; overflow: hidden; display: flex; flex-direction: column; gap: 2rem; padding: 2.5rem; color: #fff; background: radial-gradient(90% 70% at 100% 0%, #1f6a62, transparent 60%), radial-gradient(70% 60% at 0% 100%, rgba(240, 163, 26, 0.2), transparent 60%), linear-gradient(160deg, var(--ink), #07302d); }
.side::after { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0.16; mix-blend-mode: overlay; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='160' height='160'%3E%3Cfilter id='n'%3E%3CfeTurbulence baseFrequency='.8' numOctaves='2'/%3E%3C/filter%3E%3Crect width='160' height='160' filter='url(%23n)'/%3E%3C/svg%3E"); }
.side > * { position: relative; z-index: 1; }
.side-art { position: absolute !important; z-index: 0 !important; right: -40px; bottom: 50px; width: 420px; opacity: 0.08; }
.side-top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.home-link { display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.4rem 0.85rem; border-radius: 999px; background: rgba(255, 255, 255, 0.1); color: #fff; font-size: 0.82rem; font-weight: 700; text-decoration: none; box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.18); transition: background 0.2s; }
.home-link:hover { background: rgba(255, 255, 255, 0.2); }
.brand { display: inline-flex; align-items: center; gap: 0.7rem; font-family: var(--font-display); font-weight: 800; font-size: 1.1rem; letter-spacing: -0.02em; }
.tag { display: inline-flex; align-items: center; gap: 0.55rem; padding: 0.4rem 0.9rem; border-radius: 999px; background: rgba(255, 255, 255, 0.09); border: 1px solid rgba(255, 255, 255, 0.14); font-size: 0.8rem; font-weight: 600; color: #d6e6e3; }
.live, .dot { width: 8px; height: 8px; border-radius: 50%; background: #5be3a0; box-shadow: 0 0 0 0 rgba(91, 227, 160, 0.6); animation: ping 2s infinite; }
@keyframes ping { 70% { box-shadow: 0 0 0 9px rgba(91, 227, 160, 0); } 100% { box-shadow: 0 0 0 0 rgba(91, 227, 160, 0); } }
.side-body { margin-top: auto; }
.side h1 { margin: 1.1rem 0 1rem; font-size: clamp(2.2rem, 4vw, 3.3rem); font-weight: 800; line-height: 1; letter-spacing: -0.045em; }
.gold { color: var(--saffron); }
.side p { margin: 0 0 1.75rem; max-width: 40ch; color: #b9d2ce; line-height: 1.55; }
.benefits { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.7rem; }
.benefits li { display: flex; align-items: center; gap: 0.9rem; padding: 0.85rem 1rem; border-radius: 18px; background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); animation: rise 0.7s cubic-bezier(0.2, 0.8, 0.2, 1) both; transition: background 0.25s, transform 0.25s; }
.benefits li:hover { background: rgba(255, 255, 255, 0.1); transform: translateX(4px); }
.b-ico { width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 13px; background: rgba(240, 163, 26, 0.16); color: var(--saffron); }
.benefits div { display: flex; flex-direction: column; }
.benefits strong { font-size: 0.95rem; }
.benefits div span { font-size: 0.82rem; color: #a9c4c0; }
.status { display: inline-flex; align-items: center; gap: 0.55rem; font-size: 0.82rem; color: #a9c4c0; }

/* Formulario */
.form-side { display: grid; place-items: center; padding: 2.5rem; background: radial-gradient(40rem 20rem at 100% 0%, var(--saffron-soft), transparent 60%), #fff; }
.form-wrap { width: 100%; max-width: 380px; display: flex; flex-direction: column; }
.hello { font-size: 0.85rem; font-weight: 700; color: var(--primary); }
.form-wrap h2 { margin: 0.3rem 0 0.4rem; font-size: 2.3rem; font-weight: 800; letter-spacing: -0.04em; }
.lead { margin: 0 0 1.75rem; color: var(--muted); }
.login-form { display: flex; flex-direction: column; gap: 1.1rem; }
.control { position: relative; }
.control .input { padding: 0.95rem 1rem 0.95rem 2.9rem; border-radius: 16px; }
.lead-ico { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--muted); pointer-events: none; transition: color 0.2s; }
.control:focus-within .lead-ico { color: var(--primary); }
.eye { position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); width: 38px; height: 38px; display: grid; place-items: center; border: 0; border-radius: 12px; background: none; color: var(--muted); cursor: pointer; }
.eye:hover { background: var(--paper); color: var(--ink); }
.control:has(.eye) .input { padding-right: 3.2rem; }

.check-row { position: relative; display: flex; align-items: center; gap: 0.65rem; font-size: 0.88rem; color: var(--muted); cursor: pointer; }
.check-row input { position: absolute; opacity: 0; }
.box { width: 22px; height: 22px; flex: none; display: grid; place-items: center; border-radius: 7px; border: 1.5px solid #c4cbc2; color: transparent; transition: all 0.2s; }
.check-row input:checked + .box { background: var(--primary); border-color: var(--primary); color: #fff; }
.check-row input:focus-visible + .box { outline: 3px solid var(--saffron); outline-offset: 2px; }

.submit { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.5rem 0.5rem 0.5rem 1.6rem; border: 0; border-radius: 999px; background: var(--ink); color: #fff; font-size: 1rem; font-weight: 700; cursor: pointer; box-shadow: 0 18px 30px -16px var(--ink); transition: transform 0.2s, background 0.2s; }
.submit:hover { background: #12403d; }
.submit:active { transform: scale(0.98); }
.submit:disabled { opacity: 0.7; cursor: progress; }
.go { width: 46px; height: 46px; display: grid; place-items: center; border-radius: 50%; background: var(--saffron); color: var(--ink); transition: transform 0.3s cubic-bezier(0.3, 1.5, 0.5, 1); }
.submit:hover .go { transform: translateX(3px) rotate(-45deg); }

.demo { margin-top: 1.75rem; padding-top: 1.3rem; border-top: 1px dashed var(--line); }
.demo-title { display: block; margin-bottom: 0.7rem; font-size: 0.78rem; font-weight: 700; color: var(--muted); }
.demo-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.6rem; }
.demo-card { display: flex; flex-direction: column; align-items: center; gap: 0.4rem; padding: 0.8rem 0.4rem; border-radius: 16px; border: 1.5px solid var(--line); background: #fff; color: var(--muted); font-size: 0.76rem; font-weight: 700; cursor: pointer; transition: all 0.2s; }
.demo-card:hover { border-color: var(--ink-3); color: var(--ink); transform: translateY(-2px); }
.demo-card.on { border-color: var(--saffron); background: var(--saffron-soft); color: var(--ink); }
.secure { display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; margin-top: 1.4rem; font-size: 0.78rem; color: var(--muted); }

@media (max-width: 860px) {
  .login-shell { grid-template-columns: 1fr; max-width: 480px; }
  .side { padding: 1.75rem; gap: 1.25rem; }
  .side h1 { font-size: 2rem; margin-bottom: 0; }
  .side p, .benefits, .status, .side-art { display: none; }
  .form-side { padding: 1.75rem 1.5rem 2rem; }
}
</style>
