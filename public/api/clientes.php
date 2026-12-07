<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
require_once dirname(__DIR__, 2) . '/app/clientes.php';
$usuario = exigirAccesoApi();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); header('Allow: GET');
    echo json_encode(['estado'=>'error','mensaje'=>'Método no permitido.']); exit;
}
$q = $_GET['q'] ?? '';
$estado = $_GET['estado'] ?? 'activos';
if (!is_string($q) || !is_string($estado) || !in_array($estado, ['activos','inactivos','todos'], true)) {
    http_response_code(422);
    echo json_encode(['estado'=>'error','mensaje'=>'Parámetros inválidos.']); exit;
}
if ($usuario['rol'] !== 'administrador') $estado = 'activos';
try {
    $clientes = buscarClientes(conectarPDO(), $q, $estado);
    echo json_encode(['estado'=>'ok','clientes'=>$clientes,'total'=>count($clientes)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['estado'=>'error','mensaje'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('G08: API clientes no disponible.');
    http_response_code(503);
    echo json_encode(['estado'=>'error','mensaje'=>'No se pudieron consultar los clientes.']);
}
