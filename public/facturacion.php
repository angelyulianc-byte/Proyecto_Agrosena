<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';

// Permite ingresar tanto a administradores como a vendedores activos.
$usuario = exigirAcceso();
$paginaActiva = 'facturacion';
$tituloPagina = 'Facturación · Guardar venta';
$subtituloPagina = 'Guía 10 · Transacciones y guardado seguro';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center">
  <div>
    <span class="hero-eyebrow">GUÍA 10 · FACTURACIÓN II</span>
    <h1 class="h3 mt-2">Prepara y guarda una factura de práctica</h1>
    <p class="hero-description mb-0">Selecciona un cliente y agrega productos disponibles. Los importes se calculan como vista previa. PHP vuelve a validarlos antes de guardar.</p>
  </div>
  <span class="hero-chip">Guardado mediante PostgreSQL 18</span>
</section>
<noscript><div class="alert alert-warning mt-3" role="alert">Este taller necesita JavaScript para armar la factura provisional. Actívalo y vuelve a cargar.</div></noscript>
<div class="alert alert-info mt-3" role="note">
  <strong>Antes de comenzar:</strong> al confirmar, la factura, sus líneas y las salidas de inventario se guardarán en PostgreSQL 18.
  El impuesto se mantiene en <strong>0,00</strong> únicamente como práctica académica; estos comprobantes NO son facturas electrónicas DIAN.
</div>
<div class="row g-3 mt-1">
  <section class="col-12 col-xl-7" aria-labelledby="tituloCatalogos">
    <div class="surface-card mb-3">
      <p class="section-eyebrow mb-1">PASO 1 · CLIENTE</p>
      <h2 id="tituloCatalogos" class="h5">Seleccionar cliente activo</h2>
      <label for="buscarClienteFactura" class="form-label">Buscar por nombre o documento</label>
      <input type="search" class="form-control" id="buscarClienteFactura" maxlength="60" autocomplete="off"
             placeholder="Ej.: Cliente de práctica o ADSO-9001">
      <small id="avisoClienteFactura" class="text-body-secondary d-block mt-2" role="status" aria-live="polite">Consultando clientes...</small>
      <div id="resultadosClientesFactura" class="catalogo-resultados mt-2" aria-label="Resultados de clientes"></div>
      <div class="seleccion-actual mt-3" id="clienteSeleccionadoFactura" role="status" aria-live="polite">No has seleccionado un cliente.</div>
    </div>
    <div class="surface-card">
      <p class="section-eyebrow mb-1">PASO 2 · PRODUCTOS</p>
      <h2 class="h5">Buscar y agregar productos</h2>
      <label for="buscarProductoFactura" class="form-label">Buscar por nombre o código</label>
      <input type="search" class="form-control" id="buscarProductoFactura" maxlength="60" autocomplete="off" placeholder="Ej.: Mouse, TEC-001...">
      <small id="avisoProductoFactura" class="text-body-secondary d-block mt-2" role="status" aria-live="polite">Consultando productos...</small>
      <div id="resultadosProductosFactura" class="catalogo-resultados mt-2" aria-label="Resultados de productos"></div>
    </div>
  </section>
  <section class="col-12 col-xl-5" aria-labelledby="tituloResumenFactura">
    <article class="surface-card resumen-factura">
      <p class="section-eyebrow mb-1">PASO 3 · RESUMEN</p>
      <h2 id="tituloResumenFactura" class="h5">Factura lista para registrar</h2>
      <div class="d-flex justify-content-between text-body-secondary small mb-3">
        <span>Estado del documento</span><span class="badge text-bg-warning" id="estadoGuardadoFactura">En preparación</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle" aria-label="Productos agregados a la factura">
          <thead><tr><th>Producto</th><th style="width:82px">Cantidad</th><th class="text-end">Subtotal</th><th></th></tr></thead>
          <tbody id="lineasFactura"><tr><td colspan="4" class="text-body-secondary py-4">Aún no agregas productos.</td></tr></tbody>
        </table>
      </div>
      <div class="factura-totales mt-3" aria-live="polite">
        <div><span>Productos diferentes</span><strong id="contadorLineasFactura">0</strong></div>
        <div><span>Subtotal</span><strong id="subtotalFactura">$0,00</strong></div>
        <div><span>Impuesto de ejemplo (0 %)</span><strong id="impuestoFactura">$0,00</strong></div>
        <div class="total"><span>Total provisional</span><strong id="totalFactura">$0,00</strong></div>
      </div>
      <div id="avisoFactura" class="small mt-3" role="status" aria-live="polite">Selecciona un cliente y agrega productos.</div>
      <div class="d-grid gap-2 mt-3">
        <button type="button" id="verEstructuraFactura" class="btn btn-outline-primary">Ver JSON que se enviará a PHP</button>
        <button type="button" id="limpiarFactura" class="btn btn-outline-secondary">Limpiar vista previa</button>
        <input type="hidden" id="csrfFactura" value="<?= escapar(tokenCsrf()) ?>">
        <button type="button" id="guardarFactura" class="btn btn-primary" aria-describedby="notaGuardado">Guardar factura en PostgreSQL</button>
        <small id="notaGuardado" class="text-body-secondary">PHP validará cliente, precios y existencias reales antes de confirmar la transacción.</small>
      </div>
      <pre id="jsonVistaFactura" class="vista-json mt-3 d-none" aria-label="JSON de la vista previa"></pre>
    </article>
  </section>
</div>
<section class="surface-card mt-3" aria-label="Indicaciones finales">
  <p class="section-eyebrow">PASO 4 · COMPROBAR</p>
  <p class="mb-0">Comprueba que el subtotal cambia al variar las cantidades y que el sistema no permite agregar más unidades que las existentes. Abre pgAdmin o psql: al guardar una factura, las tablas <code>facturas</code>, <code>detalle_factura</code> y <code>movimientos_inventario</code> deben contener nuevos registros y el stock disminuir correctamente.</p>
</section>
<script src="/assets/js/facturacion_calculos.js" defer></script>
<script src="/assets/js/facturacion.js" defer></script>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
