<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/clientes.php';
$usuario = exigirAcceso();
if ($usuario['rol'] !== 'administrador') { http_response_code(403); exit('Acceso restringido.'); }
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($metodo, ['GET','POST'], true)) { http_response_code(405); header('Allow: GET, POST'); exit('Método no permitido.'); }
if ($metodo === 'POST' && !csrfValido($_POST['csrf'] ?? null)) { http_response_code(419); exit('Token CSRF inválido.'); }
$id = idClienteValido($metodo === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));
if ($id === null) { http_response_code(400); exit('Identificador inválido.'); }
try { $cliente = obtenerCliente(conectarPDO(), $id); }
catch (Throwable $e) { error_log('G08: consulta de estado cliente.'); http_response_code(503); exit('Consulta no disponible.'); }
if ($cliente === null) { http_response_code(404); exit('Cliente no encontrado.'); }
$activo = in_array($cliente['activo'], [true, 't', '1', 1], true);
if ($metodo === 'POST') {
    $esperado = $_POST['estado_anterior'] ?? null;
    if (!is_string($esperado) || $esperado !== ($activo ? '1' : '0')) {
        http_response_code(409); exit('El estado cambió. Regresa al listado.');
    }
    try {
        $resultado = cambiarEstadoCliente(conectarPDO(), $id, $activo);
        if ($resultado === null) { http_response_code(409); exit('Estado cambiado en otra petición.'); }
        $_SESSION['cliente_flash'] = $activo ? 'Cliente desactivado sin borrar sus facturas.' : 'Cliente reactivado.';
        header('Location: /clientes.php?estado=todos', true, 303); exit;
    } catch (Throwable $e) {
        error_log('G08: no se pudo cambiar estado del cliente.');
        http_response_code(503); exit('No fue posible cambiar el estado.');
    }
}
$paginaActiva = 'clientes';
$tituloPagina = $activo ? 'Desactivar cliente' : 'Reactivar cliente';
$subtituloPagina = 'Guía 08 · Confirmación';
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel"><span class="hero-eyebrow">GUÍA 08 · ESTADO</span>
  <h1 class="h3 mt-2"><?= $activo ? '¿Desactivar cliente?' : '¿Reactivar cliente?' ?></h1>
  <p class="hero-description mb-0">La desactivación conserva el cliente y las relaciones con sus facturas.</p>
</section>
<article class="surface-card mt-4">
  <dl class="row mb-3"><dt class="col-sm-4">Documento</dt><dd class="col-sm-8"><?= escapar((string)$cliente['documento']) ?></dd>
    <dt class="col-sm-4">Nombre</dt><dd class="col-sm-8"><?= escapar((string)$cliente['nombre']) ?></dd></dl>
  <form class="d-flex gap-2 flex-wrap" action="/estado_cliente.php" method="post">
    <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="estado_anterior" value="<?= $activo ? '1' : '0' ?>">
    <button class="btn <?= $activo ? 'btn-warning' : 'btn-success' ?>" type="submit"><?= $activo ? 'Sí, desactivar' : 'Sí, reactivar' ?></button>
    <a class="btn btn-outline-secondary" href="/clientes.php?estado=todos">Cancelar</a>
  </form>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
