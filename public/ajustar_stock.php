<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/productos_edicion.php';

$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Acceso restringido.'); }
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET','POST'], true)) { http_response_code(405); header('Allow: GET, POST'); exit('Método no permitido.'); }
if ($metodo === 'POST' && !csrfValido($_POST['csrf'] ?? null)) { http_response_code(419); exit('Token CSRF inválido.'); }
$id = idProductoValido($metodo === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
if ($id === null) { http_response_code(400); exit('Identificador inválido.'); }
try { $producto = obtenerProductoParaGestion(conectarPDO(), $id); }
catch (Throwable $e) { error_log('G07: producto de ajuste.'); http_response_code(503); exit('No fue posible consultar el producto.'); }
if ($producto === null) { http_response_code(404); exit('Producto no encontrado.'); }
if (!in_array($producto['activo'], [true, 't', '1', 1], true)) { http_response_code(409); exit('Reactiva el producto antes de ajustar existencias.'); }

$errores = [];
$valores = ['tipo' => 'entrada', 'cantidad' => '', 'motivo' => ''];
if ($metodo === 'POST') {
    $validacion = validarAjusteStock($_POST);
    $errores = $validacion['errores'];
    $valores = $validacion['datos'];
    if (!$errores) {
        try {
            $nuevoStock = ajustarStockProducto(conectarPDO(), $id, (int)$usuario['id'], $valores);
            $_SESSION['producto_flash'] = 'Existencias actualizadas. Nuevo stock: ' . $nuevoStock . '. Movimiento registrado.';
            header('Location: /productos.php?estado=todos', true, 303); exit;
        } catch (DomainException $e) {
            $errores['stock'] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('G07: transacción de stock falló.');
            $errores['stock'] = 'No se pudo guardar el ajuste. Revisa permisos y conexión.';
        }
    }
    http_response_code(422);
}
$paginaActiva = 'productos';
$tituloPagina = 'Ajustar existencias';
$subtituloPagina = 'Guía 07 · Transacciones y movimientos de inventario';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel"><span class="hero-eyebrow">GUÍA 07 · STOCK</span>
  <h1 class="h3 mt-2">Ajustar existencias</h1><p class="mb-0 hero-description">Cada entrada o salida debe quedar respaldada por un motivo y un movimiento de inventario.</p>
</section>
<article class="surface-card mt-4">
  <p class="mb-2"><strong><?= escapar((string)$producto['codigo']) ?></strong> · <?= escapar((string)$producto['nombre']) ?> · Stock actual: <strong><?= (int)$producto['stock'] ?></strong></p>
  <?php if ($errores): ?><div class="alert alert-warning" role="alert"><?= escapar(implode(' ', array_filter($errores, 'is_string'))) ?></div><?php endif; ?>
  <form method="post" action="/ajustar_stock.php" class="row g-3" id="formAjustarStock" data-stock-inicial="<?= (int)$producto['stock'] ?>">
    <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="col-12 col-md-6"><label for="tipo" class="form-label">Tipo de movimiento *</label>
      <select id="tipo" name="tipo" class="form-select" required>
        <option value="entrada" <?= $valores['tipo'] === 'entrada' ? 'selected' : '' ?>>Entrada (aumenta stock)</option>
        <option value="salida" <?= $valores['tipo'] === 'salida' ? 'selected' : '' ?>>Salida (disminuye stock)</option>
      </select></div>
    <div class="col-12 col-md-6"><label for="cantidad" class="form-label">Cantidad *</label>
      <input id="cantidad" name="cantidad" type="number" class="form-control" min="1" max="999999" step="1" required value="<?= escapar((string)$valores['cantidad']) ?>"></div>
    <div class="col-12"><label for="motivo" class="form-label">Motivo del ajuste *</label>
      <input id="motivo" name="motivo" class="form-control" minlength="5" maxlength="200" required placeholder="Ej: recepción de mercancía" value="<?= escapar((string)$valores['motivo']) ?>"></div>
    <div class="col-12"><div class="vista-previa-producto" id="vistaPreviaStock" aria-live="polite">Completa tipo y cantidad para ver el posible resultado.</div></div>
    <div class="col-12 d-flex flex-wrap gap-2"><button class="btn btn-primary" type="submit">Confirmar ajuste</button>
      <a href="/productos.php?estado=todos" class="btn btn-outline-secondary">Cancelar</a></div>
  </form>
  <p class="small text-body-secondary mt-3 mb-0">El servidor valida y registra ambos cambios en una sola transacción. Si falla el movimiento, se revierte el stock.</p>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
