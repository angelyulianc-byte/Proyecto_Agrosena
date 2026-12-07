<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';

$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') {
    http_response_code(403);
    echo 'Acceso restringido: se requiere un administrador.';
    exit;
}
$paginaActiva = 'productos';
$tituloPagina = 'Registrar producto';
$subtituloPagina = 'CREATE: captura y validación de inventario';
$errores = $_SESSION['producto_errores'] ?? [];
$valores = $_SESSION['producto_valores'] ?? [];
unset($_SESSION['producto_errores'], $_SESSION['producto_valores']);
if (!is_array($errores)) $errores = [];
if (!is_array($valores)) $valores = [];
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-sm-row justify-content-between gap-3 align-items-sm-center">
  <div><span class="hero-eyebrow">GUÍA 06 · CREATE</span>
    <h1 class="h3 mt-2">Registrar un producto</h1>
    <p class="mb-0 hero-description">Guardaremos un producto en PostgreSQL y veremos el resultado en el inventario.</p>
  </div>
  <a class="btn btn-light btn-sm" href="/productos.php">← Volver al inventario</a>
</section>
<article class="surface-card mt-4" aria-labelledby="tituloFormulario">
  <div class="section-heading"><div><p class="section-eyebrow">NUEVO PRODUCTO</p>
    <h2 id="tituloFormulario" class="h5 mb-0">Información del producto</h2></div>
    <span class="soft-tag">POST + PDO</span></div>
  <p class="text-body-secondary small">Los campos marcados con * son obligatorios. Los precios se escriben sin separadores de miles.</p>
  <div id="mensajeFormulario" class="alert d-none" role="status" aria-live="polite"></div>
  <?php if ($errores): ?>
    <div class="alert alert-warning" role="alert">Revisa los datos. <?= escapar(implode(' ', array_values(array_filter($errores, 'is_string')))) ?></div>
  <?php endif; ?>
  <form id="formNuevoProducto" method="post" action="/guardar_producto.php" class="row g-3">
    <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
    <div class="col-12 col-md-5">
      <label for="codigo" class="form-label">Código *</label>
      <input class="form-control" name="codigo" id="codigo" maxlength="30" required pattern="[A-Za-z0-9-]{3,30}"
             value="<?= escapar((string)($valores['codigo'] ?? '')) ?>" placeholder="EJ: LAP-004" aria-describedby="ayudaCodigo">
      <div class="form-text" id="ayudaCodigo">3 a 30 letras, números o guiones. Debe ser único.</div>
    </div>
    <div class="col-12 col-md-7">
      <label for="nombre" class="form-label">Nombre *</label>
      <input class="form-control" name="nombre" id="nombre" maxlength="120" required
             value="<?= escapar((string)($valores['nombre'] ?? '')) ?>" placeholder="Ej: Computador portátil">
    </div>
    <div class="col-12">
      <label for="descripcion" class="form-label">Descripción (opcional)</label>
      <textarea class="form-control" name="descripcion" id="descripcion" rows="3" maxlength="1000" placeholder="Características o notas del producto"><?= escapar((string)($valores['descripcion'] ?? '')) ?></textarea>
      <div class="form-text">Máximo 1000 bytes UTF-8 (el servidor comprobará el límite).</div>
    </div>
    <div class="col-12 col-sm-6">
      <label for="precio" class="form-label">Precio en COP *</label>
      <input class="form-control" name="precio" id="precio" type="text" inputmode="decimal" required
             value="<?= escapar((string)($valores['precio'] ?? '')) ?>" placeholder="Ej: 75000.00" aria-describedby="ayudaPrecio">
      <div class="form-text" id="ayudaPrecio">Usa punto decimal: 75000.00; no escribas $ ni puntos de miles.</div>
    </div>
    <div class="col-12 col-sm-6">
      <label for="stock" class="form-label">Unidades disponibles *</label>
      <input class="form-control" name="stock" id="stock" type="number" min="0" max="999999" step="1" required
             value="<?= escapar((string)($valores['stock'] ?? '0')) ?>">
    </div>
    <div class="col-12"><div class="vista-previa-producto" id="vistaPreviaProducto" aria-live="polite">Vista previa: completa el código, nombre y precio.</div></div>
    <div class="col-12 d-flex flex-wrap gap-2">
      <button id="botonGuardarProducto" type="submit" class="btn btn-primary">Guardar producto</button>
      <a href="/productos.php" class="btn btn-outline-secondary">Cancelar</a>
    </div>
  </form>
  <p class="small text-body-secondary mt-3 mb-0">Sin JavaScript, el formulario también funciona: se envía mediante POST y vuelve con mensajes.</p>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
