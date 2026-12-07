<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/facturacion_consultas.php';
$casos = [
    ['', ''],
    [' Mouse ', 'Mouse'],
    ['ADSO-9001', 'ADSO-9001'],
];
foreach ($casos as [$dato, $esperado]) {
    if (validarBusquedaFacturacion($dato) !== $esperado) {
        throw new RuntimeException('Falló normalización de búsqueda.');
    }
}
foreach ([str_repeat('A', 61), ['texto'], null] as $valor) {
    try {
        validarBusquedaFacturacion($valor);
        throw new RuntimeException('Aceptó un dato inválido.');
    } catch (InvalidArgumentException $e) {
        // Era lo esperado.
    }
}
echo "OK 6 validaciones de búsqueda de facturación." . PHP_EOL;
