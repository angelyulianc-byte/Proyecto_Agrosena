<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/conexion.php';

require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
exigirAccesoApi();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$estadoBD = 'Conexión PostgreSQL pendiente.';
$bdConectada = false;
try {
    conectarPDO()->query('SELECT 1')->fetchColumn();
    $estadoBD = 'PostgreSQL conectado con rol crud_app.';
    $bdConectada = true;
} catch (Throwable $e) {
    error_log('Guía 03: conexión no disponible.');
}
echo json_encode([
    'estado' => 'ok', 'mensaje' => 'PHP respondió correctamente.',
    'php' => PHP_VERSION,
    'pdo_pgsql' => extension_loaded('pdo_pgsql'),
    'bd_conectada' => $bdConectada,
    'base_datos' => $estadoBD,
    'hora_servidor' => (new DateTimeImmutable())->format('H:i:s'),
], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
