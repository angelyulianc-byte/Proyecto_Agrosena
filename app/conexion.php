<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Devuelve una conexión PDO reutilizable dentro de esta petición.
 * No almacena la contraseña en archivos públicos ni muestra errores internos.
 */
function conectarPDO(): PDO
{
    static $conexion = null;

    if ($conexion instanceof PDO) {
        return $conexion;
    }

    if (!extension_loaded('pdo_pgsql')) {
        throw new RuntimeException('El controlador PDO_PGSQL no está habilitado.');
    }

    $archivo = __DIR__ . '/credenciales.local.php';
    if (!is_file($archivo)) {
        throw new RuntimeException('Falta el archivo privado de credenciales.');
    }

    $datos = require $archivo;
    if (!is_array($datos)
        || !isset($datos['usuario'], $datos['contrasena'])
        || !is_string($datos['usuario'])
        || !is_string($datos['contrasena'])
        || $datos['usuario'] !== 'crud_app'
        || $datos['contrasena'] === ''
        || str_starts_with($datos['contrasena'], 'REEMPLAZAR_')) {
        throw new RuntimeException('Revisa la configuración privada de conexión.');
    }

    // DSN = Data Source Name: especifica servidor, puerto y base.
    // Las credenciales se proporcionan como argumentos separados.
    $dsn = 'pgsql:host=' . BD_HOST . ';port=' . BD_PUERTO . ';dbname=' . BASE_DATOS;

    $conexion = new PDO($dsn, $datos['usuario'], $datos['contrasena'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $conexion;
}
