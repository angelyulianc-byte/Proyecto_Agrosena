<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/clientes.php';
$usuario = exigirAcceso();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); }
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Solo administradores.'); }
if (!csrfValido($_POST['csrf'] ?? null)) { http_response_code(419); exit('Token CSRF inválido.'); }
$id = idClienteValido($_POST['id'] ?? null);
if ($id === null) { http_response_code(400); exit('Identificador inválido.'); }
$validacion = validarCliente($_POST);
if ($validacion['errores']) {
    $_SESSION['cliente_errores'] = $validacion['errores'];
    $_SESSION['cliente_valores'] = array_filter(array_intersect_key($_POST, array_flip(['documento','nombre','correo','telefono','direccion'])), 'is_string');
    header('Location: /editar_cliente.php?id=' . $id, true, 303); exit;
}
try {
    $resultado = actualizarCliente(conectarPDO(), $id, $validacion['datos']);
    if ($resultado === null) { http_response_code(404); exit('Cliente no encontrado.'); }
    $_SESSION['cliente_flash'] = 'Cliente actualizado: ' . $resultado['documento'];
    header('Location: /clientes.php', true, 303); exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23505') {
        $_SESSION['cliente_errores'] = ['documento' => 'Ese documento pertenece a otro cliente.'];
        $_SESSION['cliente_valores'] = $validacion['datos'];
        header('Location: /editar_cliente.php?id=' . $id, true, 303); exit;
    }
    error_log('G08: no fue posible editar cliente.');
    http_response_code(503); exit('Error al guardar los cambios. Revisa permisos.');
} catch (Throwable $e) {
    error_log('G08: error controlado edición.');
    http_response_code(503); exit('Servicio no disponible.');
}
