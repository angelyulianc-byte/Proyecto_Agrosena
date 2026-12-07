<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/funciones.php';
iniciarSesionSegura();
if (usuarioActual() !== null) {
    header('Location: /index.php');
    exit;
}
$error = $_SESSION['mensaje_login'] ?? '';
unset($_SESSION['mensaje_login']);
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acceder | ADSO Ventas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
  <link href="/assets/css/estilos.css" rel="stylesheet">
  <link href="/assets/css/login.css" rel="stylesheet">
</head>
<body class="auth-body">
  <main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="auth-layout row g-0 w-100 overflow-hidden">
      <section class="col-lg-5 auth-intro d-none d-lg-flex flex-column justify-content-between p-5" aria-label="Presentación del proyecto">
        <div class="auth-logo">A <span>ADSO | Gestión comercial</span></div>
        <div><span class="auth-eyebrow">GUÍA 04 DE 12</span><h1 class="display-6 fw-semibold mt-3">Tu espacio de trabajo, protegido.</h1><p class="opacity-75">Inventario, clientes y facturación en un mismo proyecto de aprendizaje.</p></div>
        <small>PHP 8.5 · PostgreSQL 18 · Bootstrap 5.3</small>
      </section>
      <section class="col-12 col-lg-7 bg-body p-4 p-sm-5" aria-labelledby="loginTitulo">
        <div class="d-flex align-items-center justify-content-between mb-4"><span class="fw-semibold d-lg-none">ADSO Ventas</span><span class="badge text-bg-light">Acceso privado</span></div>
        <h2 id="loginTitulo" class="h3 fw-semibold">Iniciar sesión</h2>
        <p class="text-body-secondary mb-4">Ingresa el correo y la contraseña del usuario creado por el instructor.</p>
        <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escapar((string)$error) ?></div><?php endif; ?>
        <?php if (isset($_GET['salida'])): ?><div class="alert alert-success" role="status">Tu sesión se cerró correctamente.</div><?php endif; ?>
        <form action="/procesar_login.php" method="post" novalidate>
          <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
          <div class="mb-3"><label for="correo" class="form-label">Correo electrónico</label>
            <input type="email" name="correo" id="correo" class="form-control form-control-lg" maxlength="150" required autocomplete="username" placeholder="usuario@ejemplo.com"></div>
          <div class="mb-3"><label for="contrasena" class="form-label">Contraseña</label>
            <div class="input-group"><input type="password" name="contrasena" id="contrasena" class="form-control form-control-lg" required autocomplete="current-password" maxlength="72" placeholder="Escribe tu contraseña">
            <button id="verClave" class="btn btn-outline-secondary" type="button" aria-label="Mostrar contraseña" aria-pressed="false">Mostrar</button></div></div>
          <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">Ingresar al panel</button>
          <p class="small text-body-secondary mt-4 mb-0">¿Aún no tienes cuenta? El instructor crea la cuenta inicial desde CMD. El registro público no está habilitado.</p>
        </form>
      </section>
    </div>
  </main>
  <script src="/assets/js/login.js" defer></script>
</body>
</html>
