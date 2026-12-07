<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';

/** Totales del panel: devuelve solamente cifras de práctica. */
function obtenerResumen(PDO $pdo): array
{
    $fila = $pdo->query(
        'SELECT COUNT(*) AS cantidad_productos,
                COALESCE(SUM(stock), 0) AS unidades_stock
         FROM public.productos WHERE activo = TRUE'
    )->fetch();

    $clientes = $pdo->query(
        'SELECT COUNT(*) FROM public.clientes WHERE activo = TRUE'
    )->fetchColumn();

    $facturas = $pdo->query(
        "SELECT COUNT(*) FROM public.facturas WHERE estado = 'emitida'"
    )->fetchColumn();

    return [
        'productos' => (int) $fila['cantidad_productos'],
        'unidades_stock' => (int) $fila['unidades_stock'],
        'clientes' => (int) $clientes,
        'facturas' => (int) $facturas,
    ];
}

/** Guía 07: administradores pueden ver activos/inactivos; vendedores solo activos. */
function buscarProductos(PDO $pdo, string $texto = '', string $estado = 'activos'): array
{
    $texto = trim($texto);
    if (strlen($texto) > 60) {
        throw new InvalidArgumentException('La búsqueda no puede superar 60 bytes.');
    }
    if (!in_array($estado, ['activos', 'inactivos', 'todos'], true)) {
        throw new InvalidArgumentException('Filtro de estado no permitido.');
    }
    $sql = 'SELECT id, codigo, nombre, precio, stock, activo FROM public.productos WHERE 1=1';
    $parametros = [];
    if ($estado === 'activos') $sql .= ' AND activo = TRUE';
    if ($estado === 'inactivos') $sql .= ' AND activo = FALSE';
    if ($texto !== '') {
        $sql .= ' AND nombre ILIKE :patron';
        $parametros[':patron'] = '%' . $texto . '%';
    }
    $sql .= ' ORDER BY nombre ASC LIMIT 30';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($parametros);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Consulta JOIN: muestra la factura con el nombre del cliente. */
function obtenerFacturasDemo(PDO $pdo): array
{
    $sql = 'SELECT f.numero, f.fecha, f.total, c.nombre AS cliente
            FROM public.facturas AS f
            JOIN public.clientes AS c ON c.id = f.cliente_id
            WHERE f.numero LIKE :prefijo
            ORDER BY f.fecha DESC LIMIT 5';
    $consulta = $pdo->prepare($sql);
    $consulta->execute([':prefijo' => 'DEMO-%']);
    return $consulta->fetchAll();
}

/** Productos con pocas existencias: solo lectura y máximo cinco. */
function obtenerBajoStock(PDO $pdo): array
{
    $consulta = $pdo->query(
        'SELECT codigo, nombre, stock FROM public.productos
         WHERE activo = TRUE AND stock <= 5
         ORDER BY stock ASC, nombre ASC LIMIT 5'
    );
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}
