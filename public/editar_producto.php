<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/productos_edicion.php';

$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Acceso restringido.'); }
$id = idProductoValido($_GET['id'] ?? null);
if ($id === null) { http_response_code(400); exit('Identificador inválido.'); }
try { $producto = obtenerProductoParaGestion(conectarPDO(), $id); }
catch (Throwable $e) { error_log('G07: error leyendo producto.'); http_response_code(503); exit('No se pudo cargar el producto.'); }
if ($producto === null) { http_response_code(404); exit('Producto no encontrado.'); }

$errores = $_SESSION['editar_errores'] ?? [];
$anteriores = $_SESSION['editar_valores'] ?? [];
unset($_SESSION['editar_errores'], $_SESSION['editar_valores']);
if (!is_array($errores)) $errores = [];
if (!is_array($anteriores)) $anteriores = [];
$valores = array_merge($producto, array_filter($anteriores, 'is_string'));
$paginaActiva = 'productos';
$tituloPagina = 'Editar producto';
$subtituloPagina = 'Guía 07 · UPDATE sin modificar stock';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
  <div><span class="hero-eyebrow">GUÍA 07 · UPDATE</span>
    <h1 class="h3 mt-2">Editar producto</h1>
    <p class="mb-0 hero-description">Modificaremos sus datos sin cambiar el stock ni las facturas anteriores.</p>
  </div>
  <a href="/productos.php?estado=todos" class="btn btn-light">← Volver al inventario</a>
</section>
<article class="surface-card mt-4">
  <p class="small text-body-secondary">ID <?= (int)$producto['id'] ?> · <?= escapar((string)$producto['codigo']) ?> · Estado: <?= ($producto['activo'] === true || $producto['activo'] === 't' || $producto['activo'] === '1') ? 'Activo' : 'Inactivo' ?></p>
  <?php if ($errores): ?><div class="alert alert-warning" role="alert"><?= escapar(implode(' ', array_filter($errores, 'is_string'))) ?></div><?php endif; ?>
  <form action="/actualizar_producto.php" method="post" id="formEditarProducto" class="row g-3">
    <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= (int)$producto['id'] ?>">
    <div class="col-12 col-md-4">
      <label for="codigo" class="form-label">Código *</label>
      <input id="codigo" name="codigo" class="form-control" required maxlength="30" pattern="[A-Za-z0-9-]{3,30}" value="<?= escapar((string)$valores['codigo']) ?>">
    </div>
    <div class="col-12 col-md-8">
      <label for="nombre" class="form-label">Nombre *</label>
      <input id="nombre" name="nombre" class="form-control" required maxlength="120" value="<?= escapar((string)$valores['nombre']) ?>">
    </div>
    <div class="col-12">
      <label for="descripcion" class="form-label">Descripción (opcional)</label>
      <textarea id="descripcion" name="descripcion" rows="3" maxlength="1000" class="form-control"><?= escapar((string)($valores['descripcion'] ?? '')) ?></textarea>
    </div>
    <div class="col-12 col-sm-6">
      <label for="precio" class="form-label">Precio en COP *</label>
      <input id="precio" name="precio" class="form-control" required inputmode="decimal" value="<?= escapar((string)$valores['precio']) ?>" aria-describedby="precioAyuda">
      <div id="precioAyuda" class="form-text">Ejemplo: 75000.00 (sin separador de miles).</div>
    </div>
    <div class="col-12 col-sm-6">
      <label class="form-label">Stock actual (solo lectura)</label>
      <input class="form-control" disabled value="<?= (int)$producto['stock'] ?> unidades">
      <div class="form-text">Para cambiarlo, usa Ajustar existencias y registra el motivo.</div>
    </div>
    <div class="col-12"><div id="vistaPreviaEdicion" class="vista-previa-producto" aria-live="polite">Vista previa de la modificación: escribe los nuevos datos.</div></div>
    <div class="col-12 d-flex flex-wrap gap-2">
      <button type="submit" class="btn btn-primary">Guardar cambios</button>
      <a class="btn btn-outline-secondary" href="/ajustar_stock.php?id=<?= (int)$producto['id'] ?>">Ajustar existencias</a>
    </div>
  </form>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
