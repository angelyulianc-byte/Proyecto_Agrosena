<?php
declare(strict_types=1);

/**
 * Guía 09: consultas para PREVISUALIZAR una factura.
 * No crea facturas ni modifica inventario.
 */

function validarBusquedaFacturacion(mixed $entrada): string
{
    if (!is_string($entrada) || strlen(trim($entrada)) > 60) {
        throw new InvalidArgumentException('La búsqueda debe ser un texto de hasta 60 bytes.');
    }
    return trim($entrada);
}

/** Busca únicamente clientes activos. */
function clientesParaFactura(PDO $pdo, string $texto): array
{
    $patron = '%' . $texto . '%';
    $consulta = $pdo->prepare(
        'SELECT id, documento, nombre
         FROM public.clientes
         WHERE activo = TRUE
           AND (nombre ILIKE :nombre OR documento ILIKE :documento)
         ORDER BY nombre, id LIMIT 20'
    );
    $consulta->execute([':nombre' => $patron, ':documento' => $patron]);
    return array_map(static fn(array $fila): array => [
        'id' => (int) $fila['id'],
        'documento' => (string) $fila['documento'],
        'nombre' => (string) $fila['nombre'],
    ], $consulta->fetchAll(PDO::FETCH_ASSOC));
}

/** Solo productos activos CON existencias. No devuelve costos ni datos privados. */
function productosParaFactura(PDO $pdo, string $texto): array
{
    $patron = '%' . $texto . '%';
    $consulta = $pdo->prepare(
        'SELECT id, codigo, nombre, precio, stock
         FROM public.productos
         WHERE activo = TRUE AND stock > 0
           AND (nombre ILIKE :nombre OR codigo ILIKE :codigo)
         ORDER BY nombre, id LIMIT 20'
    );
    $consulta->execute([':nombre' => $patron, ':codigo' => $patron]);
    return array_map(static fn(array $fila): array => [
        'id' => (int) $fila['id'],
        'codigo' => (string) $fila['codigo'],
        'nombre' => (string) $fila['nombre'],
        // No convertir NUMERIC a float: enviar cadena decimal exacta.
        'precio' => (string) $fila['precio'],
        'stock' => (int) $fila['stock'],
    ], $consulta->fetchAll(PDO::FETCH_ASSOC));
}
