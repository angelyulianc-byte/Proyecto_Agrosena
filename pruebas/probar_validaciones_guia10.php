<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/facturas_validacion.php';
$casos = 0;
function verificar(bool $condicion, string $nombre): void {
    global $casos;
    if (!$condicion) { fwrite(STDERR, 'FALLO: ' . $nombre . PHP_EOL); exit(1); }
    $casos++;
    echo '[OK] ' . $nombre . PHP_EOL;
}
function rechaza(array $datos): bool {
    try { normalizarPeticionFactura($datos); return false; }
    catch (FacturaDatosInvalidos) { return true; }
}
$correcto = ['cliente_id'=>2, 'detalle'=>[
    ['producto_id'=>3,'cantidad'=>2],['producto_id'=>1,'cantidad'=>1]
]];
$normal = normalizarPeticionFactura($correcto);
verificar($normal['cliente_id'] === 2, 'cliente numérico');
verificar(array_keys($normal['productos']) === [1,3], 'IDs ordenados antes de bloquear');
verificar($normal['productos'][3] === 2, 'cantidad conservada');
verificar(rechaza(['cliente_id'=>'2','detalle'=>$correcto['detalle']]), 'cliente string rechazado');
verificar(rechaza(['cliente_id'=>0,'detalle'=>$correcto['detalle']]), 'cliente cero rechazado');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[]]), 'detalle vacío rechazado');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>1,'cantidad'=>0]]]), 'cantidad cero rechazada');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>1,'cantidad'=>100]]]), 'cantidad superior al máximo');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>1,'cantidad'=>'2']]]), 'cantidad texto rechazada');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>1,'cantidad'=>1],['producto_id'=>1,'cantidad'=>1]]]), 'duplicados rechazados');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>1,'cantidad'=>1.5]]]), 'cantidad decimal rechazada');
verificar(rechaza(['cliente_id'=>2,'detalle'=>[['producto_id'=>true,'cantidad'=>1]]]), 'booleano rechazado');
verificar(precioACentavos('75000.00') === 7500000, 'precio NUMERIC exacto');
verificar(precioACentavos('0.01') === 1, 'un centavo');
verificar(centavosADecimal(7500001) === '75000.01', 'redondeo evitado usando enteros');
verificar(centavosADecimal(0) === '0.00', 'cero decimal');
verificar(centavosADecimal(LIMITE_TOTAL_CENTAVOS) === '999999999999.99', 'límite NUMERIC(14,2)');
try { precioACentavos('7.999'); verificar(false,'precio mal formado'); }
catch (UnexpectedValueException) { verificar(true,'precio de tres decimales rechazado'); }
try { centavosADecimal(LIMITE_TOTAL_CENTAVOS+1); verificar(false,'importe excesivo'); }
catch (FacturaDatosInvalidos) { verificar(true,'importe fuera de rango rechazado'); }
verificar(rechaza(['cliente_id'=>2,'detalle'=>array_fill(0,21,['producto_id'=>1,'cantidad'=>1])]), '21 líneas rechazadas');
echo PHP_EOL . 'RESULTADO: ' . $casos . ' pruebas correctas.' . PHP_EOL;
