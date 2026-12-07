<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/config.php';
require_once dirname(__DIR__) . '/app/funciones.php';
require_once dirname(__DIR__) . '/app/autenticacion.php';
require_once dirname(__DIR__) . '/app/facturas_historial.php';
require_once dirname(__DIR__) . '/app/qr_codigo.php';
require_once dirname(__DIR__) . '/app/verificacion_factura.php';

$paginaActiva = 'historial';
$tituloPagina = 'Detalle de factura';
$subtituloPagina = 'Guía 11 · Vista de impresión y PDF';
$factura = null;
$aviso = '';
$id = false;
$qrN = $_GET['n'] ?? null;
$qrC = $_GET['c'] ?? null;
$modoQr = $qrN !== null && $qrC !== null;

if ($modoQr) {
    // Visitante que llega por el QR: no tiene sesión, entra solo si la firma es válida.
    $usuario = ['id' => 0, 'nombre' => 'Verificación por QR', 'correo' => '', 'rol' => 'administrador'];
    try {
        $pdo = conectarPDO();
        $claveV = claveVerificacionQr();
        $ok = $claveV !== null ? verificarFactura($pdo, $qrN, $qrC, $claveV) : null;
        if ($ok === null) {
            http_response_code(403);
            $aviso = 'Código de verificación no válido. Esta factura no se pudo autenticar.';
        } else {
            $q = $pdo->prepare('SELECT id FROM public.facturas WHERE numero = :n LIMIT 1');
            $q->execute([':n' => $ok['numero']]);
            $id = (int)$q->fetchColumn();
        }
    } catch (Throwable $e) {
        error_log('QR detalle no disponible [' . get_class($e) . '].');
        http_response_code(503);
        $aviso = 'No fue posible consultar la factura en este momento.';
    }
} else {
    $usuario = exigirAcceso();
    $idTexto = $_GET['id'] ?? null;
    $id = is_string($idTexto) ? filter_var($idTexto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    if ($id === false || $id === null) {
        http_response_code(400);
        $aviso = 'El identificador de la factura no es válido.';
    }
}

if ($aviso === '' && $id !== false && $id !== null) {
    try {
        $factura = obtenerFactura(conectarPDO(), (int)$id, $usuario);
        if ($factura === null) {
            http_response_code(404);
            $aviso = 'Factura no encontrada o sin permiso para consultarla.';
        }
    } catch (Throwable $e) {
        error_log('Guía 11: detalle no disponible [' . get_class($e) . '].');
        http_response_code(503);
        $aviso = 'No fue posible consultar la factura. Revisa la conexión.';
    }
}
require dirname(__DIR__) . '/app/vistas/encabezado.php';
?>
<div class="no-imprimir d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <a href="/historial_facturas.php" class="btn btn-outline-secondary">← Volver al historial</a>
  <?php if ($factura !== null): ?>
    <button type="button" class="btn btn-primary" id="botonImprimirFactura" onclick="window.print()">Imprimir / Guardar como PDF</button>
  <?php endif; ?>
</div>
<?php if ($aviso !== ''): ?>
  <div class="alert alert-warning" role="alert"><?= escapar($aviso) ?></div>
<?php elseif ($factura !== null): ?>
<article class="comprobante-impresion surface-card">
  <header class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3">
    <div>
      <div class="comprobante-marca">ADSO · SISTEMA DE VENTAS</div>
      <h1 class="h4 mb-1">Comprobante académico</h1>
      <p class="text-body-secondary small mb-0">Proyecto formativo · No válido como factura electrónica DIAN</p>
    </div>
    <div class="text-md-end">
      <div class="small text-body-secondary">Número de práctica</div>
      <div class="h5 mb-1"><?= escapar((string)$factura['numero']) ?></div>
      <span class="badge text-bg-secondary"><?= escapar((string)$factura['estado']) ?></span>
    </div>
  </header>
  <hr>
  <div class="row g-3 mb-4">
    <div class="col-12 col-md-6"><div class="etiqueta-comprobante">Cliente</div>
      <div class="fw-semibold"><?= escapar((string)$factura['cliente']) ?></div>
      <div>Documento: <?= escapar((string)$factura['documento']) ?></div>
      <?php if ($factura['correo'] !== null && $factura['correo'] !== ''): ?><div><?= escapar((string)$factura['correo']) ?></div><?php endif; ?>
      <?php if ($factura['telefono'] !== null && $factura['telefono'] !== ''): ?><div><?= escapar((string)$factura['telefono']) ?></div><?php endif; ?>
      <?php if ($factura['direccion'] !== null && $factura['direccion'] !== ''): ?><div><?= escapar((string)$factura['direccion']) ?></div><?php endif; ?>
    </div>
    <div class="col-12 col-md-6 text-md-end"><div class="etiqueta-comprobante">Emisión / responsable</div>
      <div><?= escapar(fechaLocalFactura((string)$factura['fecha'])) ?> (Colombia)</div>
      <div><?= escapar((string)$factura['vendedor']) ?></div>
      <div class="small text-body-secondary">ID interno: <?= (int)$factura['id'] ?></div>
    </div>
  </div>
  <div class="table-responsive">
    <table class="table align-middle tabla-comprobante">
      <thead><tr><th>Código</th><th>Producto</th><th class="text-end">Cantidad</th><th class="text-end">Precio histórico</th><th class="text-end">Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($factura['lineas'] as $linea): ?>
          <tr>
            <td><?= escapar((string)$linea['producto_codigo']) ?></td>
            <td><?= escapar((string)$linea['producto_nombre']) ?></td>
            <td class="text-end"><?= (int)$linea['cantidad'] ?></td>
            <td class="text-end text-nowrap"><?= escapar(pesosHistorial((string)$linea['precio_unitario'])) ?></td>
            <td class="text-end text-nowrap"><?= escapar(pesosHistorial((string)$linea['subtotal_linea'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
    <div class="d-flex justify-content-between align-items-start mt-4">

  <?php
  $claveQr = claveVerificacionQr();
  if ($claveQr !== null):
      $codigoQr = codigoVerificacionFactura((int)$factura['id'], (string)$factura['numero'], (string)$factura['total'], $claveQr);
      $enlaceQr = enlaceVerificacionFactura((string)$factura['numero'], $codigoQr);
  ?>
  <div class="text-center">
    <div style="width:150px;background:#fff;padding:4px;">
      <?= qrSvg($enlaceQr, 'QR de verificación de la factura ' . (string)$factura['numero']) ?>
    </div>
    <p class="small mt-2 mb-0" style="max-width:150px;">Escanee para verificar la autenticidad de esta factura</p>
  </div>
  <?php endif; ?>

  <dl class="comprobante-totales">
    <div><dt>Subtotal</dt><dd><?= escapar(pesosHistorial((string)$factura['subtotal'])) ?></dd></div>
    <div><dt>Impuesto de práctica</dt><dd><?= escapar(pesosHistorial((string)$factura['impuesto'])) ?></dd></div>
    <div class="total"><dt>Total</dt><dd><?= escapar(pesosHistorial((string)$factura['total'])) ?></dd></div>
  </dl>

  </div>
  <footer class="comprobante-nota">
    Documento académico de práctica, sin validez tributaria. El número de factura no es un consecutivo autorizado.
    Los precios unitarios corresponden a los guardados al emitir la factura.
  </footer>
</article>
<div class="no-imprimir alert alert-info mt-3" role="note">
  Para exportar, pulsa <strong>Imprimir / Guardar como PDF</strong>, elige <strong>Guardar como PDF</strong>
  o <strong>Microsoft Print to PDF</strong> en tu navegador y guarda el archivo.
  Esta operación no modifica registros en PostgreSQL.
</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/app/vistas/pie.php'; ?>
