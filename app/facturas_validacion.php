<?php
declare(strict_types=1);

/** Errores explicables al aprendiz, sin exponer consultas SQL. */
class FacturaDatosInvalidos extends InvalidArgumentException {}
class FacturaSinExistencias extends RuntimeException {}

const LIMITE_LINEAS_FACTURA = 20;
const LIMITE_CANTIDAD_FACTURA = 99;
// Coincide con NUMERIC(14,2) de subtotal y total de la tabla facturas.
const LIMITE_TOTAL_CENTAVOS = 99999999999999;

/** Solo enteros JSON (no "3", no 3.5, no true). */
function idPositivo(mixed $valor): bool
{
    return is_int($valor) && $valor > 0;
}

/** Se envían identificadores y cantidades, nunca precio ni total del navegador. */
function normalizarPeticionFactura(array $entrada): array
{
    $cliente = $entrada['cliente_id'] ?? null;
    $detalle = $entrada['detalle'] ?? null;
    if (!idPositivo($cliente)) {
        throw new FacturaDatosInvalidos('Selecciona un cliente válido.');
    }
    if (!is_array($detalle) || !array_is_list($detalle)
        || count($detalle) < 1 || count($detalle) > LIMITE_LINEAS_FACTURA) {
        throw new FacturaDatosInvalidos('Agrega entre 1 y 20 productos diferentes.');
    }
    $productos = [];
    foreach ($detalle as $linea) {
        if (!is_array($linea)
            || !idPositivo($linea['producto_id'] ?? null)
            || !is_int($linea['cantidad'] ?? null)
            || $linea['cantidad'] < 1
            || $linea['cantidad'] > LIMITE_CANTIDAD_FACTURA) {
            throw new FacturaDatosInvalidos('Cada línea necesita producto y cantidad entre 1 y 99.');
        }
        // Prohibimos duplicados para evitar sumar dos veces el mismo producto.
        $id = $linea['producto_id'];
        if (isset($productos[$id])) {
            throw new FacturaDatosInvalidos('No repitas productos en la factura.');
        }
        $productos[$id] = $linea['cantidad'];
    }
    // El orden fijo de bloqueos reduce el riesgo de interbloqueos.
    ksort($productos, SORT_NUMERIC);
    return ['cliente_id' => $cliente, 'productos' => $productos];
}

/** Convierte NUMERIC(12,2) a centavos, sin float. */
function precioACentavos(string $precio): int
{
    if (!preg_match('/^([0-9]{1,10})\.([0-9]{2})$/D', $precio, $partes)) {
        throw new UnexpectedValueException('Precio no compatible con NUMERIC(12,2).');
    }
    $centavos = (int) $partes[1] * 100 + (int) $partes[2];
    if ($centavos <= 0) {
        throw new UnexpectedValueException('Precio no positivo.');
    }
    return $centavos;
}

/** Crea una cadena decimal SQL exacta a partir de centavos. */
function centavosADecimal(int $centavos): string
{
    if ($centavos < 0 || $centavos > LIMITE_TOTAL_CENTAVOS) {
        throw new FacturaDatosInvalidos('El importe supera el máximo de la factura.');
    }
    return (string) intdiv($centavos, 100) . '.'
        . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
}
