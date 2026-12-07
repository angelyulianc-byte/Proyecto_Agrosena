<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/clientes.php';

$usuario = exigirAcceso();
$esAdmin = $usuario['rol'] === 'administrador';
$paginaActiva = 'clientes';
$tituloPagina = 'Gestión de clientes';
$subtituloPagina = 'Guía 08 · CREATE, READ, UPDATE y estado';
$texto = $_GET['q'] ?? '';
if (!is_string($texto)) $texto = '';
$texto = trim($texto);
$estado = $_GET['estado'] ?? 'activos';
if (!is_string($estado) || !in_array($estado, ['activos','inactivos','todos'], true)) $estado = 'activos';
if (!$esAdmin) $estado = 'activos';
$flash = $_SESSION['cliente_flash'] ?? '';
unset($_SESSION['cliente_flash']);
if (!is_string($flash)) $flash = '';
$clientes = [];
$error = '';
try {
    $clientes = buscarClientes(conectarPDO(), $texto, $estado);
} catch (InvalidArgumentException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    error_log('Guía 08: consulta de clientes no disponible.');
    $error = 'No se pudo consultar la lista. Verifica PostgreSQL y los permisos.';
}
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<section class="hero-panel d-flex flex-column flex-md-row justify-content-between gap-3 align-items-md-center">
  <div><span class="hero-eyebrow">GUÍA 08 · GESTIÓN DE CLIENTES</span>
    <h1 class="h3 mt-2">Directorio de clientes</h1>
    <p class="hero-description mb-0">Registra, busca y modifica clientes sin perder sus relaciones con facturas.</p></div>
  <?php if ($esAdmin): ?><a class="btn btn-light fw-semibold" href="/nuevo_cliente.php">+ Nuevo cliente</a><?php endif; ?>
</section>
<?php if ($flash !== ''): ?><div class="alert alert-success mt-3" role="status"><?= escapar($flash) ?></div><?php endif; ?>
<article class="surface-card mt-4" aria-labelledby="tituloTablaClientes">
  <div class="section-heading"><div><p class="section-eyebrow">DIRECTORIO</p>
    <h2 class="h5 mb-0" id="tituloTablaClientes">Buscar y administrar</h2></div><span class="soft-tag">PDO + Bootstrap</span></div>
  <form id="formBuscarClientes" action="/clientes.php" method="get" class="row g-2 align-items-end">
    <div class="col-12 col-md-<?= $esAdmin ? '5' : '9' ?>">
      <label class="form-label" for="buscarCliente">Nombre o documento</label>
      <input class="form-control" id="buscarCliente" name="q" type="search" maxlength="60"
         value="<?= escapar($texto) ?>" placeholder="Ej.: ADSO-9001 o Cliente">
    </div>
    <?php if ($esAdmin): ?><div class="col-12 col-md-4">
      <label class="form-label" for="estadoCliente">Estado</label>
      <select class="form-select" id="estadoCliente" name="estado">
        <?php foreach (['activos'=>'Activos','inactivos'=>'Inactivos','todos'=>'Todos'] as $valor=>$etiqueta): ?>
          <option value="<?= $valor ?>" <?= $estado === $valor ? 'selected' : '' ?>><?= $etiqueta ?></option>
        <?php endforeach; ?>
      </select>
    </div><?php endif; ?>
    <div class="col-12 col-md-3 d-grid"><button type="submit" class="btn btn-primary">Buscar</button></div>
  </form>
  <?php if ($error !== ''): ?><div role="alert" class="alert alert-warning mt-3"><?= escapar($error) ?></div><?php endif; ?>
  <div class="d-flex flex-wrap justify-content-between gap-2 my-3">
    <small class="text-body-secondary" id="cantidadClientes"><?= count($clientes) ?> resultados (máximo 30)</small>
    <small class="text-body-secondary" id="estadoBuscarClientes" role="status" aria-live="polite">También funciona sin JavaScript.</small>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle" aria-label="Resultados de clientes">
      <thead><tr><th>Documento</th><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Estado</th><?php if ($esAdmin): ?><th>Acciones</th><?php endif; ?></tr></thead>
      <tbody id="tablaClientes" data-admin="<?= $esAdmin ? '1' : '0' ?>">
      <?php foreach ($clientes as $cliente): ?>
        <?php $activo = in_array($cliente['activo'], [true, 't', '1', 1], true); ?>
        <tr>
          <td class="fw-semibold"><?= escapar((string)$cliente['documento']) ?></td>
          <td><?= escapar((string)$cliente['nombre']) ?></td>
          <td><?= escapar((string)($cliente['correo'] ?? '—')) ?></td>
          <td><?= escapar((string)($cliente['telefono'] ?? '—')) ?></td>
          <td><span class="badge text-bg-<?= $activo ? 'success' : 'secondary' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span></td>
          <?php if ($esAdmin): ?><td><div class="d-flex flex-wrap gap-1">
            <a class="btn btn-sm btn-outline-primary" href="/editar_cliente.php?id=<?= (int)$cliente['id'] ?>">Editar</a>
            <a class="btn btn-sm btn-outline-<?= $activo ? 'warning' : 'success' ?>" href="/estado_cliente.php?id=<?= (int)$cliente['id'] ?>"><?= $activo ? 'Desactivar' : 'Reactivar' ?></a>
          </div></td><?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$clientes): ?><tr><td colspan="<?= $esAdmin ? '6' : '5' ?>" class="text-body-secondary py-3">No hay clientes para mostrar.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <p class="small text-body-secondary mt-3 mb-0">La búsqueda muestra hasta 30 clientes por consulta. No uses datos de personas reales en el laboratorio.</p>
</article>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
