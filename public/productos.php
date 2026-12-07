<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/consultas.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';

$usuario = exigirAcceso();
$esAdmin = $usuario['rol'] === 'administrador';
$paginaActiva = 'productos';
$tituloPagina = 'Inventario de productos';
$subtituloPagina = 'Guía 07 · CREATE, READ, UPDATE y desactivación';
$busqueda = $_GET['q'] ?? '';
if (!is_string($busqueda)) $busqueda = '';
$busqueda = trim($busqueda);
$estado = $_GET['estado'] ?? 'activos';
if (!is_string($estado) || !in_array($estado, ['activos','inactivos','todos'], true)) $estado = 'activos';
if (!$esAdmin) $estado = 'activos'; // Autorización también en servidor.
$mensaje = '';
$flash = $_SESSION['producto_flash'] ?? '';
unset($_SESSION['producto_flash']);
if (!is_string($flash)) $flash = '';
$productos = [];
try {
    $productos = buscarProductos(conectarPDO(), $busqueda, $estado);
} catch (InvalidArgumentException $e) {
    $mensaje = $e->getMessage();
} catch (Throwable $e) {
    error_log('G07: inventario no disponible.');
    $mensaje = 'No fue posible consultar el inventario. Comprueba la conexión a PostgreSQL.';
}
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
  <div><span class="hero-eyebrow">GUÍA 07 · CRUD DE PRODUCTOS</span><h1 class="h3 mt-2">Inventario de productos</h1>
    <p class="mb-0 hero-description">Consulta, edita y desactiva productos sin perder su historial. Las ventas se construirán en las siguientes guías.</p>
  </div>
  <?php if ($esAdmin): ?><a class="btn btn-light fw-semibold" href="/nuevo_producto.php">+ Nuevo producto</a><?php endif; ?>
</section>
<?php if ($flash !== ''): ?><div class="alert alert-success mt-3" role="status"><?= escapar($flash) ?></div><?php endif; ?>
<article class="surface-card mt-4" aria-labelledby="tituloBusqueda">
  <div class="section-heading"><div><p class="section-eyebrow">INVENTARIO</p><h2 class="h5 mb-0" id="tituloBusqueda">Buscar y administrar</h2></div><span class="soft-tag">PDO + Bootstrap</span></div>
  <form action="/productos.php" method="get" id="formBuscarProductos" class="row g-2 align-items-end">
    <div class="col-12 col-md-<?= $esAdmin ? '5' : '9' ?>"><label class="form-label" for="busquedaProductos">Nombre</label>
      <input id="busquedaProductos" name="q" class="form-control" type="search" maxlength="60" value="<?= escapar($busqueda) ?>" placeholder="Buscar por nombre"></div>
    <?php if ($esAdmin): ?><div class="col-12 col-md-4"><label class="form-label" for="filtroEstadoProductos">Estado</label>
      <select id="filtroEstadoProductos" name="estado" class="form-select">
        <option value="activos" <?= $estado === 'activos' ? 'selected' : '' ?>>Activos</option>
        <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
        <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
      </select></div><?php endif; ?>
    <div class="col-12 col-md-3 d-grid"><button class="btn btn-primary" type="submit">Buscar</button></div>
  </form>
  <?php if ($mensaje !== ''): ?><div class="alert alert-warning mt-3" role="alert"><?= escapar($mensaje) ?></div><?php endif; ?>
  <div class="d-flex justify-content-between flex-wrap gap-2 mt-3 mb-2">
    <small id="cantidadResultados" class="text-body-secondary"><?= count($productos) ?> resultados (máximo 30)</small>
    <small id="estadoBusqueda" class="text-body-secondary" role="status" aria-live="polite">Puedes buscar con o sin JavaScript.</small>
  </div>
  <div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Código</th><th>Nombre</th><th class="text-end">Precio</th><th class="text-end">Stock</th><th>Estado</th><?php if ($esAdmin): ?><th>Acciones</th><?php endif; ?></tr></thead>
    <tbody id="tablaProductos">
    <?php foreach ($productos as $producto): ?>
      <?php $activo = in_array($producto['activo'], [true, 't', '1', 1], true); ?>
      <tr><td class="fw-medium"><?= escapar((string)$producto['codigo']) ?></td>
        <td><?= escapar((string)$producto['nombre']) ?></td>
        <td class="text-end"><?= escapar('$' . number_format((float)$producto['precio'], 2, ',', '.')) ?></td>
        <td class="text-end"><?= (int)$producto['stock'] ?></td>
        <td><span class="badge text-bg-<?= $activo ? 'success' : 'secondary' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span></td>
        <?php if ($esAdmin): ?><td><div class="d-flex flex-wrap gap-1">
          <a class="btn btn-sm btn-outline-primary" href="/editar_producto.php?id=<?= (int)$producto['id'] ?>">Editar</a>
          <?php if ($activo): ?><a class="btn btn-sm btn-outline-secondary" href="/ajustar_stock.php?id=<?= (int)$producto['id'] ?>">Stock</a><?php endif; ?>
          <a class="btn btn-sm btn-outline-<?= $activo ? 'warning' : 'success' ?>" href="/estado_producto.php?id=<?= (int)$producto['id'] ?>"><?= $activo ? 'Desactivar' : 'Reactivar' ?></a>
        </div></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if ($productos === []): ?><tr><td colspan="<?= $esAdmin ? '6' : '5' ?>" class="text-body-secondary py-4">Sin resultados o sin conexión con PostgreSQL.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <p class="small text-body-secondary mt-3 mb-0">El listado muestra como máximo 30 productos. Una desactivación conserva facturas y movimientos asociados.</p>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
