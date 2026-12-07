<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Acceso restringido.'); }
$paginaActiva = 'clientes';
$tituloPagina = 'Registrar cliente';
$subtituloPagina = 'Guía 08 · CREATE';
$valores = $_SESSION['cliente_valores'] ?? [];
$errores = $_SESSION['cliente_errores'] ?? [];
unset($_SESSION['cliente_valores'], $_SESSION['cliente_errores']);
if (!is_array($valores)) $valores = [];
if (!is_array($errores)) $errores = [];
$accion = '/guardar_cliente.php';
$etiquetaBoton = 'Guardar cliente';
$idCliente = null;
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel"><span class="hero-eyebrow">GUÍA 08 · CREATE</span><h1 class="h3 mt-2">Registrar cliente</h1>
  <p class="hero-description mb-0">Capturaremos los datos, los validaremos y los guardaremos en PostgreSQL 18.</p></section>
<article class="surface-card mt-4"><h2 class="h5 mb-3">Información del cliente</h2>
  <?php require dirname(__DIR__) . '/app/vistas/formulario_cliente.php'; ?></article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
