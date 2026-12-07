<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/clientes.php';
$casos = [
    ['correcto', ['documento'=>'adso-9001','nombre'=>'Cliente Demo', 'correo'=>'demo@example.test','telefono'=>'3000000000','direccion'=>'Dirección ficticia'], true],
    ['correcto opcionales vacíos', ['documento'=>'ADSO-9002','nombre'=>'Andrea Ejemplo'], true],
    ['documento corto', ['documento'=>'123','nombre'=>'Cliente Demo'], false],
    ['documento con espacio', ['documento'=>'123 456','nombre'=>'Cliente Demo'], false],
    ['nombre vacío', ['documento'=>'ADSO-9003','nombre'=>''], false],
    ['nombre arreglo manipulado', ['documento'=>'ADSO-9003','nombre'=>['Mal']], false],
    ['correo incorrecto', ['documento'=>'ADSO-9004','nombre'=>'Cliente Demo', 'correo'=>'mal-correo'], false],
    ['teléfono incompleto', ['documento'=>'ADSO-9005','nombre'=>'Cliente Demo','telefono'=>'123'], false],
    ['HTML en nombre', ['documento'=>'ADSO-9006','nombre'=>'<script>alert(1)</script>'], false],
    ['dirección con salto', ['documento'=>'ADSO-9007','nombre'=>'Cliente Demo','direccion'=>"una\ndos"], false],
    ['documento con arreglo', ['documento'=>['ADSO-9008'],'nombre'=>'Cliente Demo'], false],
];
$errores = 0;
foreach ($casos as [$nombre, $datos, $esperado]) {
    $resultado = validarCliente($datos);
    $actual = ($resultado['errores'] === []);
    $correcto = ($actual === $esperado);
    echo ($correcto ? '[OK]   ' : '[FALLO]') . ' ' . $nombre . PHP_EOL;
    if (!$correcto) $errores++;
}
foreach ([['1',1],['007',null],['0',null],['-1',null],['1 OR 1=1',null],[[],null]] as [$dato,$esperado]) {
    $actual = idClienteValido($dato);
    if ($actual !== $esperado) $errores++;
    echo ($actual === $esperado ? '[OK]' : '[FALLO]') . ' ID ' . json_encode($dato) . PHP_EOL;
}
if (patronBusquedaCliente('%_!') !== '%!%!_!!%') $errores++;
echo 'Pruebas de validación: ' . ($errores === 0 ? 'APROBADAS' : "$errores FALLIDAS") . PHP_EOL;
exit($errores === 0 ? 0 : 1);
