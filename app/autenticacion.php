<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';

/** Inicia la sesión ANTES de mostrar HTML. Solo PHP administra la cookie. */
function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('ADSOSESSID');
    session_set_cookie_params([
        'lifetime' => 0, // Solo durante la sesión del navegador.
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
}

/** Token aleatorio; su valor solo existe en la sesión y el formulario. */
function tokenCsrf(): string
{
    iniciarSesionSegura();
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido(mixed $enviado): bool
{
    return is_string($enviado)
        && isset($_SESSION['csrf'])
        && is_string($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $enviado);
}

/** Borra la sesión, invalida la cookie y elimina el identificador anterior. */
function cerrarSesionLocal(): void
{
    iniciarSesionSegura();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

/** Obtiene un usuario ACTIVO real. No confiamos solo en los datos de la cookie. */
function usuarioActual(): ?array
{
    iniciarSesionSegura();
    if (!isset($_SESSION['usuario_id']) || !is_int($_SESSION['usuario_id'])) {
        return null;
    }
    $ultima = $_SESSION['ultima_actividad'] ?? 0;
    if (!is_int($ultima) || time() - $ultima > 1800) {
        cerrarSesionLocal();
        return null;
    }
    try {
        $sql = 'SELECT id, nombre, correo, rol FROM public.usuarios
                WHERE id = :id AND activo = TRUE LIMIT 1';
        $stmt = conectarPDO()->prepare($sql);
        $stmt->execute([':id' => $_SESSION['usuario_id']]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            cerrarSesionLocal();
            return null;
        }
        $_SESSION['ultima_actividad'] = time();
        return $usuario;
    } catch (Throwable $e) {
        error_log('Guía 04: consulta de sesión no disponible.');
        return null;
    }
}

/** Redirige visitantes no autenticados de páginas HTML. */
function exigirAcceso(): array
{
    $usuario = usuarioActual();
    if ($usuario === null) {
        header('Location: /login.php', true, 302);
        exit;
    }
    return $usuario;
}

/** Las API devuelven JSON 401, no una página de inicio de sesión. */
function exigirAccesoApi(): array
{
    $usuario = usuarioActual();
    if ($usuario === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['estado' => 'error', 'mensaje' => 'Debes iniciar sesión.']);
        exit;
    }
    return $usuario;
}
