<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/consultas.php';

if (PHP_SAPI !== 'cli') { exit(1); }

try {
    $pdo = conectarPDO();
    $datos = obtenerResumen($pdo);
    echo "RESUMEN DE LA BASE crud" . PHP_EOL;
    foreach ($datos as $clave => $valor) {
        echo "$clave: $valor" . PHP_EOL;
    }
    echo PHP_EOL . "PRODUCTOS DISPONIBLES" . PHP_EOL;
    foreach (buscarProductos($pdo) as $producto) {
        echo $producto['codigo'] . ' | ' . $producto['nombre'] . PHP_EOL;
    }
    echo PHP_EOL . "FACTURAS DEMO (JOIN)" . PHP_EOL;
    foreach (obtenerFacturasDemo($pdo) as $factura) {
        echo $factura['numero'] . ' | ' . $factura['cliente'] . PHP_EOL;
    }
} catch (Throwable $error) {
    echo "Prueba pendiente. Revisa la conexión o los permisos de lectura." . PHP_EOL;
    exit(1);
}
