"use strict";
// Guía 10: la vista previa sigue en memoria, pero un POST seguro guarda en PostgreSQL.
(() => {
  const contenedor = document.querySelector('#lineasFactura');
  if (!contenedor || !window.ADSOFacturacion) return;
  const calc = window.ADSOFacturacion;
  const $ = (s) => document.querySelector(s);
  const clienteInput = $('#buscarClienteFactura');
  const productoInput = $('#buscarProductoFactura');
  const clientesLista = $('#resultadosClientesFactura');
  const productosLista = $('#resultadosProductosFactura');
  const estadoCliente = $('#avisoClienteFactura');
  const estadoProducto = $('#avisoProductoFactura');
  const aviso = $('#avisoFactura');
  let cliente = null;
  let guardando = false;
  const botonGuardarFactura = $("#guardarFactura");
  let lineas = [];
  let ultimoCliente = [];
  let ultimosProductos = [];
  const controladores = { clientes: null, productos: null };
  const temporizadores = { clientes: null, productos: null };

  function mostrarError(mensaje) { aviso.textContent = mensaje; aviso.className = 'small mt-3 text-danger'; }
  function mostrarInfo(mensaje) { aviso.textContent = mensaje; aviso.className = 'small mt-3 text-body-secondary'; }
  function celda(texto) { const td = document.createElement('td'); td.textContent = String(texto); return td; }
  function consultaUrl(tipo, q) { return '/api/catalogo_facturacion.php?' + new URLSearchParams({tipo, q}).toString(); }

  async function obtener(tipo, q, destino, estado) {
    controladores[tipo]?.abort();
    const controlador = new AbortController();
    controladores[tipo] = controlador;
    estado.textContent = 'Buscando ' + tipo + '...';
    try {
      const respuesta = await fetch(consultaUrl(tipo, q), {
        method: 'GET', credentials: 'same-origin', cache: 'no-store',
        headers: { Accept: 'application/json' }, signal: controlador.signal,
      });
      if (respuesta.status === 401) { window.location.assign('/login.php'); return; }
      if (!respuesta.ok) throw new Error('HTTP ' + respuesta.status);
      const json = await respuesta.json();
      if (json.estado !== 'ok' || !Array.isArray(json.resultados)) throw new Error('Respuesta inesperada');
      if (tipo === 'clientes') { ultimoCliente = json.resultados; pintarClientes(); }
      else { ultimosProductos = json.resultados; pintarProductos(); }
      estado.textContent = json.resultados.length + ' resultados (máximo 20).';
    } catch (error) {
      if (error.name === 'AbortError') return;
      destino.replaceChildren();
      estado.textContent = 'No se pudo consultar ' + tipo + '. Revisa sesión, conexión y permisos.';
    }
  }

  function botonCatalogo(titulo, subtitulo, accion, indice, etiqueta) {
    const boton = document.createElement('button');
    boton.type = 'button'; boton.className = 'catalogo-opcion';
    boton.dataset.accion = accion; boton.dataset.indice = String(indice);
    const izquierda = document.createElement('span');
    const strong = document.createElement('strong'); strong.textContent = titulo;
    const small = document.createElement('small'); small.textContent = subtitulo;
    izquierda.append(strong, small);
    const derecha = document.createElement('span');
    derecha.className = 'btn btn-sm btn-outline-primary'; derecha.textContent = etiqueta;
    boton.append(izquierda, derecha);
    return boton;
  }
  function pintarClientes() {
    const frag = document.createDocumentFragment();
    ultimoCliente.forEach((c, i) => frag.append(botonCatalogo(c.nombre, 'Documento: ' + c.documento, 'cliente', i, 'Elegir')));
    if (!ultimoCliente.length) {
      const div = document.createElement('p'); div.className = 'p-3 small text-body-secondary mb-0';
      div.textContent = 'No se encontraron clientes activos.'; frag.append(div);
    }
    clientesLista.replaceChildren(frag);
  }
  function pintarProductos() {
    const frag = document.createDocumentFragment();
    ultimosProductos.forEach((p, i) => {
      let precio;
      try { precio = calc.formatoPesos(calc.centavos(p.precio)); }
      catch (_) { return; }
      frag.append(botonCatalogo(p.nombre, p.codigo + ' · ' + precio + ' · Stock: ' + p.stock, 'producto', i, 'Agregar'));
    });
    if (!frag.childNodes.length) {
      const div = document.createElement('p'); div.className = 'p-3 small text-body-secondary mb-0';
      div.textContent = 'No hay productos activos con existencias.'; frag.append(div);
    }
    productosLista.replaceChildren(frag);
  }

  clientesLista.addEventListener('click', (evento) => {
    const btn = evento.target.closest('button[data-accion="cliente"]');
    if (!btn) return;
    const elegido = ultimoCliente[Number(btn.dataset.indice)];
    if (!elegido || !Number.isSafeInteger(Number(elegido.id))) return;
    cliente = { id: Number(elegido.id), nombre: elegido.nombre, documento: elegido.documento };
    $('#clienteSeleccionadoFactura').textContent = 'Cliente: ' + cliente.nombre + ' · ' + cliente.documento;
    mostrarInfo('Cliente seleccionado. Agrega productos para continuar.');
  });
  productosLista.addEventListener('click', (evento) => {
    const btn = evento.target.closest('button[data-accion="producto"]');
    if (!btn) return;
    const p = ultimosProductos[Number(btn.dataset.indice)];
    if (!p) return;
    const id = Number(p.id), stock = Number(p.stock);
    if (!Number.isSafeInteger(id) || id < 1 || !Number.isSafeInteger(stock) || stock < 1) return;
    if (lineas.some((x) => x.id === id)) { mostrarError('Este producto ya está incluido. Modifica su cantidad.'); return; }
    if (lineas.length >= calc.MAX_LINEAS) { mostrarError('Máximo 20 productos diferentes.'); return; }
    try {
      calc.centavos(p.precio);
      lineas.push({id, codigo: p.codigo, nombre: p.nombre, precio: p.precio, stock, cantidad: 1});
      actualizarVista();
      mostrarInfo('Producto agregado. Ajusta la cantidad si lo necesitas.');
    } catch (e) { mostrarError(e.message); }
  });

  function pintarTotales() {
    const total = calc.calcular(lineas);
    $('#contadorLineasFactura').textContent = String(lineas.length);
    $('#subtotalFactura').textContent = calc.formatoPesos(total.subtotalCentavos);
    $('#impuestoFactura').textContent = calc.formatoPesos(total.impuestoCentavos);
    $('#totalFactura').textContent = calc.formatoPesos(total.totalCentavos);
    $('#jsonVistaFactura').classList.add('d-none');
  }

  function actualizarVista() {
    const frag = document.createDocumentFragment();
    lineas.forEach((p) => {
      const tr = document.createElement('tr');
      const nombre = document.createElement('td');
      const strong = document.createElement('div'); strong.className = 'nombre-linea'; strong.textContent = p.nombre;
      const small = document.createElement('small'); small.className = 'detalle-linea';
      small.textContent = p.codigo + ' · ' + calc.formatoPesos(calc.centavos(p.precio));
      nombre.append(strong, small);
      const tdCantidad = document.createElement('td');
      const input = document.createElement('input');
      input.className = 'form-control form-control-sm cantidad-factura';
      input.type = 'number'; input.min = '1'; input.max = String(Math.min(p.stock, calc.MAX_CANTIDAD));
      input.step = '1'; input.value = String(p.cantidad);
      input.dataset.id = String(p.id);
      input.setAttribute('aria-label', 'Cantidad de ' + p.nombre);
      tdCantidad.append(input);
      const tdSubtotal = celda(calc.formatoPesos(calc.centavos(p.precio) * p.cantidad));
      tdSubtotal.className = 'text-end text-nowrap';
      const acciones = document.createElement('td');
      const quitar = document.createElement('button');
      quitar.type = 'button'; quitar.textContent = '×'; quitar.className = 'btn btn-sm btn-outline-danger';
      quitar.dataset.quitar = String(p.id); quitar.setAttribute('aria-label', 'Quitar ' + p.nombre);
      acciones.append(quitar);
      tr.append(nombre, tdCantidad, tdSubtotal, acciones);
      frag.append(tr);
    });
    if (!lineas.length) {
      const tr = document.createElement('tr'); const td = celda('Aún no agregas productos.');
      td.colSpan = 4; td.className = 'text-body-secondary py-4'; tr.append(td); frag.append(tr);
    }
    contenedor.replaceChildren(frag);
    pintarTotales();
  }

  // En cada entrada válida actualizamos los importes de inmediato, sin quitar foco.
  contenedor.addEventListener('input', (evento) => {
    const campo = evento.target.closest('input[data-id]');
    if (!campo) return;
    const linea = lineas.find((p) => p.id === Number(campo.dataset.id));
    if (!linea) return;
    try {
      linea.cantidad = calc.cantidadValida(campo.value, linea.stock);
      const fila = campo.closest('tr');
      fila.querySelector('td:nth-child(3)').textContent = calc.formatoPesos(
        calc.centavos(linea.precio) * linea.cantidad
      );
      pintarTotales();
      mostrarInfo('Total provisional actualizado.');
    } catch (e) {
      mostrarError(e.message);
    }
  });

  contenedor.addEventListener('change', (evento) => {
    const campo = evento.target.closest('input[data-id]');
    if (!campo) return;
    const linea = lineas.find((p) => p.id === Number(campo.dataset.id));
    if (!linea) return;
    try { linea.cantidad = calc.cantidadValida(campo.value, linea.stock); actualizarVista(); mostrarInfo('Cantidad actualizada.'); }
    catch (e) { campo.value = String(linea.cantidad); mostrarError(e.message); }
  });
  contenedor.addEventListener('click', (evento) => {
    const btn = evento.target.closest('button[data-quitar]');
    if (!btn) return;
    lineas = lineas.filter((p) => p.id !== Number(btn.dataset.quitar));
    actualizarVista(); mostrarInfo('Producto retirado de la vista previa.');
  });
  $('#limpiarFactura').addEventListener('click', () => {
    cliente = null; lineas = []; clienteInput.value = ''; productoInput.value = '';
    $('#clienteSeleccionadoFactura').textContent = 'No has seleccionado un cliente.';
    actualizarVista(); mostrarInfo('Vista previa limpiada. No había registros guardados.');
    buscar('clientes', clienteInput.value); buscar('productos', productoInput.value);
  });
  $('#verEstructuraFactura').addEventListener('click', () => {
    if (!cliente || !lineas.length) { mostrarError('Selecciona un cliente y agrega al menos un producto.'); return; }
    const estructura = { cliente_id: cliente.id, detalle: lineas.map((p) => ({ producto_id: p.id, cantidad: p.cantidad })) };
    const pre = $('#jsonVistaFactura'); pre.textContent = JSON.stringify(estructura, null, 2);
    pre.classList.toggle('d-none');
    mostrarInfo('Este JSON contiene identificadores y cantidades, sin precios confiables del navegador.');
  });

  // 4. Enviar SOLO cliente_id, producto_id y cantidad: PHP recalcula todo.
  botonGuardarFactura.addEventListener('click', async () => {
    if (guardando) return;
    if (!cliente || lineas.length === 0) {
      mostrarError('Selecciona un cliente y al menos un producto.'); return;
    }
    try {
      // Comprobar lo escrito en los campos, no solo el último estado guardado.
      for (const campo of contenedor.querySelectorAll('input[data-id]')) {
        const linea = lineas.find(p => p.id === Number(campo.dataset.id));
        if (!linea) throw new Error('Producto desconocido en el formulario.');
        const cantidad = calc.cantidadValida(campo.value, linea.stock);
        linea.cantidad = cantidad;
      }
      calc.calcular(lineas);
    } catch (error) { mostrarError(error.message); return; }

    if (!window.confirm('¿Confirmas el guardado de esta factura de práctica? Se descontará el inventario.')) return;
    const payload = {
      cliente_id: cliente.id,
      detalle: lineas.map(p => ({ producto_id: p.id, cantidad: p.cantidad })),
    };
    guardando = true;
    botonGuardarFactura.disabled = true;
    botonGuardarFactura.textContent = 'Guardando factura...';
    mostrarInfo('Consultando precios y stock en PostgreSQL.');
    try {
      const respuesta = await fetch('/api/guardar_factura.php', {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': $('#csrfFactura').value,
        },
        body: JSON.stringify(payload),
      });
      if (respuesta.status === 401) { window.location.assign('/login.php'); return; }
      const datos = await respuesta.json();
      if (!respuesta.ok || datos.estado !== 'ok' || !datos.factura) {
        throw new Error(datos.mensaje || 'No fue posible guardar la factura.');
      }
      const numero = String(datos.factura.numero);
      const total = String(datos.factura.total);
      cliente = null;
      lineas = [];
      clienteInput.value = '';
      productoInput.value = '';
      $('#clienteSeleccionadoFactura').textContent = 'No has seleccionado un cliente.';
      actualizarVista();
      $('#estadoGuardadoFactura').textContent = 'Guardada';
      $('#estadoGuardadoFactura').className = 'badge text-bg-success';
      aviso.textContent = 'Factura ' + numero + ' registrada correctamente. Total confirmado: $' + total +
        ' COP. Comprueba el registro en PostgreSQL.';
      aviso.className = 'alert alert-success mt-3';
      // La API devuelve el ID interno; se valida antes de usarlo en la URL.
      const facturaId = Number(datos.factura.id);
      if (Number.isSafeInteger(facturaId) && facturaId > 0) {
        const enlace = document.createElement('a');
        enlace.href = '/ver_factura.php?id=' + encodeURIComponent(String(facturaId));
        enlace.className = 'btn btn-sm btn-success ms-2';
        enlace.textContent = 'Ver e imprimir factura';
        aviso.append(enlace);
      }
      buscar('clientes', ''); buscar('productos', '');
    } catch (error) {
      // Puede ocurrir después de una pérdida de conexión: comprobar psql antes de reintentar.
      mostrarError('No se confirmó el guardado: ' + error.message +
        ' Si se perdió la conexión, revisa las facturas recientes antes de reintentar.');
    } finally {
      guardando = false;
      botonGuardarFactura.disabled = false;
      botonGuardarFactura.textContent = 'Guardar factura en PostgreSQL';
    }
  });

  function buscar(tipo, texto) {
    const destino = tipo === 'clientes' ? clientesLista : productosLista;
    const estado = tipo === 'clientes' ? estadoCliente : estadoProducto;
    if (new TextEncoder().encode(texto.trim()).length > 60) {
      estado.textContent = 'Escribe máximo 60 bytes de búsqueda.'; destino.replaceChildren(); return;
    }
    obtener(tipo, texto.trim(), destino, estado);
  }
  function programar(tipo, campo) {
    campo.addEventListener('input', () => {
      clearTimeout(temporizadores[tipo]);
      temporizadores[tipo] = setTimeout(() => buscar(tipo, campo.value), 350);
    });
  }
  programar('clientes', clienteInput); programar('productos', productoInput);
  actualizarVista(); buscar('clientes', ''); buscar('productos', '');
})();
