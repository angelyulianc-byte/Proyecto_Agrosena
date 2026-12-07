<?php
declare(strict_types=1);
require_once __DIR__ . '/facturas_validacion.php';

/**
 * Operación atómica: factura + detalles + salidas + descuentos de stock.
 * IMPORTANTE: no confiar en precio, subtotal, cliente activo ni stock del JS.
 * PostgreSQL 18. El rol crud_app solo necesita permisos limitados.
 *
 * @return array{id:int,numero:string,total:string,detalles:int}
 */
function guardarFactura(PDO $pdo, int $usuarioId, array $datos): array
{
    if ($usuarioId < 1) {
        throw new FacturaDatosInvalidos('Debes iniciar sesión.');
    }
    $solicitud = normalizarPeticionFactura($datos);
    $clienteId = $solicitud['cliente_id'];
    $cantidades = $solicitud['productos'];

    $pdo->beginTransaction();
    try {
        // 1) Revalidar identidad del usuario y que cliente exista/esté activo.
        $qUsuario = $pdo->prepare(
            'SELECT id FROM public.usuarios WHERE id = :id AND activo = TRUE'
        );
        $qUsuario->execute([':id' => $usuarioId]);
        if (!$qUsuario->fetchColumn()) {
            throw new FacturaDatosInvalidos('Sesión de usuario no válida.');
        }
        $qCliente = $pdo->prepare(
            'SELECT id FROM public.clientes WHERE id = :id AND activo = TRUE'
        );
        $qCliente->execute([':id' => $clienteId]);
        if (!$qCliente->fetchColumn()) {
            throw new FacturaDatosInvalidos('El cliente ya no está activo o no existe.');
        }

        // 2) Bloquear las filas de productos en orden de ID y obtener precio REAL.
        $qProducto = $pdo->prepare(
            'SELECT id, nombre, precio, stock, activo FROM public.productos
             WHERE id = :id FOR UPDATE'
        );
        $detalles = [];
        $totalCentavos = 0;
        foreach ($cantidades as $productoId => $cantidad) {
            $qProducto->execute([':id' => (int)$productoId]);
            $p = $qProducto->fetch(PDO::FETCH_ASSOC);
            if (!$p || !in_array($p['activo'], [true, 't', '1', 1], true)) {
                throw new FacturaSinExistencias('Un producto ya no está disponible.');
            }
            if ((int) $p['stock'] < $cantidad) {
                throw new FacturaSinExistencias('No hay stock suficiente para ' . (string)$p['nombre'] . '.');
            }
            $centavos = precioACentavos((string)$p['precio']);
            $totalCentavos += $centavos * $cantidad;
            if ($totalCentavos > LIMITE_TOTAL_CENTAVOS) {
                throw new FacturaDatosInvalidos('El total supera el límite permitido.');
            }
            $detalles[] = [
                'producto_id' => (int) $productoId,
                'cantidad' => $cantidad,
                'precio' => centavosADecimal($centavos),
            ];
        }
        $subtotal = centavosADecimal($totalCentavos);

        // 3) Número aleatorio único de práctica; no es numeración fiscal.
        $numero = 'FAC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(8)));
        $qFactura = $pdo->prepare(
            'INSERT INTO public.facturas
                (numero, cliente_id, usuario_id, estado, subtotal, impuesto, total)
             VALUES (:numero, :cliente_id, :usuario_id, :estado,
                     :subtotal, :impuesto, :total)
             RETURNING id, numero'
        );
        $qFactura->execute([
            ':numero' => $numero,
            ':cliente_id' => $clienteId,
            ':usuario_id' => $usuarioId,
            ':estado' => 'emitida',
            ':subtotal' => $subtotal,
            ':impuesto' => '0.00',  // Solo simulación educativa, NO cálculo DIAN.
            ':total' => $subtotal,
        ]);
        $factura = $qFactura->fetch(PDO::FETCH_ASSOC);
        if (!$factura) {
            throw new RuntimeException('No se obtuvo el identificador de la factura.');
        }
        $facturaId = (int)$factura['id'];

        // 4) Preparar consultas que se repiten para cada producto.
        $qDetalle = $pdo->prepare(
            'INSERT INTO public.detalle_factura
                (factura_id, producto_id, cantidad, precio_unitario)
             VALUES (:factura, :producto, :cantidad, :precio)'
        );
        $qStock = $pdo->prepare(
            'UPDATE public.productos SET stock = stock - :cantidad
             WHERE id = :producto AND activo = TRUE AND stock >= :cantidad_minima
             RETURNING stock'
        );
        $qMovimiento = $pdo->prepare(
            'INSERT INTO public.movimientos_inventario
                (producto_id, usuario_id, factura_id, tipo, cantidad, motivo)
             VALUES (:producto, :usuario, :factura, :tipo, :cantidad, :motivo)'
        );
        foreach ($detalles as $d) {
            $qDetalle->execute([
                ':factura' => $facturaId,
                ':producto' => $d['producto_id'],
                ':cantidad' => $d['cantidad'],
                ':precio' => $d['precio'],
            ]);
            $qStock->execute([
                ':cantidad' => $d['cantidad'],
                ':producto' => $d['producto_id'],
                ':cantidad_minima' => $d['cantidad'],
            ]);
            if ($qStock->fetchColumn() === false) {
                throw new FacturaSinExistencias('Stock insuficiente al guardar.');
            }
            $qMovimiento->execute([
                ':producto' => $d['producto_id'],
                ':usuario' => $usuarioId,
                ':factura' => $facturaId,
                ':tipo' => 'salida',
                ':cantidad' => $d['cantidad'],
                ':motivo' => 'Salida por factura ' . $numero,
            ]);
        }

        // 5) Solo después de todas las operaciones confirmamos.
        $pdo->commit();
        return [
            'id' => $facturaId,
            'numero' => $numero,
            'total' => $subtotal,
            'detalles' => count($detalles),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack(); // Nada queda a medias.
        }
        throw $e; // La API decide qué mensaje es seguro mostrar.
    }
}
