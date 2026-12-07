<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/consultas.php';
require_once dirname(__DIR__, 2) . '/app/autenticacion.php';
$usuario = exigirAccesoApi();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405); header('Allow: GET');
    echo json_encode(['estado'=>'error','mensaje'=>'Se requiere GET.']); exit;
}
$busqueda = $_GET['q'] ?? '';
$filtro = $_GET['estado'] ?? 'activos';
if (!is_string($busqueda) || strlen(trim($busqueda)) > 60 ||
    !is_string($filtro) || !in_array($filtro, ['activos','inactivos','todos'], true)) {
    http_response_code(422);
    echo json_encode(['estado'=>'error','mensaje'=>'Filtros inválidos.']); exit;
}
$admin = $usuario['rol'] === 'administrador';
if (!$admin) $filtro = 'activos';
try {
    $filas = buscarProductos(conectarPDO(), $busqueda, $filtro);
    $productos = array_map(static fn(array $fila): array => [
        'id' => (int)$fila['id'], 'codigo' => (string)$fila['codigo'],
        'nombre' => (string)$fila['nombre'], 'precio' => (string)$fila['precio'],
        'stock' => (int)$fila['stock'],
        'activo' => in_array($fila['activo'], [true,'t','1',1], true),
    ], $filas);
    echo json_encode(['estado'=>'ok','productos'=>$productos, 'admin'=>$admin], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('G07: API productos no disponible.');
    http_response_code(503);
    echo json_encode(['estado'=>'error','mensaje'=>'Productos temporalmente no disponibles.']);
}
