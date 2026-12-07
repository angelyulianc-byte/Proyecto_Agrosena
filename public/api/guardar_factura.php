<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
require_once dirname(__DIR__, 2) . '/app/facturas_guardado.php';

// Requiere login antes de procesar la solicitud.
$usuario = exigirAccesoApi();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function responderFactura(int $codigo, array $datos): never
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responderFactura(405, ['estado' => 'error', 'mensaje' => 'Solo se permite POST.']);
}
if (!str_starts_with(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')) {
    responderFactura(415, ['estado' => 'error', 'mensaje' => 'Envío requerido: application/json.']);
}
if (!csrfValido($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    responderFactura(419, ['estado' => 'error', 'mensaje' => 'Token de seguridad inválido. Recarga la página.']);
}
try {
    $cuerpo = file_get_contents('php://input', false, null, 0, 12289);
    if ($cuerpo === false || strlen($cuerpo) > 12288 || $cuerpo === '') {
        throw new FacturaDatosInvalidos('La solicitud está vacía o es demasiado grande.');
    }
    $datos = json_decode($cuerpo, true, 12, JSON_THROW_ON_ERROR);
    if (!is_array($datos) || array_is_list($datos)) {
        throw new FacturaDatosInvalidos('La solicitud debe ser un objeto JSON.');
    }
    $resultado = guardarFactura(conectarPDO(), (int)$usuario['id'], $datos);
    responderFactura(201, [
        'estado' => 'ok',
        'mensaje' => 'Factura guardada correctamente.',
        'factura' => $resultado,
    ]);
} catch (JsonException | FacturaDatosInvalidos $e) {
    responderFactura(422, ['estado' => 'error', 'mensaje' => 'Revisa los datos enviados. ' . $e->getMessage()]);
} catch (FacturaSinExistencias $e) {
    responderFactura(409, ['estado' => 'error', 'mensaje' => $e->getMessage()]);
} catch (Throwable $e) {
    // Nunca mostrar SQL, rutas, credenciales ni detalles de excepciones.
    error_log('Guía 10: error al guardar factura [' . get_class($e) . '].');
    responderFactura(503, ['estado' => 'error', 'mensaje' => 'No fue posible guardar. Revisa la conexión y los permisos.']);
}
