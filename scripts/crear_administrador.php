<?php
declare(strict_types=1);
// Este script solo se ejecuta desde CMD. Nunca está dentro de public/.
if (PHP_SAPI !== 'cli') { exit(1); }
require_once dirname(__DIR__) . '/app/config.php';

function pedir(string $mensaje): string
{
    echo $mensaje;
    $linea = fgets(STDIN);
    return $linea === false ? '' : rtrim($linea, "\r\n");
}

if (!extension_loaded('pdo_pgsql')) {
    fwrite(STDERR, "ERROR: habilita pdo_pgsql en PHP.\n");
    exit(1);
}

echo "=== CREAR ADMINISTRADOR INICIAL | SOLO EN EQUIPO LOCAL ===\n";
echo "Aviso: CMD muestra lo que se escribe. No proyectes ni grabes contraseñas.\n";
$nombre = trim(pedir('Nombre del administrador: '));
$correo = strtolower(trim(pedir('Correo del administrador: ')));
$contrasena = pedir('Contraseña nueva (12 a 72 bytes, visible en esta práctica): ');
$confirmacion = pedir('Repite la contraseña: ');
if ($nombre === '' || strlen($nombre) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)
    || strlen($correo) > 150 || strlen($contrasena) < 12 || strlen($contrasena) > 72
    || $contrasena !== $confirmacion) {
    fwrite(STDERR, "Datos inválidos o contraseñas diferentes. No se creó la cuenta.\n");
    exit(1);
}
// La contraseña del rol PostgreSQL NO se guarda en un archivo ni en el código.
$claveBD = pedir('Contraseña de PostgreSQL para adminadso (visible en CMD): ');
if ($claveBD === '') { exit(1); }
try {
    $dsn = 'pgsql:host=' . BD_HOST . ';port=' . BD_PUERTO . ';dbname=' . BASE_DATOS;
    $pdo = new PDO($dsn, 'adminadso', $claveBD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $hash = password_hash($contrasena, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO public.usuarios
        (nombre, correo, contrasena_hash, rol, activo)
        VALUES (:nombre, :correo, :hash, :rol, TRUE) RETURNING id');
    $stmt->execute([
        ':nombre' => $nombre,
        ':correo' => $correo,
        ':hash' => $hash,
        ':rol' => 'administrador',
    ]);
    echo 'Usuario administrador creado. ID: ' . $stmt->fetchColumn() . PHP_EOL;
    echo "Ya puedes entrar desde /login.php.\n";
} catch (PDOException $e) {
    if ($e->getCode() === '23505') {
        fwrite(STDERR, "Ese correo ya se encuentra registrado.\n");
    } else {
        error_log('Error al crear administrador en CMD: conexión o privilegios.');
        fwrite(STDERR, "No se pudo crear la cuenta. Revisa credenciales o permisos.\n");
    }
    exit(1);
}
