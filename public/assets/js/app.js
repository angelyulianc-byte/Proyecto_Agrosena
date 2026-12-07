"use strict";

// GUÍA 05: reutilizamos este archivo en el panel y en el inventario.
const seleccionar = (css) => document.querySelector(css);

// 1. TEMA VISUAL - sin almacenar información personal.
const botonTema = seleccionar('#botonTema');
function sincronizarBotonTema() {
  if (!botonTema) return;
  const oscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
  botonTema.textContent = oscuro ? '☀️ Claro' : '🌙 Oscuro';
  botonTema.setAttribute('aria-pressed', String(oscuro));
}
sincronizarBotonTema();
botonTema?.addEventListener('click', () => {
  const oscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
  const siguiente = oscuro ? 'light' : 'dark';
  document.documentElement.setAttribute('data-bs-theme', siguiente);
  try { localStorage.setItem('adso_tema', siguiente); } catch (_) { /* opcional */ }
  sincronizarBotonTema();
});

// 2. RELOJ: el navegador formatea la hora en la zona America/Bogota.
const reloj = seleccionar('#reloj');
function actualizarReloj() {
  if (!reloj) return;
  reloj.textContent = new Intl.DateTimeFormat('es-CO', {
    timeZone: 'America/Bogota', hour: '2-digit', minute: '2-digit',
    second: '2-digit', hour12: false,
  }).format(new Date());
}
actualizarReloj();
if (reloj) setInterval(actualizarReloj, 1000);

// 3. COMUNICACIÓN: siempre interpretar el JSON y verificar el estado HTTP.
async function obtenerJson(ruta, senal) {
  const respuesta = await fetch(ruta, {
    credentials: 'same-origin', cache: 'no-store',
    headers: { Accept: 'application/json' }, signal: senal,
  });
  if (respuesta.status === 401) {
    // La sesión expiró. Volvemos a la página de inicio de sesión.
    window.location.assign('/login.php');
    throw new Error('Sesión caducada');
  }
  if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
  return respuesta.json();
}
const botonComprobar = seleccionar('#botonComprobar');
const estadoConexion = seleccionar('#estadoConexion');
botonComprobar?.addEventListener('click', async () => {
  botonComprobar.disabled = true;
  if (estadoConexion) estadoConexion.textContent = 'Comprobando la comunicación con PHP...';
  try {
    const datos = await obtenerJson('/api/estado.php');
    if (datos.estado !== 'ok') throw new Error('Respuesta inesperada');
    estadoConexion.textContent = `${datos.mensaje} PostgreSQL: ${datos.bd_conectada ? 'conectado' : 'pendiente'}.`;
    estadoConexion.className = datos.bd_conectada ? 'connection-result connection-ok' : 'connection-result connection-warning';
  } catch (_) {
    if (estadoConexion) {
      estadoConexion.textContent = 'No fue posible consultar el servicio. Comprueba el servidor local.';
      estadoConexion.className = 'connection-result connection-warning';
    }
  } finally { botonComprobar.disabled = false; }
});

// 4. INDICADORES: consulta manual y automática cada 45 segundos.
const botonResumen = seleccionar('#botonResumen');
const estadoResumen = seleccionar('#estadoResumen');
let actualizando = false;
async function actualizarResumen() {
  if (!estadoResumen || actualizando || document.hidden) return;
  actualizando = true;
  if (botonResumen) botonResumen.disabled = true;
  estadoResumen.textContent = 'Actualizando indicadores...';
  try {
    const datos = await obtenerJson('/api/resumen.php');
    if (datos.estado !== 'ok') throw new Error('Respuesta inesperada');
    const vinculos = {
      cifraProductos: datos.resumen.productos,
      cifraStock: datos.resumen.unidades_stock,
      cifraClientes: datos.resumen.clientes,
      cifraFacturas: datos.resumen.facturas,
    };
    Object.entries(vinculos).forEach(([id, valor]) => {
      const elemento = document.getElementById(id);
      if (elemento) elemento.textContent = String(valor);
    });
    estadoResumen.textContent = 'Cifras actualizadas desde PostgreSQL.';
  } catch (_) {
    estadoResumen.textContent = 'No se pudo actualizar. Verifica la conexión y la sesión.';
  } finally {
    if (botonResumen) botonResumen.disabled = false;
    actualizando = false;
  }
}
botonResumen?.addEventListener('click', actualizarResumen);
if (estadoResumen) setInterval(actualizarResumen, 45000);

// 5. BÚSQUEDA DINÁMICA: enviar GET mediante fetch después de 350 ms.
const formulario = seleccionar('#formBuscarProductos');
const campoBusqueda = seleccionar('#busquedaProductos');
const cuerpoTabla = seleccionar('#tablaProductos');
const estadoBusqueda = seleccionar('#estadoBusqueda');
const cantidadResultados = seleccionar('#cantidadResultados');
let esperaBusqueda;
let peticionAnterior;

const dineroCOP = (numero) => new Intl.NumberFormat('es-CO', {
  style: 'currency', currency: 'COP', minimumFractionDigits: 2,
  maximumFractionDigits: 2,
}).format(Number(numero));

// Nunca insertamos los datos de la base con innerHTML.
function tdTexto(valor, clase = '') {
  const celda = document.createElement('td');
  celda.className = clase;
  celda.textContent = String(valor);
  return celda;
}
function enlaceAccion(etiqueta, ruta, estilo) {
  const enlace = document.createElement('a');
  enlace.className = `btn btn-sm ${estilo}`;
  enlace.href = ruta;
  enlace.textContent = etiqueta;
  return enlace;
}
function mostrarProductos(productos, esAdmin) {
  if (!cuerpoTabla) return;
  const fragmento = document.createDocumentFragment();
  productos.forEach((producto) => {
    const fila = document.createElement('tr');
    fila.append(tdTexto(producto.codigo, 'fw-medium'));
    fila.append(tdTexto(producto.nombre));
    fila.append(tdTexto(dineroCOP(producto.precio), 'text-end'));
    fila.append(tdTexto(producto.stock, 'text-end'));
    const celdaEstado = document.createElement('td');
    const etiqueta = document.createElement('span');
    etiqueta.className = `badge text-bg-${producto.activo ? 'success' : 'secondary'}`;
    etiqueta.textContent = producto.activo ? 'Activo' : 'Inactivo';
    celdaEstado.append(etiqueta);
    fila.append(celdaEstado);
    if (esAdmin) {
      const celdaAcciones = document.createElement('td');
      const botones = document.createElement('div');
      botones.className = 'd-flex flex-wrap gap-1';
      const id = Number(producto.id);
      if (Number.isSafeInteger(id) && id > 0) {
        botones.append(enlaceAccion('Editar', `/editar_producto.php?id=${id}`, 'btn-outline-primary'));
        if (producto.activo) botones.append(enlaceAccion('Stock', `/ajustar_stock.php?id=${id}`, 'btn-outline-secondary'));
        botones.append(enlaceAccion(producto.activo ? 'Desactivar' : 'Reactivar',
          `/estado_producto.php?id=${id}`, producto.activo ? 'btn-outline-warning' : 'btn-outline-success'));
      }
      celdaAcciones.append(botones);
      fila.append(celdaAcciones);
    }
    fragmento.append(fila);
  });
  if (productos.length === 0) {
    const fila = document.createElement('tr');
    const celda = tdTexto('No se encontraron productos.', 'text-body-secondary py-4');
    celda.colSpan = esAdmin ? 6 : 5;
    fila.append(celda);
    fragmento.append(fila);
  }
  cuerpoTabla.replaceChildren(fragmento);
  if (cantidadResultados) cantidadResultados.textContent = `${productos.length} resultados (máximo 30)`;
}
async function consultarProductos() {
  if (!campoBusqueda || !cuerpoTabla) return;
  const texto = campoBusqueda.value.trim();
  if (new TextEncoder().encode(texto).length > 60) {
    estadoBusqueda.textContent = 'Máximo 60 bytes; acorta el texto.'; return;
  }
  peticionAnterior?.abort();
  const controlador = new AbortController();
  peticionAnterior = controlador;
  estadoBusqueda.textContent = 'Buscando productos...';
  const filtroEstado = seleccionar('#filtroEstadoProductos');
  const url = '/api/productos.php?q=' + encodeURIComponent(texto) +
    '&estado=' + encodeURIComponent(filtroEstado?.value || 'activos');
  try {
    const datos = await obtenerJson(url, controlador.signal);
    if (datos.estado !== 'ok' || !Array.isArray(datos.productos)) throw new Error('Formato inesperado');
    mostrarProductos(datos.productos, datos.admin === true);
    estadoBusqueda.textContent = 'Resultados actualizados sin recargar.';
  } catch (error) {
    if (error.name !== 'AbortError') {
      estadoBusqueda.textContent = 'Búsqueda dinámica no disponible. Pulsa Buscar.';
    }
  }
}
campoBusqueda?.addEventListener('input', () => {
  clearTimeout(esperaBusqueda);
  esperaBusqueda = setTimeout(consultarProductos, 350);
});
seleccionar('#filtroEstadoProductos')?.addEventListener('change', consultarProductos);
formulario?.addEventListener('submit', (evento) => {
  evento.preventDefault(); clearTimeout(esperaBusqueda); consultarProductos();
});

// 6. CREATE (Guía 06). Mejora progresiva: sin JS funciona el POST tradicional.
const nuevoProducto = seleccionar('#formNuevoProducto');
const cuadroMensaje = seleccionar('#mensajeFormulario');
const botonGuardar = seleccionar('#botonGuardarProducto');
const vistaProducto = seleccionar('#vistaPreviaProducto');

function actualizarVistaProducto() {
  if (!nuevoProducto || !vistaProducto) return;
  const datos = new FormData(nuevoProducto);
  const codigo = String(datos.get('codigo') || '').trim().toUpperCase();
  const nombre = String(datos.get('nombre') || '').trim();
  const precio = String(datos.get('precio') || '').trim();
  if (!codigo || !nombre || !precio) {
    vistaProducto.textContent = 'Vista previa: completa el código, nombre y precio.';
    return;
  }
  vistaProducto.textContent = `Vista previa: ${codigo} · ${nombre} · Precio: ${precio} COP`;
}
nuevoProducto?.addEventListener('input', actualizarVistaProducto);
actualizarVistaProducto();

nuevoProducto?.addEventListener('submit', async (evento) => {
  // El servidor vuelve a validar TODO: JavaScript solo mejora la experiencia.
  if (!nuevoProducto.reportValidity()) return;
  evento.preventDefault();
  botonGuardar.disabled = true;
  cuadroMensaje.className = 'alert alert-info';
  cuadroMensaje.textContent = 'Guardando producto...';
  try {
    const respuesta = await fetch('/guardar_producto.php', {
      method: 'POST', credentials: 'same-origin',
      headers: {Accept: 'application/json'},
      body: new FormData(nuevoProducto),
    });
    if (respuesta.status === 401 || respuesta.redirected && respuesta.url.includes('/login.php')) {
      window.location.assign('/login.php'); return;
    }
    const datos = await respuesta.json();
    if (!respuesta.ok || datos.estado !== 'ok') {
      if (datos.errores) {
        // Texto, nunca HTML ejecutable.
        const detalles = Object.values(datos.errores).join(' ');
        throw new Error(`${datos.mensaje} ${detalles}`);
      }
      throw new Error(datos.mensaje || `Error HTTP ${respuesta.status}`);
    }
    cuadroMensaje.className = 'alert alert-success';
    cuadroMensaje.textContent = datos.mensaje;
    nuevoProducto.reset();
    actualizarVistaProducto();
    // La consulta READ de productos ya existe y sigue funcionando.
  } catch (error) {
    cuadroMensaje.className = 'alert alert-danger';
    cuadroMensaje.textContent = error instanceof Error ? error.message : 'No se pudo enviar la solicitud.';
  } finally { botonGuardar.disabled = false; }
});

// 7. GUÍA 07: vista previa instantánea de cambios; no altera la base.
const formularioEdicion = seleccionar('#formEditarProducto');
const vistaEdicion = seleccionar('#vistaPreviaEdicion');
function actualizarVistaEdicion() {
  if (!formularioEdicion || !vistaEdicion) return;
  const datos = new FormData(formularioEdicion);
  const codigo = String(datos.get('codigo') || '').trim().toUpperCase();
  const nombre = String(datos.get('nombre') || '').trim();
  const precio = String(datos.get('precio') || '').trim();
  vistaEdicion.textContent = (codigo && nombre && precio)
    ? `Vista previa: ${codigo} · ${nombre} · Precio: ${precio} COP`
    : 'Completa código, nombre y precio para ver la vista previa.';
}
formularioEdicion?.addEventListener('input', actualizarVistaEdicion);
actualizarVistaEdicion();

const formularioStock = seleccionar('#formAjustarStock');
const vistaStock = seleccionar('#vistaPreviaStock');
function actualizarVistaStock() {
  if (!formularioStock || !vistaStock) return;
  const stock = Number(formularioStock.dataset.stockInicial);
  const tipo = String(formularioStock.elements.namedItem('tipo')?.value || '');
  const cantidad = Number(formularioStock.elements.namedItem('cantidad')?.value);
  if (!Number.isInteger(cantidad) || cantidad < 1) {
    vistaStock.textContent = 'Escribe una cantidad positiva para ver el nuevo stock.'; return;
  }
  const nuevo = stock + (tipo === 'entrada' ? cantidad : -cantidad);
  vistaStock.textContent = (nuevo < 0 || nuevo > 999999)
    ? `El cambio no sería válido: ${stock} unidades actuales, movimiento de ${cantidad}.`
    : `Vista previa: ${stock} → ${nuevo} unidades (aún no se ha guardado).`;
}
formularioStock?.addEventListener('input', actualizarVistaStock);
actualizarVistaStock();
