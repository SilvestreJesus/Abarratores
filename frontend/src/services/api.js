const TOKEN_KEY = 'auth_token'
const USER_KEY = 'usuario'

export const PERMISOS_POR_ROL = {
  administrador: {
    ver_dashboard: true,
    gestionar_productos: true,
    eliminar_productos: true,
    registrar_entrada: true,
    registrar_salida: true,
    registrar_merma: true,
    gestionar_creditos: true,
    ver_reportes: true,
    gestionar_usuarios: true,
  },
  cajero: {
    ver_dashboard: true,
    gestionar_productos: false,
    eliminar_productos: false,
    registrar_entrada: false,
    registrar_salida: true,
    registrar_merma: true,
    gestionar_creditos: true,
    ver_reportes: false,
    gestionar_usuarios: false,
  },
  almacenista: {
    ver_dashboard: true,
    gestionar_productos: true,
    eliminar_productos: false,
    registrar_entrada: true,
    registrar_salida: true,
    registrar_merma: true,
    gestionar_creditos: false,
    ver_reportes: false,
    gestionar_usuarios: false,
  },
}

export function getToken() {
  return localStorage.getItem(TOKEN_KEY) || sessionStorage.getItem(TOKEN_KEY) || ''
}

export function getStoredUser() {
  const raw = localStorage.getItem(USER_KEY) || sessionStorage.getItem(USER_KEY)
  if (!raw) return null
  try {
    return JSON.parse(raw)
  } catch {
    return null
  }
}

export function getRolActual() {
  return getStoredUser()?.rol || 'cajero'
}

export function tienePermiso(permiso) {
  const user = getStoredUser()
  if (!user) return false
  if (user.permisos && permiso in user.permisos) {
    return Boolean(user.permisos[permiso])
  }
  const mapa = PERMISOS_POR_ROL[user.rol] || {}
  return Boolean(mapa[permiso])
}

export function setSession(token, user, recordar = true) {
  localStorage.removeItem(TOKEN_KEY)
  localStorage.removeItem(USER_KEY)
  sessionStorage.removeItem(TOKEN_KEY)
  sessionStorage.removeItem(USER_KEY)

  const storage = recordar ? localStorage : sessionStorage
  if (token) storage.setItem(TOKEN_KEY, token)
  if (user) storage.setItem(USER_KEY, JSON.stringify(user))
}

export function clearSession() {
  for (const k of [TOKEN_KEY, USER_KEY, 'token']) {
    localStorage.removeItem(k)
    sessionStorage.removeItem(k)
  }
}

async function requestJson(url, options = {}) {
  const token = getToken()
  const headers = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
    ...(options.headers || {}),
  }
  if (token) {
    headers.Authorization = `Bearer ${token}`
  }

  const response = await fetch(url, {
    ...options,
    headers,
  })

  const data = await response.json().catch(() => ({}))

  if (!response.ok) {
    if (response.status === 401 && !url.includes('/login')) {
      clearSession()
    }
    const firstError = data.errors ? Object.values(data.errors).flat()[0] : null
    throw new Error(firstError || data.message || `Error HTTP ${response.status}`)
  }

  return data
}

export async function loginUsuario(payload, recordar = true) {
  const data = await requestJson('/api/login', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
  setSession(data.token, data.user, recordar)
  return data
}

export async function cerrarSesionApi() {
  try {
    if (getToken()) {
      await requestJson('/api/logout', { method: 'POST' })
    }
  } finally {
    clearSession()
  }
}

// Productos
export function obtenerProductos(params = {}) {
  const query = new URLSearchParams()
  if (params.search) query.set('search', params.search)
  if (params.bajoStock) query.set('bajo_stock', '1')
  const qs = query.toString() ? `?${query.toString()}` : ''
  return requestJson(`/api/productos${qs}`)
}

export function crearProducto(payload) {
  return requestJson('/api/productos', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function actualizarProducto(id, payload) {
  return requestJson(`/api/productos/${id}`, {
    method: 'PUT',
    body: JSON.stringify(payload),
  })
}

export function eliminarProducto(id) {
  return requestJson(`/api/productos/${id}`, {
    method: 'DELETE',
  })
}

// Movimientos
export function obtenerMovimientos(params = {}) {
  const query = new URLSearchParams()
  if (params.tipo) query.set('tipo', params.tipo)
  const qs = query.toString() ? `?${query.toString()}` : ''
  return requestJson(`/api/movimientos${qs}`)
}

export function registrarMovimiento(payload) {
  return requestJson('/api/movimientos', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

// Alertas
export function obtenerAlertas(dias = 7) {
  return requestJson(`/api/alertas?dias=${dias}`)
}

// Créditos y Abonos
export function obtenerCreditos() {
  return requestJson('/api/creditos')
}

export function crearClienteCredito(payload) {
  return requestJson('/api/creditos', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function agregarCargoCredito(clienteId, payload) {
  return requestJson(`/api/creditos/${clienteId}/cargo`, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function registrarAbonoCredito(clienteId, payload) {
  return requestJson(`/api/creditos/${clienteId}/abonos`, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

// Reportes y Cortes de Caja
export function obtenerResumenReporte(fecha = '') {
  const qs = fecha ? `?fecha=${encodeURIComponent(fecha)}` : ''
  return requestJson(`/api/reportes/resumen${qs}`)
}

// Usuarios y Roles (Administrador)
export function obtenerUsuarios() {
  return requestJson('/api/usuarios')
}

export function crearUsuario(payload) {
  return requestJson('/api/usuarios', {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}

export function actualizarUsuario(id, payload) {
  return requestJson(`/api/usuarios/${id}`, {
    method: 'PUT',
    body: JSON.stringify(payload),
  })
}

export function eliminarUsuario(id) {
  return requestJson(`/api/usuarios/${id}`, {
    method: 'DELETE',
  })
}
