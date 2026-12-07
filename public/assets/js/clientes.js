"use strict";
// GUIA 08: mejora progresiva. El formulario GET funciona también sin JavaScript.
const formularioClientes = document.querySelector('#formBuscarClientes');
const cuerpoClientes = document.querySelector('#tablaClientes');
if (formularioClientes && cuerpoClientes) {
  const entrada = document.querySelector('#buscarCliente');
  const estado = document.querySelector('#estadoCliente');
  const aviso = document.querySelector('#estadoBuscarClientes');
  const contador = document.querySelector('#cantidadClientes');
  const esAdmin = cuerpoClientes.dataset.admin === '1';
  let temporizador = null;
  let peticion = null;

  function celda(texto) {
    const td = document.createElement('td');
    td.textContent = String(texto ?? '—');
    return td;
  }
  function enlace(etiqueta, destino, clases) {
    const a = document.createElement('a');
    a.textContent = etiqueta;
    a.href = destino;
    a.className = 'btn btn-sm ' + clases;
    return a;
  }
  function pintar(datos) {
    const fragmento = document.createDocumentFragment();
    datos.forEach((cliente) => {
      const fila = document.createElement('tr');
      fila.append(celda(cliente.documento), celda(cliente.nombre));
      fila.append(celda(cliente.correo), celda(cliente.telefono));
      const tdEstado = document.createElement('td');
      const badge = document.createElement('span');
      const activo = [true, 't', '1', 1].includes(cliente.activo);
      badge.className = 'badge text-bg-' + (activo ? 'success' : 'secondary');
      badge.textContent = activo ? 'Activo' : 'Inactivo';
      tdEstado.append(badge);
      fila.append(tdEstado);
      if (esAdmin) {
        const acciones = document.createElement('td');
        const botones = document.createElement('div');
        botones.className = 'd-flex flex-wrap gap-1';
        // ID generado por PostgreSQL, convertido en número entero positivo.
        const id = Number(cliente.id);
        if (Number.isSafeInteger(id) && id > 0) {
          botones.append(enlace('Editar', '/editar_cliente.php?id=' + id, 'btn-outline-primary'));
          botones.append(enlace(activo ? 'Desactivar' : 'Reactivar', '/estado_cliente.php?id=' + id,
            activo ? 'btn-outline-warning' : 'btn-outline-success'));
        }
        acciones.append(botones);
        fila.append(acciones);
      }
      fragmento.append(fila);
    });
    if (!datos.length) {
      const tr = document.createElement('tr');
      const td = celda('No hay clientes para mostrar.');
      td.colSpan = esAdmin ? 6 : 5;
      tr.append(td);
      fragmento.append(tr);
    }
    cuerpoClientes.replaceChildren(fragmento);
    contador.textContent = datos.length + ' resultados (máximo 30)';
  }
  async function buscar() {
    peticion?.abort();
    peticion = new AbortController();
    const parametros = new URLSearchParams({ q: entrada.value, estado: estado?.value ?? 'activos' });
    aviso.textContent = 'Buscando clientes...';
    try {
      const respuesta = await fetch('/api/clientes.php?' + parametros.toString(), {
        credentials: 'same-origin', cache: 'no-store',
        headers: { Accept: 'application/json' }, signal: peticion.signal,
      });
      if (respuesta.status === 401) { location.assign('/login.php'); return; }
      if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
      const datos = await respuesta.json();
      if (datos.estado !== 'ok' || !Array.isArray(datos.clientes)) throw new Error('JSON inesperado');
      pintar(datos.clientes);
      aviso.textContent = 'Resultados actualizados desde PostgreSQL.';
    } catch (error) {
      if (error.name !== 'AbortError') aviso.textContent = 'No se pudo actualizar. Usa el botón Buscar.';
    }
  }
  entrada?.addEventListener('input', () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(buscar, 350);
  });
  estado?.addEventListener('change', buscar);
}
