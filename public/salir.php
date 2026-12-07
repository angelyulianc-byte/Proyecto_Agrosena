<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
iniciarSesionSegura();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo 'Cerrar sesión requiere POST.';
    exit;
}
if (!csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(419);
    echo 'Solicitud no válida: vuelve al panel y repite la operación.';
    exit;
}
cerrarSesionLocal();
header('Location: /login.php?salida=1', true, 303);
exit;
