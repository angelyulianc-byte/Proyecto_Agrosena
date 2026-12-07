<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/clientes.php';
$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Acceso restringido.'); }
$idCliente = idClienteValido($_GET['id'] ?? null);
if ($idCliente === null) { http_response_code(400); exit('Identificador inválido.'); }
try { $cliente = obtenerCliente(conectarPDO(), $idCliente); }
catch (Throwable $e) { error_log('G08: consulta edición.'); http_response_code(503); exit('No fue posible cargar el cliente.'); }
if ($cliente === null) { http_response_code(404); exit('Cliente no encontrado.'); }
$paginaActiva = 'clientes'; $tituloPagina = 'Editar cliente';
$subtituloPagina = 'Guía 08 · UPDATE';
$errores = $_SESSION['cliente_errores'] ?? [];
$valores = $_SESSION['cliente_valores'] ?? $cliente;
unset($_SESSION['cliente_errores'], $_SESSION['cliente_valores']);
if (!is_array($errores)) $errores = [];
if (!is_array($valores)) $valores = $cliente;
$accion = '/actualizar_cliente.php'; $etiquetaBoton = 'Guardar cambios';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel"><span class="hero-eyebrow">GUÍA 08 · UPDATE</span><h1 class="h3 mt-2">Editar cliente</h1>
  <p class="hero-description mb-0">Editaremos datos de contacto sin cambiar el ID ni alterar facturas existentes.</p></section>
<article class="surface-card mt-4"><h2 class="h5 mb-3">Cliente <?= escapar((string)$cliente['documento']) ?></h2>
  <?php require dirname(__DIR__) . '/app/vistas/formulario_cliente.php'; ?></article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
