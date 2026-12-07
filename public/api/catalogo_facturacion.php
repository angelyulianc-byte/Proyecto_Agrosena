<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
require_once dirname(__DIR__, 2) . '/app/facturacion_consultas.php';

// La sesión se comprueba ANTES de consultar productos o clientes.
exigirAccesoApi();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['estado' => 'error', 'mensaje' => 'Solo se permite GET.']);
    exit;
}

try {
    $tipo = $_GET['tipo'] ?? '';
    if (!is_string($tipo) || !in_array($tipo, ['clientes', 'productos'], true)) {
        throw new InvalidArgumentException('Selecciona clientes o productos.');
    }
    $busqueda = validarBusquedaFacturacion($_GET['q'] ?? '');
    $pdo = conectarPDO();
    $filas = $tipo === 'clientes'
        ? clientesParaFactura($pdo, $busqueda)
        : productosParaFactura($pdo, $busqueda);
    echo json_encode([
        'estado' => 'ok',
        'tipo' => $tipo,
        'resultados' => $filas,
        'limite' => 20,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['estado' => 'error', 'mensaje' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Guía 09: no fue posible consultar el catálogo.');
    http_response_code(503);
    echo json_encode(['estado' => 'error', 'mensaje' => 'No fue posible consultar PostgreSQL.']);
}
