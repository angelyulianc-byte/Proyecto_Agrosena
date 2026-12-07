<?php
declare(strict_types=1);

require_once __DIR__ . '/productos_registro.php';

/** Identificadores positivos, nunca confiamos directamente en $_GET o $_POST. */
function idProductoValido(mixed $entrada): ?int
{
    if (!is_string($entrada) && !is_int($entrada)) return null;
    $texto = (string) $entrada;
    if (!preg_match('/\A[1-9][0-9]{0,17}\z/D', $texto)) return null;
    $id = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/** Consulta un único producto, esté activo o desactivado. */
function obtenerProductoParaGestion(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, codigo, nombre, descripcion, precio, stock, activo
                            FROM public.productos WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}

/** Reutiliza los mismos controles del registro (Guía 06).
 *  Stock no se edita aquí: tiene su propio formulario y movimiento de auditoría.
 */
function validarEdicionProducto(array $entrada): array
{
    $conStockDeValidacion = $entrada;
    $conStockDeValidacion['stock'] = '0'; // Solo para reutilizar la función; no se almacena.
    $respuesta = validarProducto($conStockDeValidacion);
    unset($respuesta['datos']['stock']);
    return $respuesta;
}

/** Modifica solo datos comerciales, no toca existencias ni identificadores. */
function actualizarProducto(PDO $pdo, int $id, array $datos): ?array
{
    $sql = 'UPDATE public.productos
               SET codigo = :codigo, nombre = :nombre,
                   descripcion = :descripcion, precio = :precio
             WHERE id = :id
         RETURNING id, codigo, nombre';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':codigo' => $datos['codigo'], ':nombre' => $datos['nombre'],
        ':descripcion' => $datos['descripcion'], ':precio' => $datos['precio'],
        ':id' => $id,
    ]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}

/** Activa o desactiva con control de estado anterior (evita actualizaciones obsoletas). */
function cambiarEstadoProducto(PDO $pdo, int $id, bool $estadoAnterior): ?array
{
    $stmt = $pdo->prepare('UPDATE public.productos
                            SET activo = CAST(:nuevo AS boolean)
                          WHERE id = :id AND activo = CAST(:anterior AS boolean)
                      RETURNING id, codigo, nombre, activo');
    $stmt->execute([
        ':nuevo' => $estadoAnterior ? 'false' : 'true',
        ':anterior' => $estadoAnterior ? 'true' : 'false', ':id' => $id,
    ]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}

/** Valida ajuste independiente del formulario CREATE/UPDATE. */
function validarAjusteStock(array $entrada): array
{
    $errores = [];
    $tipo = $entrada['tipo'] ?? null;
    $cantidad = $entrada['cantidad'] ?? null;
    $motivo = $entrada['motivo'] ?? null;
    if (!is_string($tipo) || !in_array($tipo, ['entrada', 'salida'], true)) {
        $errores['tipo'] = 'Selecciona entrada o salida.';
    }
    if (!is_string($cantidad) || !preg_match('/\A[1-9][0-9]{0,5}\z/D', $cantidad)) {
        $errores['cantidad'] = 'Escribe una cantidad entera entre 1 y 999999.';
    }
    if (!is_string($motivo) || !preg_match('/\A[^\x00-\x1F\x7F<>]{5,200}\z/uD', trim($motivo))) {
        $errores['motivo'] = 'Explica el motivo en 5 a 200 caracteres, sin saltos de línea.';
    }
    return ['datos' => [
        'tipo' => is_string($tipo) ? $tipo : '',
        'cantidad' => is_string($cantidad) && ctype_digit($cantidad) ? (int)$cantidad : 0,
        'motivo' => is_string($motivo) ? trim($motivo) : '',
    ], 'errores' => $errores];
}

/** Dos cambios, una transacción: stock + movimiento de inventario.
 *  Una venta futura deberá usar la misma idea para factura y detalles.
 */
function ajustarStockProducto(PDO $pdo, int $id, int $usuarioId, array $datos): int
{
    $delta = $datos['tipo'] === 'entrada' ? $datos['cantidad'] : -$datos['cantidad'];
    $pdo->beginTransaction();
    try {
        // PostgreSQL bloquea la fila actualizada; evita stock negativo o fuera del tope.
        $stmt = $pdo->prepare('UPDATE public.productos
                                 SET stock = stock + CAST(:delta AS integer)
                               WHERE id = :id AND activo = TRUE
                                 AND stock + CAST(:delta_control AS integer) BETWEEN 0 AND 999999
                           RETURNING stock');
        $stmt->execute([':delta' => $delta, ':delta_control' => $delta, ':id' => $id]);
        $nuevoStock = $stmt->fetchColumn();
        if ($nuevoStock === false) {
            throw new DomainException('El producto no está activo, no existe o el ajuste supera las existencias permitidas.');
        }

        $mov = $pdo->prepare('INSERT INTO public.movimientos_inventario
                (producto_id, usuario_id, tipo, cantidad, motivo)
                VALUES (:producto, :usuario, :tipo, :cantidad, :motivo)');
        $mov->execute([
            ':producto' => $id, ':usuario' => $usuarioId,
            ':tipo' => $datos['tipo'], ':cantidad' => $datos['cantidad'],
            ':motivo' => $datos['motivo'],
        ]);
        $pdo->commit();
        return (int)$nuevoStock;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
