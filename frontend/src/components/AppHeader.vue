<script setup>
import { computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import Icon from './Icon.vue'
import LogoMark from './LogoMark.vue'
import { cerrarSesionApi, getStoredUser, tienePermiso } from '../services/api'

const emit = defineEmits(['cerrar-sesion'])
const router = useRouter()

const usuario = computed(() => getStoredUser())

const etiquetasRol = {
  administrador: 'Administrador / Dueño',
  cajero: 'Cajero / Vendedor',
  almacenista: 'Almacenista',
}

const links = computed(() => {
  const todos = [
    { to: '/panel', label: 'Inicio', icon: 'home', visible: true },
    { to: '/inventario', label: 'Inventario', icon: 'box', visible: true },
    { to: '/movimientos', label: 'Movimientos', icon: 'swap', visible: true },
    { to: '/creditos', label: 'Créditos', icon: 'wallet', visible: tienePermiso('gestionar_creditos') },
    { to: '/reportes', label: 'Reportes', icon: 'bars', visible: tienePermiso('ver_reportes') },
    { to: '/usuarios', label: 'Usuarios', icon: 'users', visible: tienePermiso('gestionar_usuarios') },
  ]
  return todos.filter((item) => item.visible)
})

const nombreMostrar = computed(() => usuario.value?.name || 'Usuario')
const rolMostrar = computed(() => etiquetasRol[usuario.value?.rol] || usuario.value?.rol || '')

const iniciales = computed(() => {
  const texto = usuario.value?.name || usuario.value?.rol || 'AI'
  return String(texto)
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => p[0])
    .join('')
    .toUpperCase() || 'AI'
})

async function cerrarSesion() {
  await cerrarSesionApi()
  emit('cerrar-sesion')
  router.push({ name: 'landing' })
}
</script>

<template>
  <header class="topbar">
    <div class="bar">
      <RouterLink to="/panel" class="brand" aria-label="Abarrotes Izaguirre, ir al inicio">
        <LogoMark :size="38" />
        <span class="brand-text">
          <span class="brand-title">Izaguirre</span>
          <span class="brand-sub">Abarrotes y miscelánea</span>
        </span>
      </RouterLink>

      <nav class="nav-links" aria-label="Navegación principal">
        <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="nav-link">
          <Icon :name="l.icon" :size="18" />
          <span>{{ l.label }}</span>
        </RouterLink>
      </nav>

      <div class="session">
        <span class="who" :title="`${nombreMostrar} · ${rolMostrar}`">
          <span class="who-info">
            <span class="who-name">{{ nombreMostrar }}</span>
            <span class="who-role">{{ rolMostrar }}</span>
          </span>
          <span class="avatar" aria-hidden="true">{{ iniciales }}</span>
        </span>
        <button type="button" class="logout" aria-label="Cerrar sesión" @click="cerrarSesion">
          <Icon name="logout" :size="18" />
          <span>Salir</span>
        </button>
      </div>
    </div>
  </header>
</template>

<style scoped>
.topbar { position: sticky; top: 0; z-index: 40; background: #fff; border-bottom: 1px solid var(--line); }
.bar { max-width: 1200px; height: 68px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; gap: 1.5rem; }

.brand { display: flex; align-items: center; gap: 0.7rem; flex: none; color: var(--ink); text-decoration: none; }
.brand svg { flex: none; border-radius: 11px; }
.brand-text { display: flex; flex-direction: column; }
.brand-title { font-family: var(--font-display); font-weight: 800; font-size: 1.25rem; letter-spacing: -0.02em; line-height: 1; }
.brand-sub { margin-top: 0.25rem; font-size: 0.72rem; font-weight: 600; color: var(--muted); }

.nav-links { display: flex; align-items: center; gap: 0.15rem; margin-right: auto; }
.nav-link { display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.5rem 0.85rem; border-radius: 10px; color: var(--muted); text-decoration: none; font-weight: 700; font-size: 0.9rem; white-space: nowrap; transition: background-color 0.15s, color 0.15s; }
.nav-link:hover { color: var(--ink); background: var(--paper); }
.nav-link.router-link-active { color: var(--ink); background: var(--primary-soft); }
.nav-link.router-link-active svg { color: var(--primary); }

.session { display: flex; align-items: center; gap: 0.75rem; flex: none; }
.who { display: flex; align-items: center; gap: 0.65rem; }
.who-info { display: flex; flex-direction: column; align-items: flex-end; line-height: 1.2; }
.who-name { font-weight: 800; font-size: 0.86rem; max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.who-role { font-size: 0.74rem; font-weight: 600; color: var(--muted); }
.avatar { width: 38px; height: 38px; border-radius: 50%; display: grid; place-items: center; background: var(--saffron); color: var(--ink); font-family: var(--font-display); font-weight: 800; font-size: 0.82rem; }
.logout { display: inline-flex; align-items: center; gap: 0.4rem; min-height: 40px; padding: 0 0.9rem; border-radius: 10px; border: 1px solid var(--line); background: #fff; color: var(--text); font-weight: 700; font-size: 0.86rem; cursor: pointer; transition: background-color 0.15s, color 0.15s, border-color 0.15s; }
.logout:hover { color: var(--danger); border-color: #f1bdb4; background: var(--danger-soft); }

@media (max-width: 1280px) {
  .who-info { display: none; }
}
@media (max-width: 1100px) {
  .brand-sub { display: none; }
  .nav-link { padding-inline: 0.65rem; }
}

@media (max-width: 960px) {
  .bar { height: 60px; padding: 0 1rem; }
  .logout span { display: none; }
  .logout { padding: 0; width: 40px; justify-content: center; }
  .session { margin-left: auto; }
  .nav-links { position: fixed; left: 0; right: 0; bottom: 0; z-index: 50; margin: 0; justify-content: space-around; gap: 0; padding: 0.35rem 0.5rem calc(0.35rem + env(safe-area-inset-bottom)); background: #fff; border-top: 1px solid var(--line); }
  .nav-link { flex: 1; flex-direction: column; gap: 0.15rem; padding: 0.45rem 0.2rem; font-size: 0.68rem; border-radius: 12px; }
  .nav-link.router-link-active { background: transparent; color: var(--primary); }
}
</style>
