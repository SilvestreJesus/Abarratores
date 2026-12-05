<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import SearchBox from '../components/SearchBox.vue'
import Icon from '../components/Icon.vue'
import ProductCard from '../components/ProductCard.vue'
import {
  obtenerProductos,
  crearProducto,
  actualizarProducto,
  eliminarProducto,
  tienePermiso,
} from '../services/api'

const router = useRouter()
const productos = ref([])
const busqueda = ref('')
const soloBajoStock = ref(false)
const cargando = ref(false)
const error = ref('')
const mensajeExito = ref('')
const editandoId = ref(null)

const puedeGestionarProductos = computed(() => tienePermiso('gestionar_productos'))
const puedeEliminarProductos = computed(() => tienePermiso('eliminar_productos'))

const formularioVacio = () => ({
  nombre: '',
  categoria: 'Abarrotes',
  ubicacion: '',
  precio: 0,
  stock_actual: 0,
  stock_minimo: 5,
  proveedor: '',
})

const formProducto = ref(formularioVacio())

const productosFiltrados = computed(() => {
  const q = busqueda.value.trim().toLowerCase()
  return productos.value.filter((p) => {
    const coincideBajoStock = !soloBajoStock.value || Number(p.stock_actual) <= Number(p.stock_minimo)
    const coincideTexto =
      !q ||
      String(p.nombre || '').toLowerCase().includes(q) ||
      String(p.categoria || '').toLowerCase().includes(q) ||
      String(p.proveedor || '').toLowerCase().includes(q)
    return coincideBajoStock && coincideTexto
  })
})

async function cargarProductos() {
  cargando.value = true
  error.value = ''
  try {
    productos.value = await obtenerProductos()
  } catch (err) {
    error.value = err.message || 'Error al cargar el catálogo de productos'
  } finally {
    cargando.value = false
  }
}

function iniciarEdicion(producto) {
  editandoId.value = producto.id
  mensajeExito.value = ''
  error.value = ''
  formProducto.value = {
    nombre: producto.nombre,
    categoria: producto.categoria,
    ubicacion: producto.ubicacion || '',
    precio: Number(producto.precio),
    stock_actual: Number(producto.stock_actual),
    stock_minimo: Number(producto.stock_minimo),
    proveedor: producto.proveedor || '',
  }
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function cancelarEdicion() {
  editandoId.value = null
  formProducto.value = formularioVacio()
}

async function guardarProducto() {
  error.value = ''
  mensajeExito.value = ''
  try {
    if (editandoId.value) {
      await actualizarProducto(editandoId.value, { ...formProducto.value })
      mensajeExito.value = 'Producto actualizado correctamente.'
    } else {
      await crearProducto({ ...formProducto.value })
      mensajeExito.value = 'Producto registrado correctamente.'
    }
    cancelarEdicion()
    await cargarProductos()
  } catch (err) {
    error.value = err.message || 'No se pudo guardar el producto'
  }
}

async function borrarProducto(producto) {
  if (!window.confirm(`¿Eliminar "${producto.nombre}" del catálogo?`)) return
  error.value = ''
  mensajeExito.value = ''
  try {
    await eliminarProducto(producto.id)
    mensajeExito.value = `Producto "${producto.nombre}" eliminado.`
    await cargarProductos()
  } catch (err) {
    error.value = err.message || 'No se pudo eliminar el producto'
  }
}

function irAMovimiento(producto) {
  router.push({ path: '/movimientos', query: { productoId: producto.id } })
}

onMounted(cargarProductos)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Catálogo e inventario</h1>
        <p>Consulta existencias en tiempo real, detecta faltantes y administra el catálogo.</p>
      </div>
      <span class="badge badge-ok num"><Icon name="box" :size="14" /> {{ productosFiltrados.length }} de {{ productos.length }} productos</span>
    </header>

    <div v-if="puedeGestionarProductos" class="card form-card">
      <div class="form-head">
        <h2 class="card-title" style="margin-bottom: 0">
          <span class="ico-wrap"><Icon :name="editandoId ? 'settings' : 'plus'" :size="19" /></span>
          {{ editandoId ? 'Editar producto y configurar alerta de stock mínimo' : 'Registrar nuevo producto' }}
        </h2>
        <button v-if="editandoId" type="button" class="btn btn-secondary" @click="cancelarEdicion">
          Cancelar edición
        </button>
      </div>

      <form class="form-grid" @submit.prevent="guardarProducto">
        <label class="field field-wide-2"><span>Nombre del producto</span><input v-model="formProducto.nombre" class="input" placeholder="Ej. Leche entera 1 L" required /></label>
        <label class="field"><span>Categoría</span><input v-model="formProducto.categoria" class="input" required /></label>
        <label class="field"><span>Proveedor</span><input v-model="formProducto.proveedor" class="input" placeholder="Opcional" /></label>
        <label class="field"><span>Ubicación o anaquel</span><input v-model="formProducto.ubicacion" class="input" placeholder="Ej. Pasillo 2" /></label>
        <label class="field"><span>Precio (MXN)</span><input v-model.number="formProducto.precio" type="number" step="0.01" min="0" class="input" required /></label>
        <label class="field"><span>Stock actual</span><input v-model.number="formProducto.stock_actual" type="number" min="0" class="input" required /></label>
        <label class="field"><span>Alerta stock mínimo</span><input v-model.number="formProducto.stock_minimo" type="number" min="0" class="input" required /></label>
        <button type="submit" class="btn btn-primary">
          <Icon name="check" :size="18" />
          {{ editandoId ? 'Actualizar producto' : 'Guardar producto' }}
        </button>
      </form>
      <p v-if="mensajeExito" class="notice notice-ok" role="status"><Icon name="check" :size="18" /> {{ mensajeExito }}</p>
      <p v-if="error" class="notice notice-error" role="alert"><Icon name="alert" :size="18" /> {{ error }}</p>
    </div>

    <div v-else class="notice notice-ok" style="margin-bottom: 1.5rem">
      <Icon name="shield" :size="18" />
      Modo consulta de mostrador (Cajero): puedes verificar precios y existencias o registrar salidas/mermas.
    </div>

    <div class="toolbar">
      <SearchBox v-model="busqueda" />
      <label class="switch">
        <input v-model="soloBajoStock" type="checkbox" />
        <span class="track" aria-hidden="true"></span>
        Solo stock bajo
      </label>
    </div>

    <div v-if="cargando" class="grid-cards" aria-live="polite" aria-label="Cargando catálogo">
      <div v-for="n in 6" :key="n" class="skeleton"></div>
    </div>

    <div v-else-if="error && !puedeGestionarProductos" class="status-box status-error" role="alert">
      <Icon name="alert" :size="28" />
      <strong>No se pudo cargar el catálogo</strong>
      <p>{{ error }}</p>
      <button type="button" class="btn btn-primary" @click="cargarProductos"><Icon name="refresh" :size="18" /> Reintentar</button>
    </div>

    <div v-else-if="productosFiltrados.length === 0" class="status-box">
      <Icon name="search" :size="28" />
      <strong>Sin resultados</strong>
      <p>Ningún producto coincide con la búsqueda. Prueba otro nombre o quita el filtro de stock bajo.</p>
    </div>

    <div v-else class="grid-cards">
      <ProductCard
        v-for="prod in productosFiltrados"
        :key="prod.id"
        :producto="prod"
        :puede-editar="puedeGestionarProductos"
        :puede-eliminar="puedeEliminarProductos"
        @seleccionar-movimiento="irAMovimiento"
        @editar-producto="iniciarEdicion"
        @eliminar-producto="borrarProducto"
      />
    </div>
  </section>
</template>

<style scoped>
.form-card { margin-bottom: 1.75rem; }
.form-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; margin-bottom: 1.25rem; }
.field-wide-2 { grid-column: span 2; }
.toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; margin-bottom: 1.5rem; }
.toolbar > :first-child { flex: 1 1 300px; }
.switch { display: inline-flex; align-items: center; gap: 0.7rem; font-weight: 600; font-size: 0.93rem; cursor: pointer; }
.switch input { position: absolute; opacity: 0; }
.track { position: relative; width: 46px; height: 26px; border-radius: 999px; background: #c9d0c7; transition: background 0.2s; }
.track::after { content: ''; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.25); transition: transform 0.25s cubic-bezier(0.3, 1.4, 0.5, 1); }
.switch input:checked + .track { background: var(--danger); }
.switch input:checked + .track::after { transform: translateX(20px); }
.switch input:focus-visible + .track { outline: 3px solid var(--saffron); outline-offset: 2px; }
@media (max-width: 520px) { .field-wide-2 { grid-column: auto; } }
</style>
