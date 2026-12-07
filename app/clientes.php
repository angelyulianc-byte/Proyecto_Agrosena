<?php
declare(strict_types=1);

/**
 * GUIA 08. Reglas de clientes aisladas del HTML.
 * Reutiliza PDO de app/conexion.php, sin crear nuevas tablas.
 */

/** Comprueba el ID recibido desde GET/POST: nunca usarlo sin validar. */
function idClienteValido(mixed $entrada): ?int
{
    if (!is_string($entrada) && !is_int($entrada)) return null;
    $texto = (string)$entrada;
    if (!preg_match('/\A[1-9][0-9]{0,17}\z/D', $texto)) return null;
    $numero = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $numero === false ? null : $numero;
}

/** Valida los cinco campos sin convertir valores externos a arreglos o números arbitrarios. */
function validarCliente(array $entrada): array
{
    $errores = [];
    $texto = [];
    foreach (['documento', 'nombre', 'correo', 'telefono', 'direccion'] as $campo) {
        if (!array_key_exists($campo, $entrada) && in_array($campo, ['correo','telefono','direccion'], true)) {
            $texto[$campo] = '';
        } elseif (!isset($entrada[$campo]) || !is_string($entrada[$campo])) {
            $texto[$campo] = '';
            $errores[$campo] = 'Debes escribir un valor de texto.';
        } else {
            $texto[$campo] = trim($entrada[$campo]);
        }
    }
    $documento = strtoupper($texto['documento']);
    if (!preg_match('/\A[A-Z0-9-]{5,30}\z/D', $documento)) {
        $errores['documento'] = 'Usa de 5 a 30 letras mayúsculas, números o guiones.';
    }
    if (!preg_match('/\A[^\x00-\x1F\x7F<>]{1,120}\z/uD', $texto['nombre'])) {
        $errores['nombre'] = 'Escribe un nombre de 1 a 120 caracteres sin símbolos HTML.';
    }
    if ($texto['correo'] !== '' && (strlen($texto['correo']) > 150 ||
        filter_var($texto['correo'], FILTER_VALIDATE_EMAIL) === false)) {
        $errores['correo'] = 'Correo inválido (máximo 150 bytes).';
    }
    $telefono = $texto['telefono'];
    if ($telefono !== '' && (!preg_match('/\A[0-9 +()\-]{7,30}\z/D', $telefono) ||
        preg_match_all('/[0-9]/', $telefono) < 7)) {
        $errores['telefono'] = 'Usa 7 a 30 caracteres permitidos y al menos 7 dígitos.';
    }
    if (!preg_match('/\A[^\x00-\x1F\x7F<>]{0,500}\z/uD', $texto['direccion'])) {
        $errores['direccion'] = 'Escribe máximo 500 caracteres, sin saltos de línea.';
    }
    return ['datos' => [
        'documento' => $documento,
        'nombre' => $texto['nombre'],
        'correo' => $texto['correo'] === '' ? null : $texto['correo'],
        'telefono' => $telefono === '' ? null : $telefono,
        'direccion' => $texto['direccion'] === '' ? null : $texto['direccion'],
    ], 'errores' => $errores];
}

/** Escapa metacaracteres LIKE usando el carácter de escape '!'. */
function patronBusquedaCliente(string $texto): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto) . '%';
}

/** Permite buscar por documento/nombre; todos ven activos y solo admin ve inactivos. */
function buscarClientes(PDO $pdo, string $texto = '', string $estado = 'activos'): array
{
    $texto = trim($texto);
    if (strlen($texto) > 60 || !preg_match('//u', $texto)) {
        throw new InvalidArgumentException('Búsqueda demasiado larga o con caracteres inválidos.');
    }
    if (!in_array($estado, ['activos','inactivos','todos'], true)) {
        throw new InvalidArgumentException('El filtro de estado no está permitido.');
    }
    $sql = 'SELECT id, documento, nombre, correo, telefono, activo
              FROM public.clientes WHERE 1=1';
    $parametros = [];
    if ($estado === 'activos') $sql .= ' AND activo = TRUE';
    if ($estado === 'inactivos') $sql .= ' AND activo = FALSE';
    if ($texto !== '') {
        $sql .= " AND (nombre ILIKE :nombre_pat ESCAPE '!' OR documento ILIKE :documento_pat ESCAPE '!')";
        $parametros[':nombre_pat'] = patronBusquedaCliente($texto);
        $parametros[':documento_pat'] = patronBusquedaCliente($texto);
    }
    $sql .= ' ORDER BY nombre ASC, id ASC LIMIT 30';
    $consulta = $pdo->prepare($sql);
    $consulta->execute($parametros);
    return $consulta->fetchAll(PDO::FETCH_ASSOC);
}

function obtenerCliente(PDO $pdo, int $id): ?array
{
    $consulta = $pdo->prepare('SELECT id, documento, nombre, correo, telefono, direccion, activo
                                FROM public.clientes WHERE id = :id LIMIT 1');
    $consulta->execute([':id' => $id]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}

function crearCliente(PDO $pdo, array $datos): int
{
    $consulta = $pdo->prepare('INSERT INTO public.clientes
        (documento, nombre, correo, telefono, direccion)
        VALUES (:documento, :nombre, :correo, :telefono, :direccion)
        RETURNING id');
    $consulta->execute([
        ':documento' => $datos['documento'], ':nombre' => $datos['nombre'],
        ':correo' => $datos['correo'], ':telefono' => $datos['telefono'],
        ':direccion' => $datos['direccion'],
    ]);
    return (int)$consulta->fetchColumn();
}

function actualizarCliente(PDO $pdo, int $id, array $datos): ?array
{
    $consulta = $pdo->prepare('UPDATE public.clientes
        SET documento=:documento, nombre=:nombre, correo=:correo,
            telefono=:telefono, direccion=:direccion
        WHERE id=:id RETURNING id, documento, nombre');
    $consulta->execute([
        ':id' => $id, ':documento' => $datos['documento'],
        ':nombre' => $datos['nombre'], ':correo' => $datos['correo'],
        ':telefono' => $datos['telefono'], ':direccion' => $datos['direccion'],
    ]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}

/** Control optimista: si alguien cambió el estado, no sobrescribe sin avisar. */
function cambiarEstadoCliente(PDO $pdo, int $id, bool $estadoAnterior): ?array
{
    $consulta = $pdo->prepare('UPDATE public.clientes
        SET activo = CAST(:nuevo AS boolean)
        WHERE id = :id AND activo = CAST(:anterior AS boolean)
        RETURNING id, documento, nombre, activo');
    $consulta->execute([
        ':nuevo' => $estadoAnterior ? 'false' : 'true',
        ':anterior' => $estadoAnterior ? 'true' : 'false',
        ':id' => $id,
    ]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    return $fila === false ? null : $fila;
}
