<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
iniciarSesionSegura();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Método no permitido.';
    exit;
}

function volverLogin(string $mensaje): never
{
    $_SESSION['mensaje_login'] = $mensaje;
    header('Location: /login.php', true, 303);
    exit;
}

if (!csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(419);
    volverLogin('El formulario ha caducado. Actualiza la página e intenta otra vez.');
}

// Límite DIDÁCTICO por sesión: puede eludirse borrando cookies.
// Para Internet se requiere control centralizado por cuenta/IP y monitoreo.
$ahora = time();
$fallos = array_values(array_filter(
    $_SESSION['fallos_login'] ?? [],
    fn (mixed $t): bool => is_int($t) && $t > $ahora - 900
));
$_SESSION['fallos_login'] = $fallos;
if (count($fallos) >= 5) {
    http_response_code(429);
    volverLogin('Demasiados intentos. Vuelve a intentar dentro de unos minutos.');
}

$correo = $_POST['correo'] ?? null;
$contrasena = $_POST['contrasena'] ?? null;
if (!is_string($correo) || !is_string($contrasena)) {
    volverLogin('Completa los campos con valores válidos.');
}
$correo = strtolower(trim($correo));
if (strlen($correo) > 150 || filter_var($correo, FILTER_VALIDATE_EMAIL) === false
    || $contrasena === '' || strlen($contrasena) > 72) {
    volverLogin('Completa los campos con valores válidos.');
}
try {
    $sql = 'SELECT id, correo, contrasena_hash, activo
            FROM public.usuarios WHERE correo = :correo LIMIT 1';
    $stmt = conectarPDO()->prepare($sql);
    $stmt->execute([':correo' => $correo]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    // En PostgreSQL con PDO a veces `activo` se obtiene como 't', 'f', '1', '0'.
    $activo = $usuario && in_array($usuario['activo'], [true, 't', '1', 1], true);
    $correcto = $activo && password_verify($contrasena, (string)$usuario['contrasena_hash']);
    if (!$correcto) {
        $_SESSION['fallos_login'][] = $ahora;
        volverLogin('Correo o contraseña incorrectos.');
    }

    // Cambiar identificador evita reutilizar uno anterior a la autenticación.
    session_regenerate_id(true);
    $_SESSION = [
        'usuario_id' => (int)$usuario['id'],
        'ultima_actividad' => $ahora,
        'csrf' => bin2hex(random_bytes(32)),
    ];
    header('Location: /index.php', true, 303);
    exit;
} catch (Throwable $e) {
    error_log('Guía 04: fallo controlado durante autenticación.');
    volverLogin('El servicio de acceso no está disponible. Comprueba PostgreSQL.');
}
