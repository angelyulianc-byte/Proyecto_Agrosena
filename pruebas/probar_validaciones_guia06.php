<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/productos_registro.php';
$base = ['codigo' => 'LAP-004','nombre'=>'Portátil ADSO','descripcion'=>'15 pulgadas','precio'=>'2800000.00','stock'=>'4'];
$casos = [
 ['válido', $base, true],
 ['stock cero', array_replace($base,['stock'=>'0']), true],
 ['código inválido', array_replace($base,['codigo'=>'?']), false],
 ['sin nombre', array_replace($base,['nombre'=>'']), false],
 ['precio cero', array_replace($base,['precio'=>'0.00']), false],
 ['precio formato colombiano', array_replace($base,['precio'=>'2.800.000,00']), false],
 ['stock negativo', array_replace($base,['stock'=>'-1']), false],
 ['stock decimal', array_replace($base,['stock'=>'1.5']), false],
 ['campo como array', array_replace($base,['nombre'=>['x']]), false],
 ['nombre con salto de línea', array_replace($base,['nombre'=>"Malo\nNombre"]), false],
];
$errores = 0;
foreach ($casos as [$nombre,$entrada,$esperado]) {
 $val = validarProducto($entrada);
 $valido = $val['errores'] === [];
 $correcto = $valido === $esperado;
 echo ($correcto ? 'OK ' : 'FALLÓ ') . $nombre . PHP_EOL;
 if (!$correcto) $errores++;
}
exit($errores ? 1 : 0);
