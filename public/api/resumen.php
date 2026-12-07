<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/consultas.php';

require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
exigirAccesoApi();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['estado' => 'error', 'mensaje' => 'Método no permitido.']);
    exit;
}
try {
    $datos = obtenerResumen(conectarPDO());
    echo json_encode(['estado' => 'ok', 'resumen' => $datos], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    error_log('Guía 03: resumen no disponible.');
    http_response_code(503);
    echo json_encode(['estado' => 'no_disponible', 'mensaje' => 'No se pudo consultar la base de datos.']);
}
