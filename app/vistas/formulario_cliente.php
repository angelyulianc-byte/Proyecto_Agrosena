<?php
/** Fragmento compartido por nuevo_cliente.php y editar_cliente.php.
 * Variables esperadas: $accion, $etiquetaBoton, $valores, $errores y $idCliente.
 */
declare(strict_types=1);
?>
<?php if ($errores): ?>
  <div class="alert alert-warning" role="alert">
    Corrige los datos: <?= escapar(implode(' ', array_filter(array_values($errores), 'is_string'))) ?>
  </div>
<?php endif; ?>
<form action="<?= escapar($accion) ?>" method="post" class="row g-3" id="formCliente">
  <input type="hidden" name="csrf" value="<?= escapar(tokenCsrf()) ?>">
  <?php if ($idCliente !== null): ?>
    <input type="hidden" name="id" value="<?= (int)$idCliente ?>">
  <?php endif; ?>
  <div class="col-12 col-md-5">
    <label for="documento" class="form-label">Documento *</label>
    <input type="text" id="documento" name="documento" class="form-control" required
      maxlength="30" pattern="[A-Za-z0-9-]{5,30}" autocomplete="off"
      value="<?= escapar((string)($valores['documento'] ?? '')) ?>"
      placeholder="Ej.: ADSO-9001">
    <div class="form-text">Entre 5 y 30 letras, números o guiones. Debe ser único.</div>
  </div>
  <div class="col-12 col-md-7">
    <label for="nombre" class="form-label">Nombre completo *</label>
    <input type="text" id="nombre" name="nombre" class="form-control" required
      maxlength="120" autocomplete="name"
      value="<?= escapar((string)($valores['nombre'] ?? '')) ?>" placeholder="Ej.: Cliente de práctica">
  </div>
  <div class="col-12 col-md-6">
    <label for="correo" class="form-label">Correo (opcional)</label>
    <input type="email" id="correo" name="correo" class="form-control"
      maxlength="150" autocomplete="email"
      value="<?= escapar((string)($valores['correo'] ?? '')) ?>" placeholder="cliente@example.test">
  </div>
  <div class="col-12 col-md-6">
    <label for="telefono" class="form-label">Teléfono (opcional)</label>
    <input type="tel" id="telefono" name="telefono" class="form-control"
      maxlength="30" autocomplete="tel"
      value="<?= escapar((string)($valores['telefono'] ?? '')) ?>" placeholder="3000000000">
  </div>
  <div class="col-12">
    <label for="direccion" class="form-label">Dirección (opcional)</label>
    <textarea id="direccion" name="direccion" class="form-control" rows="2" maxlength="500"
      placeholder="Dirección ficticia para prácticas"><?= escapar((string)($valores['direccion'] ?? '')) ?></textarea>
  </div>
  <div class="col-12">
    <div class="alert alert-info small mb-0">Utiliza exclusivamente datos inventados. Los datos reales de clientes requieren controles de privacidad adicionales.</div>
  </div>
  <div class="col-12 d-flex flex-wrap gap-2">
    <button class="btn btn-primary" type="submit"><?= escapar($etiquetaBoton) ?></button>
    <a href="/clientes.php" class="btn btn-outline-secondary">Cancelar</a>
  </div>
</form>
