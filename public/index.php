<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/consultas.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';

// Primero la autenticación; nunca generamos HTML antes de esta comprobación.
$usuario = exigirAcceso();
$paginaActiva = 'inicio';
$tituloPagina = 'Panel administrativo';
$subtituloPagina = 'Resumen del sistema de ventas';
$resumen = null;
$bajoStock = [];
$facturasDemo = [];
$avisoBD = '';

try {
    $pdo = conectarPDO();
    $resumen = obtenerResumen($pdo);
    $bajoStock = obtenerBajoStock($pdo);
    $facturasDemo = obtenerFacturasDemo($pdo);
} catch (Throwable $e) {
    // El mensaje técnico se reserva al registro del servidor.
    error_log('Guía 05: datos del panel no disponibles.');
    $avisoBD = 'Los indicadores no están disponibles. Revisa PostgreSQL y la conexión PDO.';
}

require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center">
  <div>
    <span class="hero-eyebrow">GUÍA 06 · CREATE Y READ</span>
    <h1 class="h3 mt-2 mb-2">Bienvenido, <?= escapar((string)$usuario['nombre']) ?></h1>
    <p class="mb-0 hero-description">Consulta los indicadores, explora el inventario y registra productos con una cuenta de administrador.</p>
  </div>
  <div class="hero-action">
    <a href="/productos.php" class="btn btn-light btn-sm fw-semibold">Explorar inventario</a>
  </div>
</section>

<?php if ($avisoBD !== ''): ?>
  <div class="alert alert-warning mt-3" role="alert"><?= escapar($avisoBD) ?></div>
<?php endif; ?>

<section class="mt-4" aria-labelledby="tituloIndicadores">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><p class="section-eyebrow">INFORMACIÓN GENERAL</p><h2 id="tituloIndicadores" class="h5 mb-0">Indicadores del negocio</h2></div>
    <button class="btn btn-outline-primary btn-sm" type="button" id="botonResumen">↻ Actualizar cifras</button>
  </div>
  <div class="row g-3">
    <?php
    $indicadores = [
        ['id' => 'cifraProductos', 'titulo' => 'Productos activos', 'valor' => $resumen['productos'] ?? null, 'icono' => '▦'],
        ['id' => 'cifraStock', 'titulo' => 'Unidades en stock', 'valor' => $resumen['unidades_stock'] ?? null, 'icono' => '▤'],
        ['id' => 'cifraClientes', 'titulo' => 'Clientes activos', 'valor' => $resumen['clientes'] ?? null, 'icono' => '♙'],
        ['id' => 'cifraFacturas', 'titulo' => 'Facturas emitidas', 'valor' => $resumen['facturas'] ?? null, 'icono' => '▣'],
    ];
    foreach ($indicadores as $indicador):
    ?>
      <div class="col-12 col-sm-6 col-xl-3">
        <article class="metric-card h-100">
          <div class="metric-icon" aria-hidden="true"><?= escapar($indicador['icono']) ?></div>
          <p class="metric-label"><?= escapar($indicador['titulo']) ?></p>
          <div class="metric-number" id="<?= escapar($indicador['id']) ?>"><?= $indicador['valor'] === null ? '—' : (int)$indicador['valor'] ?></div>
          <small class="text-body-secondary">Datos desde PostgreSQL 18</small>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="small text-body-secondary mt-2 mb-0" id="estadoResumen" role="status" aria-live="polite">Pulsa actualizar o espera la próxima actualización periódica (45 s, si la pestaña está visible).</p>
</section>

<div class="row g-3 mt-1">
  <section class="col-12 col-xl-7" aria-labelledby="tituloAvisos">
    <article class="surface-card h-100">
      <div class="section-heading"><div><p class="section-eyebrow">INVENTARIO</p><h2 class="h5 mb-0" id="tituloAvisos">Productos con bajo stock</h2></div><span class="soft-tag">Stock ≤ 5</span></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th scope="col">Código</th><th scope="col">Producto</th><th scope="col" class="text-end">Unidades</th></tr></thead>
          <tbody>
          <?php foreach ($bajoStock as $producto): ?>
            <tr>
              <td><span class="fw-medium"><?= escapar((string)$producto['codigo']) ?></span></td>
              <td><?= escapar((string)$producto['nombre']) ?></td>
              <td class="text-end"><span class="stock-tag <?= (int)$producto['stock'] === 0 ? 'stock-zero' : 'stock-low' ?>"><?= (int)$producto['stock'] ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($bajoStock === []): ?>
            <tr><td colspan="3" class="text-body-secondary py-4">No hay alertas de stock o la consulta está temporalmente disponible solo desde el laboratorio.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </article>
  </section>
  <section class="col-12 col-xl-5" aria-labelledby="tituloServidor">
    <article class="surface-card h-100">
      <div class="section-heading"><div><p class="section-eyebrow">COMUNICACIÓN</p><h2 class="h5 mb-0" id="tituloServidor">PHP y JavaScript</h2></div><span class="soft-tag">fetch API</span></div>
      <p class="text-body-secondary small">La interfaz consulta un servicio protegido de PHP y recibe su respuesta como JSON sin recargar el sitio.</p>
      <div id="estadoConexion" class="connection-result" role="status" aria-live="polite">Aún no se ha comprobado el servidor.</div>
      <button id="botonComprobar" class="btn btn-primary w-100 mt-3" type="button">Comprobar comunicación</button>
      <div class="time-strip mt-3"><span>Hora de Colombia</span><strong id="reloj" aria-live="off">--:--:--</strong></div>
    </article>
  </section>
</div>

<section class="mt-3" aria-labelledby="tituloFacturas">
  <article class="surface-card">
    <div class="section-heading"><div><p class="section-eyebrow">DATOS DE PRÁCTICA</p><h2 class="h5 mb-0" id="tituloFacturas">Últimas facturas de demostración</h2></div><span class="soft-tag">Solo lectura</span></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th scope="col">Número</th><th scope="col">Cliente</th><th scope="col" class="text-end">Total</th></tr></thead>
        <tbody>
        <?php foreach ($facturasDemo as $factura): ?>
          <tr><td><?= escapar((string)$factura['numero']) ?></td><td><?= escapar((string)$factura['cliente']) ?></td><td class="text-end"><?= escapar('$' . number_format((float)$factura['total'], 2, ',', '.')) ?></td></tr>
        <?php endforeach; ?>
        <?php if ($facturasDemo === []): ?>
          <tr><td colspan="3" class="text-body-secondary py-4">No hay facturas de demostración o no fue posible realizar la consulta.</td></tr>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </article>
</section>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
