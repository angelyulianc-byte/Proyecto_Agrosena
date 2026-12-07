<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/facturas_historial.php';

$usuario = exigirAcceso();
$paginaActiva = 'historial';
$tituloPagina = 'Historial de facturas';
$subtituloPagina = 'Guía 11 · Consulta, filtros, impresión y PDF';
$aviso = '';
$resultados = null;
$filtros = ['q' => '', 'estado' => 'todos', 'desde' => '', 'hasta' => '', 'pagina' => 1];
try {
    $filtros = filtrosFacturas($_GET);
    $resultados = listarFacturas(conectarPDO(), $filtros, $usuario);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    $aviso = $e->getMessage();
} catch (Throwable $e) {
    error_log('Guía 11: historial no disponible [' . get_class($e) . '].');
    http_response_code(503);
    $aviso = 'No se pudo consultar el historial. Revisa PostgreSQL, PDO y los permisos.';
}

function enlacePaginaHistorial(array $filtros, int $pagina): string
{
    $filtros['pagina'] = $pagina;
    return '/historial_facturas.php?' . http_build_query($filtros);
}

require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
  <div>
    <span class="hero-eyebrow">GUÍA 11 · HISTORIAL</span>
    <h1 class="h3 mt-2 mb-2">Facturas registradas</h1>
    <p class="hero-description mb-0">Consulta tus comprobantes, filtra por fechas y abre el detalle para imprimir o guardar un PDF.</p>
  </div>
  <a href="/facturacion.php" class="btn btn-light fw-semibold">Nueva factura</a>
</section>
<div class="alert alert-info mt-3" role="note">Comprobantes <strong>académicos</strong>: los identificadores no representan numeración fiscal y no son facturas electrónicas DIAN.</div>
<section class="surface-card mt-3" aria-labelledby="tituloFiltrosFactura">
  <p class="section-eyebrow">PASO 1 · FILTRAR</p>
  <h2 class="h5" id="tituloFiltrosFactura">Buscar comprobantes</h2>
  <form method="get" action="/historial_facturas.php" class="row g-3">
    <div class="col-12 col-lg-4">
      <label class="form-label" for="busquedaHistorial">Número, cliente o documento</label>
      <input class="form-control" name="q" id="busquedaHistorial" maxlength="60" value="<?= escapar($filtros['q']) ?>" placeholder="FAC-..., Ana o ADSO-9001">
    </div>
    <div class="col-12 col-sm-4 col-lg-2">
      <label class="form-label" for="estadoHistorial">Estado</label>
      <select class="form-select" name="estado" id="estadoHistorial">
        <?php foreach (['todos' => 'Todos', 'emitida' => 'Emitida', 'borrador' => 'Borrador', 'anulada' => 'Anulada'] as $clave => $etiqueta): ?>
          <option value="<?= escapar($clave) ?>" <?= $filtros['estado'] === $clave ? 'selected' : '' ?>><?= escapar($etiqueta) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
      <label class="form-label" for="desdeHistorial">Desde</label>
      <input class="form-control" type="date" name="desde" id="desdeHistorial" value="<?= escapar($filtros['desde']) ?>">
    </div>
    <div class="col-6 col-sm-4 col-lg-2">
      <label class="form-label" for="hastaHistorial">Hasta</label>
      <input class="form-control" type="date" name="hasta" id="hastaHistorial" value="<?= escapar($filtros['hasta']) ?>">
    </div>
    <div class="col-12 col-lg-2 d-flex align-items-end gap-2">
      <button class="btn btn-primary flex-fill" type="submit">Buscar</button>
      <a class="btn btn-outline-secondary" href="/historial_facturas.php">Limpiar</a>
    </div>
  </form>
</section>
<section class="surface-card mt-3" aria-labelledby="tituloTablaFacturas">
  <div class="section-heading">
    <div><p class="section-eyebrow">PASO 2 · CONSULTAR</p><h2 class="h5 mb-0" id="tituloTablaFacturas">Resultados del historial</h2></div>
    <span class="soft-tag"><?= $resultados !== null ? (int)$resultados['total'] . ' registros' : 'Sin conexión' ?></span>
  </div>
  <?php if ($aviso !== ''): ?>
    <div class="alert alert-warning" role="alert"><?= escapar($aviso) ?></div>
  <?php elseif ($resultados !== null): ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Número</th><th>Fecha (Bogotá)</th><th>Cliente</th><th>Responsable</th><th>Estado</th><th class="text-end">Total</th><th>Acciones</th></tr></thead>
        <tbody>
          <?php foreach ($resultados['filas'] as $fila): ?>
            <tr>
              <td class="fw-semibold text-nowrap"><?= escapar((string)$fila['numero']) ?></td>
              <td class="text-nowrap"><?= escapar(fechaLocalFactura((string)$fila['fecha'])) ?></td>
              <td><?= escapar((string)$fila['cliente']) ?><div class="small text-body-secondary"><?= escapar((string)$fila['documento']) ?></div></td>
              <td><?= escapar((string)$fila['vendedor']) ?></td>
              <td><span class="badge text-bg-secondary"><?= escapar((string)$fila['estado']) ?></span></td>
              <td class="text-end text-nowrap"><?= escapar(pesosHistorial((string)$fila['total'])) ?></td>
              <td><a class="btn btn-outline-primary btn-sm text-nowrap" href="/ver_factura.php?id=<?= (int)$fila['id'] ?>">Ver factura</a></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($resultados['filas'] === []): ?>
            <tr><td colspan="7" class="text-body-secondary py-4">No encontramos facturas con esos filtros. Modifica la búsqueda.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($resultados['paginas'] > 1): ?>
      <nav aria-label="Páginas del historial" class="mt-3">
        <ul class="pagination flex-wrap gap-1 mb-0">
          <?php for ($p = max(1, $resultados['pagina'] - 2); $p <= min($resultados['paginas'], $resultados['pagina'] + 2); $p++): ?>
            <li class="page-item <?= $p === $resultados['pagina'] ? 'active' : '' ?>">
              <a class="page-link" href="<?= escapar(enlacePaginaHistorial($filtros, $p)) ?>" <?= $p === $resultados['pagina'] ? 'aria-current="page"' : '' ?>><?= $p ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>
    <p class="small text-body-secondary mt-2 mb-0">Página <?= (int)$resultados['pagina'] ?> de <?= (int)$resultados['paginas'] ?>. Orden: más recientes primero.</p>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
