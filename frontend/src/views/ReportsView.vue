<script setup>
import { ref, onMounted } from 'vue'
import Icon from '../components/Icon.vue'
import { obtenerResumenReporte, obtenerProductos, obtenerMovimientos } from '../services/api'

const fechaCorte = ref(new Date().toISOString().slice(0, 10))
const resumen = ref(null)
const cargando = ref(true)
const error = ref('')

const dinero = (n) => Number(n || 0).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' })

async function cargarReporte() {
  cargando.value = true
  error.value = ''
  try {
    resumen.value = await obtenerResumenReporte(fechaCorte.value)
  } catch (err) {
    error.value = err.message || 'No se pudo generar el reporte'
  } finally {
    cargando.value = false
  }
}

async function exportarCsv() {
  try {
    const [productos, movimientos] = await Promise.all([obtenerProductos(), obtenerMovimientos()])
    const lineas = [
      '=== REPORTE DE INVENTARIO ABARROTES IZAGUIRRE ===',
      'ID,Nombre,Categoría,Proveedor,Ubicación,Precio,Stock Actual,Stock Mínimo',
      ...productos.map((p) =>
        [p.id, `"${p.nombre}"`, `"${p.categoria}"`, `"${p.proveedor || ''}"`, `"${p.ubicacion || ''}"`, p.precio, p.stock_actual, p.stock_minimo].join(',')
      ),
      '',
      '=== HISTORIAL DE MOVIMIENTOS ===',
      'ID,Fecha,Producto,Tipo,Cantidad,Motivo Merma,Usuario,Observaciones',
      ...movimientos.map((m) =>
        [
          m.id,
          String(m.created_at || '').slice(0, 19),
          `"${m.producto?.nombre || m.producto_id}"`,
          m.tipo,
          m.cantidad,
          m.motivo_merma || '',
          `"${m.usuario?.name || 'Sistema'}"`,
          `"${m.observaciones || ''}"`,
        ].join(',')
      ),
    ]
    const blob = new Blob(['\uFEFF' + lineas.join('\n')], { type: 'text/csv;charset=utf-8;' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `reporte_abarrotes_izaguirre_${fechaCorte.value}.csv`
    a.click()
    URL.revokeObjectURL(url)
  } catch (err) {
    error.value = err.message || 'No se pudo exportar el CSV'
  }
}

onMounted(cargarReporte)
</script>

<template>
  <section class="container">
    <header class="page-head">
      <div>
        <h1>Reportes, proveedores y corte de caja</h1>
        <p>Resumen ejecutivo de inventario, pérdidas por merma, proveedores y corte diario.</p>
      </div>
      <div class="head-actions">
        <input v-model="fechaCorte" type="date" class="input" style="width: auto" @change="cargarReporte" />
        <button type="button" class="btn btn-primary" @click="exportarCsv">
          <Icon name="down" :size="18" /> Exportar CSV
        </button>
      </div>
    </header>

    <div v-if="cargando" class="skeleton" style="min-height: 240px"></div>

    <div v-else-if="error" class="status-box status-error" role="alert">
      <Icon name="alert" :size="28" />
      <strong>Error al cargar reporte</strong>
      <p>{{ error }}</p>
    </div>

    <template v-else-if="resumen">
      <div class="grid-stats">
        <div class="card stat">
          <span class="ico-wrap"><Icon name="coins" :size="21" /></span>
          <div>
            <span class="stat-label">Ingreso neto corte ({{ resumen.fecha }})</span>
            <div class="stat-value num">{{ dinero(resumen.corte_caja?.ingreso_neto_caja_mxn) }}</div>
          </div>
        </div>
        <div class="card stat">
          <span class="ico-wrap"><Icon name="up" :size="21" /></span>
          <div>
            <span class="stat-label">Ventas estimadas del día</span>
            <div class="stat-value num">{{ dinero(resumen.corte_caja?.ventas_estimadas_mxn) }}</div>
          </div>
        </div>
        <div class="card stat">
          <span class="ico-wrap"><Icon name="wallet" :size="21" /></span>
          <div>
            <span class="stat-label">Abonos cobrados en caja</span>
            <div class="stat-value num">{{ dinero(resumen.corte_caja?.abonos_cobrados_mxn) }}</div>
          </div>
        </div>
        <div class="card stat is-alert">
          <span class="ico-wrap"><Icon name="trash" :size="21" /></span>
          <div>
            <span class="stat-label">Pérdidas por merma del día</span>
            <div class="stat-value num">{{ dinero(resumen.corte_caja?.mermas_estimadas_mxn) }}</div>
          </div>
        </div>
      </div>

      <div class="two-cols">
        <div class="card">
          <h2 class="card-title"><span class="ico-wrap"><Icon name="swap" :size="19" /></span> Desglose operativo del día</h2>
          <ul class="summary-list">
            <li><span>Entradas de almacén registradas</span><strong class="num">{{ resumen.corte_caja?.unidades_entradas || 0 }} und.</strong></li>
            <li><span>Salidas / ventas registradas</span><strong class="num">{{ resumen.corte_caja?.unidades_salidas || 0 }} und.</strong></li>
            <li><span>Mermas / pérdidas registradas</span><strong class="num">{{ resumen.corte_caja?.unidades_mermas || 0 }} und.</strong></li>
            <li><span>Valor total del inventario actual</span><strong class="num">{{ dinero(resumen.valor_inventario) }}</strong></li>
            <li><span>Cartera total por cobrar</span><strong class="num">{{ dinero(resumen.cartera_creditos_pendiente) }}</strong></li>
          </ul>
        </div>

        <div class="card">
          <h2 class="card-title"><span class="ico-wrap"><Icon name="truck" :size="19" /></span> Control de proveedores</h2>
          <div class="table-wrap">
            <table class="table">
              <thead>
                <tr><th>Proveedor</th><th class="r">Productos</th><th class="r">Unidades</th><th class="r">Valor en stock</th></tr>
              </thead>
              <tbody>
                <tr v-for="prov in resumen.proveedores" :key="prov.proveedor">
                  <td class="strong">{{ prov.proveedor }}</td>
                  <td class="num r">{{ prov.total_productos }}</td>
                  <td class="num r">{{ prov.total_unidades }}</td>
                  <td class="num r strong">{{ dinero(prov.valor_stock) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </template>
  </section>
</template>

<style scoped>
.head-actions { display: flex; flex-wrap: wrap; gap: 0.65rem; align-items: center; }
.two-cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.25rem; }
.summary-list { list-style: none; margin: 0; padding: 0; }
.summary-list li { display: flex; justify-content: space-between; padding: 0.85rem 0; border-bottom: 1px dashed var(--line); }
.summary-list li:last-child { border-bottom: 0; }
.table-wrap { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.table th { padding: 0.65rem; text-align: left; font-size: 0.78rem; color: var(--muted); border-bottom: 2px solid var(--line); }
.table td { padding: 0.8rem 0.65rem; border-bottom: 1px solid var(--line); }
.r { text-align: right !important; }
.strong { font-weight: 700; }
</style>
