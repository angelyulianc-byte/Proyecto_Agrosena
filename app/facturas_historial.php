<?php
declare(strict_types=1);

/**
 * GUÍA 11. Consultas de solo lectura para el historial y detalle de facturas.
 * Mantenemos las seis tablas de la base crud. No se modifica el esquema.
 */

/** Valida una fecha YYYY-MM-DD, incluyendo meses y días inexistentes. */
function fechaValidaHistorial(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)) {
        return false;
    }
    [$anio, $mes, $dia] = array_map('intval', explode('-', $fecha));
    return checkdate($mes, $dia, $anio);
}

/**
 * @return array{q:string,estado:string,desde:string,hasta:string,pagina:int}
 */
function filtrosFacturas(array $entrada): array
{
    foreach (['q', 'estado', 'desde', 'hasta', 'pagina'] as $campo) {
        if (isset($entrada[$campo]) && !is_string($entrada[$campo]) && !is_int($entrada[$campo])) {
            throw new InvalidArgumentException('Hay un filtro con formato incorrecto.');
        }
    }
    $q = trim((string)($entrada['q'] ?? ''));
    if (strlen($q) > 60) {
        throw new InvalidArgumentException('La búsqueda debe tener máximo 60 bytes.');
    }
    $estado = (string)($entrada['estado'] ?? 'todos');
    if (!in_array($estado, ['todos', 'emitida', 'borrador', 'anulada'], true)) {
        throw new InvalidArgumentException('El estado seleccionado no existe.');
    }
    $desde = trim((string)($entrada['desde'] ?? ''));
    $hasta = trim((string)($entrada['hasta'] ?? ''));
    if (($desde !== '' && !fechaValidaHistorial($desde)) ||
        ($hasta !== '' && !fechaValidaHistorial($hasta)) ||
        ($desde !== '' && $hasta !== '' && $desde > $hasta)) {
        throw new InvalidArgumentException('Revisa el rango de fechas.');
    }
    $paginaTexto = (string)($entrada['pagina'] ?? '1');
    if (!preg_match('/^[1-9]\d{0,3}$/D', $paginaTexto)) {
        throw new InvalidArgumentException('El número de página no es válido.');
    }
    $pagina = (int)$paginaTexto;
    if ($pagina > 1000) {
        throw new InvalidArgumentException('La página solicitada supera el límite del taller.');
    }
    return compact('q', 'estado', 'desde', 'hasta', 'pagina');
}

/**
 * Construye un WHERE con partes FIJAS de SQL; los valores siempre viajan en parámetros.
 * El administrador ve las facturas del sistema y el vendedor solo las suyas.
 * @return array{0:string,1:array<string,int|string>}
 */
function condicionHistorial(array $filtros, array $usuario): array
{
    $where = ['1 = 1'];
    $params = [];
    if (($usuario['rol'] ?? '') !== 'administrador') {
        $where[] = 'f.usuario_id = :usuario_id';
        $params[':usuario_id'] = (int)$usuario['id'];
    }
    if ($filtros['estado'] !== 'todos') {
        $where[] = 'f.estado = :estado';
        $params[':estado'] = $filtros['estado'];
    }
    if ($filtros['q'] !== '') {
        // ! funciona como carácter de escape para buscar % y _ literalmente.
        $buscar = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filtros['q']);
        $where[] = "(f.numero ILIKE :numero ESCAPE '!'
                  OR c.nombre ILIKE :cliente ESCAPE '!'
                  OR c.documento ILIKE :documento ESCAPE '!')";
        $params[':numero'] = '%' . $buscar . '%';
        $params[':cliente'] = '%' . $buscar . '%';
        $params[':documento'] = '%' . $buscar . '%';
    }
    if ($filtros['desde'] !== '') {
        $where[] = "(f.fecha AT TIME ZONE 'America/Bogota')::date >= CAST(:desde AS date)";
        $params[':desde'] = $filtros['desde'];
    }
    if ($filtros['hasta'] !== '') {
        $where[] = "(f.fecha AT TIME ZONE 'America/Bogota')::date <= CAST(:hasta AS date)";
        $params[':hasta'] = $filtros['hasta'];
    }
    return [implode(' AND ', $where), $params];
}

/** Asigna los parámetros sin concatenar entradas a SQL. */
function vincularHistorial(PDOStatement $consulta, array $params): void
{
    foreach ($params as $clave => $valor) {
        $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $consulta->bindValue($clave, $valor, $tipo);
    }
}

/**
 * @return array{filas:array,pagina:int,paginas:int,total:int,por_pagina:int}
 */
function listarFacturas(PDO $pdo, array $filtros, array $usuario): array
{
    $porPagina = 10;
    [$where, $params] = condicionHistorial($filtros, $usuario);
    $base = ' FROM public.facturas f
              JOIN public.clientes c ON c.id = f.cliente_id
              JOIN public.usuarios u ON u.id = f.usuario_id
              WHERE ' . $where;
    $contar = $pdo->prepare('SELECT COUNT(*)' . $base);
    vincularHistorial($contar, $params);
    $contar->execute();
    $total = (int)$contar->fetchColumn();
    $paginas = max(1, (int)ceil($total / $porPagina));
    $pagina = min($filtros['pagina'], $paginas);

    $sql = 'SELECT f.id, f.numero, f.fecha, f.estado, f.total,
                   c.nombre AS cliente, c.documento,
                   u.nombre AS vendedor' . $base . '
            ORDER BY f.fecha DESC, f.id DESC
            LIMIT :limite OFFSET :desplazamiento';
    $consulta = $pdo->prepare($sql);
    vincularHistorial($consulta, $params);
    $consulta->bindValue(':limite', $porPagina, PDO::PARAM_INT);
    $consulta->bindValue(':desplazamiento', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
    $consulta->execute();
    return [
        'filas' => $consulta->fetchAll(PDO::FETCH_ASSOC),
        'pagina' => $pagina, 'paginas' => $paginas,
        'total' => $total, 'por_pagina' => $porPagina,
    ];
}

/**
 * Obtiene una factura sin permitir ver las facturas de otros vendedores.
 * Devuelve null si no existe o si el usuario no está autorizado.
 */
function obtenerFactura(PDO $pdo, int $id, array $usuario): ?array
{
    if ($id < 1) {
        return null;
    }
    $sql = 'SELECT f.id, f.numero, f.fecha, f.estado,
                   f.subtotal, f.impuesto, f.total,
                   c.nombre AS cliente, c.documento, c.correo,
                   c.telefono, c.direccion,
                   u.nombre AS vendedor
            FROM public.facturas f
            JOIN public.clientes c ON c.id = f.cliente_id
            JOIN public.usuarios u ON u.id = f.usuario_id
            WHERE f.id = :id';
    if (($usuario['rol'] ?? '') !== 'administrador') {
        $sql .= ' AND f.usuario_id = :usuario_id';
    }
    $sql .= ' LIMIT 1';
    $consulta = $pdo->prepare($sql);
    $consulta->bindValue(':id', $id, PDO::PARAM_INT);
    if (($usuario['rol'] ?? '') !== 'administrador') {
        $consulta->bindValue(':usuario_id', (int)$usuario['id'], PDO::PARAM_INT);
    }
    $consulta->execute();
    $factura = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$factura) {
        return null;
    }
    $consultaDetalle = $pdo->prepare(
        'SELECT d.cantidad, d.precio_unitario, d.subtotal_linea,
                p.codigo AS producto_codigo, p.nombre AS producto_nombre
         FROM public.detalle_factura d
         JOIN public.productos p ON p.id = d.producto_id
         WHERE d.factura_id = :factura_id
         ORDER BY d.id ASC'
    );
    $consultaDetalle->execute([':factura_id' => $id]);
    $factura['lineas'] = $consultaDetalle->fetchAll(PDO::FETCH_ASSOC);
    return $factura;
}

/** Formatea dinero DECIMAL de PostgreSQL, sin recalcularlo con flotantes. */
function pesosHistorial(string $decimal): string
{
    if (!preg_match('/^([0-9]+)\.([0-9]{2})$/D', $decimal, $coincidencias)) {
        return 'Valor no disponible';
    }
    $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $coincidencias[1]);
    return '$' . $entero . ',' . $coincidencias[2];
}

/** Zona horaria del negocio para mostrar fechas TIMESTAMPTZ. */
function fechaLocalFactura(string $fecha): string
{
    return (new DateTimeImmutable($fecha))
        ->setTimezone(new DateTimeZone('America/Bogota'))
        ->format('d/m/Y H:i');
}
