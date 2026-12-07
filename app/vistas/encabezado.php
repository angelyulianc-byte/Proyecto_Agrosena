<?php
/**
 * Cabecera compartida. Variables recibidas desde index.php o productos.php:
 * $usuario, $paginaActiva, $tituloPagina, $subtituloPagina.
 * Nunca consultar la BD desde esta vista: solo dibujar datos ya preparados.
 */
declare(strict_types=1);
?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Panel administrativo de aprendizaje ADSO">
  <title><?= escapar($tituloPagina) ?> | <?= escapar(APP_NOMBRE) ?></title>
  <!-- Aplicar la preferencia guardada antes de dibujar la página. -->
  <script>
    try {
      if (localStorage.getItem('adso_tema') === 'dark') {
        document.documentElement.setAttribute('data-bs-theme', 'dark');
      }
    } catch (_) { /* Un navegador sin almacenamiento utiliza el tema claro. */ }
  </script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
        rel="stylesheet"
        integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX"
        crossorigin="anonymous">
  <link href="/assets/css/estilos.css" rel="stylesheet">
  <?php if (($paginaActiva ?? '') === 'historial'): ?>
  <link href="/assets/css/facturas_impresion.css" rel="stylesheet">
  <?php endif; ?>
  <?php if (($paginaActiva ?? '') === 'facturacion'): ?>
  <link href="/assets/css/facturacion.css" rel="stylesheet">
  <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#contenidoPrincipal">Saltar al contenido</a>
<div class="app-layout">
  <!-- offcanvas-lg: cajón en móvil y barra visible en escritorio. -->
  <aside class="offcanvas-lg offcanvas-start app-sidebar" tabindex="-1"
         id="menuPrincipal" aria-labelledby="tituloMenuPrincipal">
    <div class="offcanvas-header d-lg-none">
      <h2 class="offcanvas-title h6" id="tituloMenuPrincipal">Navegación ADSO</h2>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"
              data-bs-target="#menuPrincipal" aria-label="Cerrar menú"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-3 h-100">
      <a class="app-brand" href="/index.php">
        <span class="app-brand-symbol" aria-hidden="true">A</span>
        <span><strong>ADSO SISTEMA</strong><small>Ventas · inventario · facturas</small></span>
      </a>
      <div class="sidebar-label">MENÚ PRINCIPAL</div>
      <nav class="d-grid gap-1" aria-label="Secciones del sistema">
        <a class="menu-link <?= $paginaActiva === 'inicio' ? 'is-current' : '' ?>" href="/index.php"
           <?= $paginaActiva === 'inicio' ? 'aria-current="page"' : '' ?>>
           <span aria-hidden="true">⌂</span> Panel administrativo</a>
        <a class="menu-link <?= $paginaActiva === 'productos' ? 'is-current' : '' ?>" href="/productos.php"
           <?= $paginaActiva === 'productos' ? 'aria-current="page"' : '' ?>>
           <span aria-hidden="true">▦</span> Inventario</a>
        <a class="menu-link <?= $paginaActiva === 'clientes' ? 'is-current' : '' ?>" href="/clientes.php"
           <?= $paginaActiva === 'clientes' ? 'aria-current="page"' : '' ?>>
           <span aria-hidden="true">♙</span> Clientes</a>
        <a class="menu-link <?= $paginaActiva === 'facturacion' ? 'is-current' : '' ?>" href="/facturacion.php"
           <?= $paginaActiva === 'facturacion' ? 'aria-current="page"' : '' ?>>
           <span aria-hidden="true">▤</span> Facturación <small class="ms-auto">G10</small></a>
        <a class="menu-link <?= $paginaActiva === 'historial' ? 'is-current' : '' ?>" href="/historial_facturas.php"
           <?= $paginaActiva === 'historial' ? 'aria-current="page"' : '' ?>>
           <span aria-hidden="true">▣</span> Historial de facturas <small class="ms-auto">G11</small></a>
      </nav>
      <div class="mt-auto sidebar-note">
        <div class="small fw-semibold">Ruta de formación</div>
        <div class="progress mt-2 mb-2" role="progressbar" aria-label="Guías completadas" aria-valuenow="11" aria-valuemin="0" aria-valuemax="12">
          <div class="progress-bar" style="width:91.67%"></div>
        </div>
        <small>Guía 11 de 12 · Historial e impresión</small>
      </div>
    </div>
  </aside>

  <div class="app-main">
    <header class="app-topbar">
      <div class="d-flex align-items-center gap-3 min-width-0">
        <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#menuPrincipal"
                aria-controls="menuPrincipal" aria-label="Abrir navegación">☰</button>
        <div class="min-width-0">
          <div class="topbar-title text-truncate"><?= escapar($tituloPagina) ?></div>
          <div class="small text-body-secondary text-truncate"><?= escapar($subtituloPagina) ?></div>
        </div>
      </div>
      <div class="d-flex gap-2 align-items-center flex-shrink-0">
        <span class="user-pill d-none d-md-inline-flex" title="Sesión autenticada">
          <span class="user-avatar" aria-hidden="true">●</span>
          <?= escapar((string)$usuario['nombre']) ?>
        </span>
        <button type="button" class="btn btn-outline-secondary btn-sm" id="botonTema"
                aria-label="Cambiar tema visual" aria-pressed="false">🌙 Oscuro</button>
        <form action="/salir.php" method="post" class="m-0">
          <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
          <button class="btn btn-outline-danger btn-sm" type="submit">Salir</button>
        </form>
      </div>
    </header>
    <main class="container-fluid app-content" id="contenidoPrincipal">
