<script setup>
import { ref, onMounted } from 'vue'
import Icon from '../components/Icon.vue'
import { obtenerUsuarios, crearUsuario, actualizarUsuario, eliminarUsuario, getStoredUser } from '../services/api'

const usuarios = ref([])
const cargando = ref(true)
const error = ref('')
const mensaje = ref('')
const editandoId = ref(null)

const currentUser = getStoredUser()

const matrizRoles = [
  {
    rol: 'administrador',
    titulo: 'Administrador / Dueño',
    acceso: 'Acceso Total',
    funciones: 'Gestión integral de usuarios y roles, reportes y cortes de caja, configuración de alertas de stock bajo, proveedores, inventario y créditos.',
  },
  {
    rol: 'cajero',
    titulo: 'Cajero / Vendedor',
    acceso: 'Operativo / Ventas',
    funciones: 'Consulta rápida de existencias, registro de ventas/salidas, ventas a crédito, aplicación de abonos y registro de mermas en mostrador.',
  },
  {
    rol: 'almacenista',
    titulo: 'Almacenista',
    acceso: 'Operativo / Inventario',
    funciones: 'Registro de entradas de mercancía por proveedor con caducidad, alta/edición de productos, alertas FIFO y control de salidas de almacén.',
  },
]

const form = ref({
  name: '',
  email: '',
  rol: 'cajero',
  password: '',
})

async function cargarUsuarios() {
  cargando.value = true
  error.value = ''
  try {
    usuarios.value = await obtenerUsuarios()
  } catch (err) {
    error.value = err.message || 'No se pudieron cargar los usuarios'
  } finally {
    cargando.value = false
  }
}

function editarUsuario(u) {
  editandoId.value = u.id
  mensaje.value = ''
  error.value = ''
  form.value = {
    name: u.name,
    email: u.email,
    rol: u.rol,
    password: '',
  }
}

function cancelarEdicion() {
  editandoId.value = null
  form.value = { name: '', email: '', rol: 'cajero', password: '' }
}

async function guardarUsuario() {
  error.value = ''
  mensaje.value = ''
  try {
    if (editandoId.value) {
      await actualizarUsuario(editandoId.value, { ...form.value })
      mensaje.value = 'Usuario y rol actualizados correctamente.'
    } else {
      await crearUsuario({ ...form.value })
      mensaje.value = 'Nuevo usuario creado correctamente.'
    }
    cancelarEdicion()
    await cargarUsuarios()
  } catch (err) {
    error.value = err.message || 'No se pudo guardar el usuario'
  }
}

async function borrarUsuario(u) {
  if (!window.confirm(`¿Eliminar al usuario "${u.name}"?`)) return
  error.value = ''
  mensaje.value = ''
  try {
    await eliminarUsuario(u.id)
    mensaje.value = `Usuario "${u.name}" eliminado.`
    await cargarUsuarios()
  } catch (err) {
    error.value = err.message || 'No se pudo eliminar el usuario'
  }
}

onMounted(cargarUsuarios)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Gestión de usuarios y roles</h1>
        <p>Administra cuentas del personal y asigna niveles de acceso según el documento del sistema.</p>
      </div>
    </header>

    <div class="grid-cards" style="margin-bottom: 1.75rem">
      <article v-for="r in matrizRoles" :key="r.rol" class="card">
        <div class="role-head">
          <strong>{{ r.titulo }}</strong>
          <span :class="['badge', r.rol === 'administrador' ? 'badge-ok' : r.rol === 'almacenista' ? 'badge-warn' : 'badge-info']">
            {{ r.acceso }}
          </span>
        </div>
        <p class="role-desc">{{ r.funciones }}</p>
      </article>
    </div>

    <div class="card form-card">
      <div class="form-head">
        <h2 class="card-title" style="margin-bottom: 0">
          <span class="ico-wrap"><Icon name="user" :size="19" /></span>
          {{ editandoId ? 'Editar usuario y asignar rol' : 'Crear nuevo usuario' }}
        </h2>
        <button v-if="editandoId" type="button" class="btn btn-secondary" @click="cancelarEdicion">Cancelar</button>
      </div>

      <form class="form-grid" @submit.prevent="guardarUsuario">
        <label class="field"><span>Nombre completo</span><input v-model="form.name" class="input" placeholder="Ej. Laura Hernández" required /></label>
        <label class="field"><span>Correo electrónico</span><input v-model="form.email" type="email" class="input" placeholder="laura@izaguirre.com" required /></label>
        <label class="field">
          <span>Rol asignado</span>
          <select v-model="form.rol" class="select">
            <option value="administrador">Administrador / Dueño</option>
            <option value="cajero">Cajero / Vendedor</option>
            <option value="almacenista">Almacenista</option>
          </select>
        </label>
        <label class="field">
          <span>{{ editandoId ? 'Nueva contraseña (opcional)' : 'Contraseña' }}</span>
          <input v-model="form.password" type="password" class="input" :required="!editandoId" minlength="6" placeholder="Mínimo 6 caracteres" />
        </label>
        <button type="submit" class="btn btn-primary">
          <Icon name="check" :size="18" />
          {{ editandoId ? 'Guardar cambios' : 'Crear usuario' }}
        </button>
      </form>

      <p v-if="mensaje" class="notice notice-ok" role="status"><Icon name="check" :size="18" /> {{ mensaje }}</p>
      <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>
    </div>

    <div v-if="cargando" class="skeleton" style="min-height: 220px"></div>

    <div v-else class="card">
      <h2 class="card-title"><span class="ico-wrap"><Icon name="shield" :size="19" /></span> Personal registrado ({{ usuarios.length }})</h2>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Nombre</th><th>Correo</th><th>Rol</th><th class="r">Acciones</th></tr>
          </thead>
          <tbody>
            <tr v-for="u in usuarios" :key="u.id">
              <td class="strong">{{ u.name }}</td>
              <td class="muted">{{ u.email }}</td>
              <td>
                <span :class="['badge', u.rol === 'administrador' ? 'badge-ok' : u.rol === 'almacenista' ? 'badge-warn' : 'badge-info']">
                  {{ u.rol }}
                </span>
              </td>
              <td class="r actions-cell">
                <button type="button" class="btn btn-secondary btn-sm" @click="editarUsuario(u)">Editar</button>
                <button
                  v-if="currentUser?.id !== u.id"
                  type="button"
                  class="btn btn-danger-outline btn-sm"
                  @click="borrarUsuario(u)"
                >
                  Eliminar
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
.role-head { display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.6rem; }
.role-desc { margin: 0; font-size: 0.88rem; color: var(--muted); }
.form-card { margin-bottom: 1.75rem; }
.form-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; }
.table-wrap { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.table th { padding: 0.65rem; text-align: left; font-size: 0.78rem; color: var(--muted); border-bottom: 2px solid var(--line); }
.table td { padding: 0.85rem 0.65rem; border-bottom: 1px solid var(--line); }
.r { text-align: right !important; }
.strong { font-weight: 700; }
.muted { color: var(--muted); }
.actions-cell { text-align: right; white-space: nowrap; }
.actions-cell > * + * { margin-left: 0.45rem; }
.btn-sm { padding: 0.45rem 0.75rem; font-size: 0.8rem; }
.btn-danger-outline { background: #fff; color: var(--danger); border-color: #efb9b3; }
.btn-danger-outline:hover { background: var(--danger-soft); }
</style>
