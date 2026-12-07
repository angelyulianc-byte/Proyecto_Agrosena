<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/facturas_historial.php';

$pruebas = 0;
function comprobar(bool $condicion, string $descripcion): void {
    global $pruebas;
    if (!$condicion) { throw new RuntimeException('Falló: ' . $descripcion); }
    $pruebas++;
    echo '[OK] ' . $descripcion . PHP_EOL;
}
function fallaValidacion(array $entrada): bool {
    try { filtrosFacturas($entrada); return false; }
    catch (InvalidArgumentException $e) { return true; }
}
comprobar(filtrosFacturas([])['pagina'] === 1, 'Página inicial');
comprobar(filtrosFacturas(['q'=>'  FAC-1  '])['q'] === 'FAC-1', 'Limpieza de texto');
comprobar(filtrosFacturas(['estado'=>'emitida'])['estado']==='emitida','Estado válido');
comprobar(filtrosFacturas(['desde'=>'2026-11-01','hasta'=>'2026-11-30'])['hasta']==='2026-11-30','Fechas válidas');
comprobar(fallaValidacion(['desde'=>'2026-02-30']), 'Fecha inexistente');
comprobar(fallaValidacion(['desde'=>'2026-12-01','hasta'=>'2026-11-01']), 'Rango invertido');
comprobar(fallaValidacion(['q'=>['mal']]), 'Arreglo manipulado');
comprobar(fallaValidacion(['estado'=>'intruso']), 'Estado inválido');
comprobar(fallaValidacion(['pagina'=>'0']), 'Página cero');
comprobar(fallaValidacion(['pagina'=>'1001']), 'Página excesiva');
comprobar(fallaValidacion(['q'=>str_repeat('a',61)]), 'Búsqueda demasiado larga');
comprobar(pesosHistorial('1234567.89')==='$1.234.567,89', 'Dinero sin float');
comprobar(fechaLocalFactura('2026-11-30T17:00:00+00:00')==='30/11/2026 12:00', 'Zona horaria Bogotá');
[$sql,$param] = condicionHistorial(filtrosFacturas(['q'=>'100%_!']), ['id'=>2,'rol'=>'vendedor']);
comprobar(str_contains($sql,'f.usuario_id = :usuario_id'), 'Restricción vendedor');
comprobar($param[':numero']==='%100!%!_!!%', 'Escape literal de comodines');
[$sqlAdmin] = condicionHistorial(filtrosFacturas([]), ['id'=>1,'rol'=>'administrador']);
comprobar(!str_contains($sqlAdmin,'f.usuario_id = :usuario_id'), 'Alcance administrador');
echo PHP_EOL . "PRUEBAS APROBADAS: {$pruebas}" . PHP_EOL;
