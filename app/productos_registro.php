<?php
declare(strict_types=1);

/**
 * Guía 06. Lógica reutilizable de CREATE, separada del HTML y del controlador.
 * En esta etapa se registra un producto; UPDATE y DELETE llegarán en Guía 07.
 */

/** @return array{datos:array<string,string|int|null>,errores:array<string,string>} */
function validarProducto(array $entrada): array
{
    $errores = [];
    // Un cliente puede enviar arreglos maliciosos como nombre[]=x.
    $campos = ['codigo', 'nombre', 'descripcion', 'precio', 'stock'];
    $texto = [];
    foreach ($campos as $campo) {
        if (!array_key_exists($campo, $entrada) && $campo === 'descripcion') {
            // Campo opcional: si no llega, equivaldrá a NULL.
            $texto[$campo] = '';
        } elseif (!isset($entrada[$campo]) || !is_string($entrada[$campo])) {
            $errores[$campo] = 'Escribe un valor de texto válido.';
            $texto[$campo] = '';
        } else {
            $texto[$campo] = trim($entrada[$campo]);
        }
    }

    $codigo = strtoupper($texto['codigo']);
    if (!preg_match('/\A[A-Z0-9-]{3,30}\z/D', $codigo)) {
        $errores['codigo'] = 'Usa de 3 a 30 letras, números o guiones (sin espacios).';
    }
    $nombre = $texto['nombre'];
    if (!preg_match('/\A[^\x00-\x1F\x7F<>]{1,120}\z/uD', $nombre)) {
        $errores['nombre'] = 'Escribe un nombre de 1 a 120 caracteres, sin saltos de línea.';
    }
    $descripcion = $texto['descripcion'];
    if (strlen($descripcion) > 1000 || !preg_match('//u', $descripcion)) {
        $errores['descripcion'] = 'La descripción debe ser UTF-8 y tener máximo 1000 bytes.';
    }

    $precio = $texto['precio'];
    // Aceptamos 15000, 15000.5, 15000.50. NO 15.000,50 ni 1e5.
    if (!preg_match('/\A(?:0|[1-9][0-9]{0,9})(?:\.[0-9]{1,2})?\z/D', $precio)
        || preg_match('/\A0(?:\.0{1,2})?\z/D', $precio)) {
        $errores['precio'] = 'Precio mayor a cero: ejemplo 45000.00 (sin puntos de miles).';
    }
    $stockTexto = $texto['stock'];
    if (!preg_match('/\A(?:0|[1-9][0-9]{0,5})\z/D', $stockTexto)) {
        $errores['stock'] = 'Stock entero entre 0 y 999999, sin signos ni decimales.';
    }

    return [
        'datos' => [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion === '' ? null : $descripcion,
            'precio' => $precio, // Conservamos el decimal como texto exacto para NUMERIC.
            'stock' => $stockTexto === '' ? 0 : (int)$stockTexto,
        ],
        'errores' => $errores,
    ];
}

/** Registra un producto, devuelve el id asignado por PostgreSQL 18. */
function crearProducto(PDO $pdo, array $datos): int
{
    $sql = 'INSERT INTO public.productos
            (codigo, nombre, descripcion, precio, stock)
            VALUES (:codigo, :nombre, :descripcion, :precio, :stock)
            RETURNING id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':codigo' => $datos['codigo'],
        ':nombre' => $datos['nombre'],
        ':descripcion' => $datos['descripcion'],
        ':precio' => $datos['precio'],
        ':stock' => $datos['stock'],
    ]);
    return (int) $stmt->fetchColumn();
}
