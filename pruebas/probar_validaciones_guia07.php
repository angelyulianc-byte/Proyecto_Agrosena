<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/productos_edicion.php';

$pruebas = 0;
function verificar(bool $condicion, string $caso): void {
    global $pruebas;
    $pruebas++;
    if (!$condicion) throw new RuntimeException('FALLÓ: ' . $caso);
    echo "OK $pruebas: $caso" . PHP_EOL;
}
verificar(idProductoValido('1') === 1, 'ID positivo');
verificar(idProductoValido('0') === null, 'ID cero rechazado');
verificar(idProductoValido(['1']) === null, 'ID arreglo rechazado');
verificar(idProductoValido('1 OR 1=1') === null, 'ID manipulado rechazado');
$base = ['codigo'=>'TEC-002','nombre'=>'Teclado mecánico','descripcion'=>'Equipo de práctica','precio'=>'99000.00'];
$ok = validarEdicionProducto($base);
verificar($ok['errores'] === [], 'Edición válida');
verificar(!array_key_exists('stock', $ok['datos']), 'Edición no modifica stock');
verificar(isset(validarEdicionProducto(array_merge($base,['codigo'=>'<>']))['errores']['codigo']), 'Código rechazado');
verificar(isset(validarEdicionProducto(array_merge($base,['precio'=>'-1']))['errores']['precio']), 'Precio negativo rechazado');
verificar(validarAjusteStock(['tipo'=>'entrada','cantidad'=>'3','motivo'=>'Compra nueva'])['errores'] === [], 'Entrada válida');
verificar(validarAjusteStock(['tipo'=>'salida','cantidad'=>'1','motivo'=>'Merma técnica'])['errores'] === [], 'Salida válida');
verificar(isset(validarAjusteStock(['tipo'=>'salida','cantidad'=>'0','motivo'=>'Baja autorizada'])['errores']['cantidad']), 'Cantidad cero rechazada');
verificar(isset(validarAjusteStock(['tipo'=>'eliminar','cantidad'=>'5','motivo'=>'Baja autorizada'])['errores']['tipo']), 'Tipo arbitrario rechazado');
verificar(isset(validarAjusteStock(['tipo'=>'entrada','cantidad'=>'5','motivo'=>'a'])['errores']['motivo']), 'Motivo corto rechazado');
verificar(isset(validarAjusteStock(['tipo'=>'entrada','cantidad'=>['2'],'motivo'=>'Entrada compra'])['errores']['cantidad']), 'Array malicioso rechazado');
echo "Pruebas completadas: $pruebas" . PHP_EOL;
