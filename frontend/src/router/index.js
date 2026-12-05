import { createRouter, createWebHistory } from 'vue-router'
import LandingView from '../views/LandingView.vue'
import HomeView from '../views/HomeView.vue'
import InventoryView from '../views/InventoryView.vue'
import MovementsView from '../views/MovementsView.vue'
import CreditsView from '../views/CreditsView.vue'
import ReportsView from '../views/ReportsView.vue'
import UsersView from '../views/UsersView.vue'
import LoginView from '../views/LoginView.vue'
import { getToken, tienePermiso } from '../services/api'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to, from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, top: 72, behavior: 'smooth' }
    return { top: 0 }
  },
  routes: [
    { path: '/', name: 'landing', component: LandingView, meta: { public: true } },
    { path: '/login', name: 'login', component: LoginView, meta: { public: true } },
    { path: '/panel', name: 'home', component: HomeView, meta: { requiresAuth: true } },
    { path: '/inventario', name: 'inventario', component: InventoryView, meta: { requiresAuth: true } },
    { path: '/movimientos', name: 'movimientos', component: MovementsView, meta: { requiresAuth: true } },
    {
      path: '/creditos',
      name: 'creditos',
      component: CreditsView,
      meta: { requiresAuth: true, permiso: 'gestionar_creditos' },
    },
    {
      path: '/reportes',
      name: 'reportes',
      component: ReportsView,
      meta: { requiresAuth: true, permiso: 'ver_reportes' },
    },
    {
      path: '/usuarios',
      name: 'usuarios',
      component: UsersView,
      meta: { requiresAuth: true, permiso: 'gestionar_usuarios' },
    },
  ],
})

router.beforeEach((to) => {
  const autenticado = Boolean(getToken())
  if (to.meta.requiresAuth && !autenticado) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.name === 'login' && autenticado) {
    return { name: 'home' }
  }
  if (to.meta.permiso && !tienePermiso(to.meta.permiso)) {
    return { name: 'home' }
  }
  return true
})

router.afterEach((to) => {
  const titulos = {
    landing: 'Abarrotes Izaguirre · Control de inventario para tu miscelánea',
    login: 'Iniciar sesión · Abarrotes Izaguirre',
    home: 'Panel · Abarrotes Izaguirre',
    inventario: 'Inventario · Abarrotes Izaguirre',
    movimientos: 'Movimientos · Abarrotes Izaguirre',
    creditos: 'Créditos · Abarrotes Izaguirre',
    reportes: 'Reportes · Abarrotes Izaguirre',
    usuarios: 'Usuarios y roles · Abarrotes Izaguirre',
  }
  document.title = titulos[to.name] || 'Abarrotes Izaguirre'
})

export default router
