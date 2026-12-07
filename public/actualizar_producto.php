<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/productos_edicion.php';

$usuario = exigirAcceso();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Se requiere POST.'); }
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Se requiere rol administrador.'); }
if (!csrfValido($_POST['csrf'] ?? null)) { http_response_code(419); exit('Token CSRF inválido.'); }
$id = idProductoValido($_POST['id'] ?? null);
if ($id === null) { http_response_code(400); exit('Identificador inválido.'); }
$validacion = validarEdicionProducto($_POST);
if ($validacion['errores']) {
    $_SESSION['editar_errores'] = $validacion['errores'];
    $_SESSION['editar_valores'] = array_filter(array_intersect_key($_POST, array_flip(['codigo','nombre','descripcion','precio'])), 'is_string');
    header('Location: /editar_producto.php?id=' . $id, true, 303); exit;
}
try {
    $actualizado = actualizarProducto(conectarPDO(), $id, $validacion['datos']);
    if (!$actualizado) { http_response_code(404); exit('Producto no encontrado.'); }
    $_SESSION['producto_flash'] = 'Datos del producto actualizados: ' . $actualizado['codigo'];
    header('Location: /productos.php?estado=todos', true, 303); exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23505') {
        $_SESSION['editar_errores'] = ['codigo' => 'El código ya pertenece a otro producto.'];
        $_SESSION['editar_valores'] = array_filter(array_intersect_key($_POST, array_flip(['codigo','nombre','descripcion','precio'])), 'is_string');
        header('Location: /editar_producto.php?id=' . $id, true, 303); exit;
    }
    error_log('G07: UPDATE falló.');
    http_response_code(503); exit('No se pudo modificar el producto.');
} catch (Throwable $e) {
    error_log('G07: fallo controlado UPDATE.');
    http_response_code(503); exit('Servicio temporalmente no disponible.');
}
