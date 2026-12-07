<?php
declare(strict_types=1);

/**
 * AgroSena - Verificación de autenticidad de facturas con código QR.
 *
 * Idea: cada factura impresa lleva un QR con un enlace que incluye un CÓDIGO.
 * Ese código es una firma HMAC-SHA256 calculada con una clave secreta que solo
 * conoce el servidor (archivo app/clave_qr.local.php, que NUNCA se sube a GitHub).
 * Si alguien altera el número de la factura o inventa un código, la firma no coincide.
 *
 * No se cambia ninguna tabla: la firma se recalcula cada vez con id, número y total.
 */

require_once __DIR__ . '/config.php';

const ARCHIVO_CLAVE_QR = __DIR__ . '/clave_qr.local.php';

/** Lee la clave secreta. Devuelve null si todavía no se ha creado con scripts/crear_clave_qr.php. */
function claveVerificacionQr(): ?string
{
    if (!is_file(ARCHIVO_CLAVE_QR)) {
        return null;
    }
    $datos = require ARCHIVO_CLAVE_QR;
    if (!is_array($datos) || !isset($datos['clave']) || !is_string($datos['clave'])
        || !preg_match('/^[0-9a-f]{64}$/D', $datos['clave'])) {
        return null;
    }
    return $datos['clave'];
}

/** Firma de 32 caracteres hexadecimales (128 bits) para una factura. */
function codigoVerificacionFactura(int $id, string $numero, string $total, string $clave): string
{
    $mensaje = 'AgroSena-v1|' . $id . '|' . $numero . '|' . $total;
    return substr(hash_hmac('sha256', $mensaje, (string)hex2bin($clave)), 0, 32);
}

/** Enlace completo que se guarda dentro del código QR. */
function enlaceVerificacionFactura(string $numero, string $codigo): string
{
    return rtrim(URL_PUBLICA, '/') . '/ver_factura.php?n=' . rawurlencode($numero) . '&c=' . $codigo;
}

/**
 * Comprueba número + código. Devuelve solo datos NO personales de la factura,
 * o null si no existe o el código no corresponde (misma respuesta en ambos casos).
 *
 * @return array{numero:string,fecha:string,estado:string,total:string,productos:int}|null
 */
function verificarFactura(PDO $pdo, mixed $numero, mixed $codigo, string $clave): ?array
{
    if (!is_string($numero) || !is_string($codigo)
        || !preg_match('/^[A-Za-z0-9-]{1,30}$/D', $numero)
        || !preg_match('/^[0-9a-f]{32}$/D', $codigo)) {
        return null;
    }
    $consulta = $pdo->prepare(
        'SELECT f.id, f.numero, f.fecha, f.estado, f.total,
                (SELECT COUNT(*) FROM public.detalle_factura d WHERE d.factura_id = f.id) AS productos
         FROM public.facturas f
         WHERE f.numero = :numero
         LIMIT 1'
    );
    $consulta->execute([':numero' => $numero]);
    $fila = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$fila) {
        return null;
    }
    $esperado = codigoVerificacionFactura((int)$fila['id'], (string)$fila['numero'], (string)$fila['total'], $clave);
    if (!hash_equals($esperado, $codigo)) {
        return null;
    }
    return [
        'numero' => (string)$fila['numero'],
        'fecha' => (string)$fila['fecha'],
        'estado' => (string)$fila['estado'],
        'total' => (string)$fila['total'],
        'productos' => (int)$fila['productos'],
    ];
}
