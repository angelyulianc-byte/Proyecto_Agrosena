<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/productos_registro.php';

// El punto de entrada solo procesa solicitudes. Nunca imprime HTML de un usuario.
$usuario = exigirAcceso();
$aceptaJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
function responderGuardar(int $codigo, string $mensaje, array $errores = [], ?int $id = null): never
{
    global $aceptaJson;
    if ($aceptaJson) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['estado' => $codigo < 400 ? 'ok' : 'error',
            'mensaje' => $mensaje, 'errores' => $errores, 'id' => $id],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($codigo >= 400 && !in_array($codigo, [409, 422], true)) {
        http_response_code($codigo);
        echo htmlspecialchars($mensaje, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        exit;
    }
    if (in_array($codigo, [409, 422], true)) {
        $_SESSION['producto_errores'] = $errores;
        $_SESSION['producto_valores'] = array_intersect_key($_POST, array_flip(['codigo','nombre','descripcion','precio','stock']));
        // Solo guardamos campos de texto simples en sesión.
        $_SESSION['producto_valores'] = array_filter($_SESSION['producto_valores'], 'is_string');
        header('Location: /nuevo_producto.php', true, 303);
        exit;
    }
    $_SESSION['producto_flash'] = $mensaje;
    header('Location: /productos.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderGuardar(405, 'Este proceso requiere POST.');
}
if ($usuario['rol'] !== 'administrador') {
    responderGuardar(403, 'Solo un administrador puede registrar productos.');
}
if (!csrfValido($_POST['csrf'] ?? null)) {
    responderGuardar(419, 'Formulario vencido o sin token CSRF. Actualiza la página.');
}
$validacion = validarProducto($_POST);
if ($validacion['errores']) {
    responderGuardar(422, 'Revisa los campos indicados.', $validacion['errores']);
}
try {
    $id = crearProducto(conectarPDO(), $validacion['datos']);
    responderGuardar(201, "Producto registrado correctamente. ID: $id.", [], $id);
} catch (PDOException $e) {
    if ($e->getCode() === '23505') {
        responderGuardar(409, 'El código ya existe. Usa uno diferente.', ['codigo' => 'El código debe ser único.']);
    }
    error_log('Guía 06: inserción no disponible (BD, SQL o permisos).');
    responderGuardar(503, 'No se pudo guardar. Revisa conexión y permiso INSERT.');
} catch (Throwable $e) {
    error_log('Guía 06: fallo controlado al registrar producto.');
    responderGuardar(503, 'Servicio temporalmente no disponible.');
}
