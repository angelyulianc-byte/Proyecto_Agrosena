<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/conexion.php';

// Solo CMD. Nunca coloques este archivo dentro de public/.
if (PHP_SAPI !== 'cli') { exit(1); }

echo "GUÍA 03 - PRUEBA DE CONEXIÓN" . PHP_EOL;
echo 'PHP: ' . PHP_VERSION . PHP_EOL;
echo 'PDO_PGSQL: ' . (extension_loaded('pdo_pgsql') ? 'HABILITADO' : 'PENDIENTE') . PHP_EOL;

try {
    $pdo = conectarPDO();
    $fila = $pdo->query('SELECT current_database() AS bd, current_user AS usuario')
                ->fetch();
    echo "Conexión: CORRECTA" . PHP_EOL;
    echo 'Base de datos: ' . $fila['bd'] . PHP_EOL;
    echo 'Usuario de conexión: ' . $fila['usuario'] . PHP_EOL;
} catch (Throwable $error) {
    // La pantalla muestra un mensaje seguro; el detalle técnico se revisa localmente.
    echo "Conexión: PENDIENTE. Revisa credenciales, servicio y controlador." . PHP_EOL;
    exit(1);
}
