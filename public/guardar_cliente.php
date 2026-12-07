<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/clientes.php';
$usuario = exigirAcceso();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); }
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Solo administradores.'); }
if (!csrfValido($_POST['csrf'] ?? null)) { http_response_code(419); exit('Token CSRF inválido.'); }
$validacion = validarCliente($_POST);
if ($validacion['errores']) {
    $_SESSION['cliente_errores'] = $validacion['errores'];
    $_SESSION['cliente_valores'] = array_filter(array_intersect_key($_POST, array_flip(['documento','nombre','correo','telefono','direccion'])), 'is_string');
    header('Location: /nuevo_cliente.php', true, 303); exit;
}
try {
    $id = crearCliente(conectarPDO(), $validacion['datos']);
    $_SESSION['cliente_flash'] = 'Cliente registrado correctamente. ID: ' . $id;
    header('Location: /clientes.php', true, 303); exit;
} catch (PDOException $e) {
    if ($e->getCode() === '23505') {
        $_SESSION['cliente_errores'] = ['documento' => 'El documento ya está registrado.'];
        $_SESSION['cliente_valores'] = $validacion['datos'];
        header('Location: /nuevo_cliente.php', true, 303); exit;
    }
    error_log('G08: no fue posible crear el cliente.');
    http_response_code(503); exit('No se pudo registrar el cliente. Revisa la conexión y permisos.');
} catch (Throwable $e) {
    error_log('G08: error controlado de registro.');
    http_response_code(503); exit('Servicio no disponible.');
}
