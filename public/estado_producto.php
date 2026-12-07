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
catch (Throwable $e) { error_log('G07: consulta estado.'); http_response_code(503); exit('No se pudo consultar el producto.'); }
if ($producto === null) { http_response_code(404); exit('Producto no encontrado.'); }
$activo = in_array($producto['activo'], [true, 't', '1', 1], true);
if ($metodo === 'POST') {
    $esperado = $_POST['estado_anterior'] ?? null;
    if (!is_string($esperado) || $esperado !== ($activo ? '1' : '0')) {
        http_response_code(409); exit('El estado cambió. Vuelve al inventario y comprueba.');
    }
    try {
        $resultado = cambiarEstadoProducto(conectarPDO(), $id, $activo);
        if ($resultado === null) { http_response_code(409); exit('Estado actualizado por otra petición.'); }
        $_SESSION['producto_flash'] = $activo ? 'Producto desactivado sin borrar su historial.' : 'Producto reactivado.';
        header('Location: /productos.php?estado=todos', true, 303); exit;
    } catch (Throwable $e) {
        error_log('G07: fallo cambio de estado.'); http_response_code(503); exit('No fue posible cambiar el estado.');
    }
}
$paginaActiva = 'productos';
$tituloPagina = $activo ? 'Desactivar producto' : 'Reactivar producto';
$subtituloPagina = 'Guía 07 · Confirmación de cambio de estado';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel"><span class="hero-eyebrow">GUÍA 07 · DELETE LÓGICO</span>
  <h1 class="h3 mt-2"><?= $activo ? '¿Desactivar el producto?' : '¿Reactivar el producto?' ?></h1>
  <p class="mb-0 hero-description">No eliminaremos la fila: conservaremos sus vínculos con facturas y movimientos.</p>
</section>
<article class="surface-card mt-4">
  <dl class="row mb-3"><dt class="col-sm-3">Código</dt><dd class="col-sm-9"><?= escapar((string)$producto['codigo']) ?></dd>
    <dt class="col-sm-3">Nombre</dt><dd class="col-sm-9"><?= escapar((string)$producto['nombre']) ?></dd>
    <dt class="col-sm-3">Stock</dt><dd class="col-sm-9"><?= (int)$producto['stock'] ?></dd></dl>
  <div class="alert alert-warning">Esta operación cambia <code>activo</code>; no ejecuta <code>DELETE FROM</code> ni borra registros históricos.</div>
  <form method="post" action="/estado_producto.php" class="d-flex gap-2 flex-wrap">
    <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="estado_anterior" value="<?= $activo ? '1' : '0' ?>">
    <button type="submit" class="btn <?= $activo ? 'btn-warning' : 'btn-success' ?>"><?= $activo ? 'Sí, desactivar producto' : 'Sí, reactivar producto' ?></button>
    <a href="/productos.php?estado=todos" class="btn btn-outline-secondary">Cancelar</a>
  </form>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
