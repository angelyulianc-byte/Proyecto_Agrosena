# Retos y evidencias de la Guía 10

## Diez ejercicios prácticos
1. Verifica `\dt` y `\d public.facturas` sin alterar tablas.
2. Ejecuta `23_permisos_facturacion.sql` y registra los privilegios esperados t, t, t, t, f.
3. Comprueba que el formulario de facturación se abre únicamente autenticado.
4. Envía una factura con cliente activo y dos productos distintos; conserva el número retornado.
5. Consulta `facturas` y comprueba `subtotal + impuesto = total`.
6. Consulta `detalle_factura` y comprueba `cantidad * precio_unitario`.
7. Consulta `movimientos_inventario`: debe existir una salida por cada línea.
8. Consulta `productos`: debe haber disminuido exactamente la cantidad facturada.
9. Intenta facturar más stock que el disponible: no deben quedar cambios parciales.
10. Intenta repetir un `producto_id` en el JSON: PHP debe rechazar la solicitud.

## Retos independientes
- Explica qué problema resuelve `FOR UPDATE` en dos sesiones simultáneas.
- Comprueba que cambiar el precio en JavaScript no cambia el precio del servidor.
- Cambia el estado de un cliente a inactivo y justifica por qué su factura no se guarda.
- Demuestra con `BEGIN`, `UPDATE` y `ROLLBACK` que la transacción revierte el ajuste.
- Investiga por qué una caída de red tras `COMMIT` exige controlar solicitudes duplicadas.

## Lista de chequeo
- [ ] Ingreso con login real de Guía 04.
- [ ] Los permisos de crud_app están verificados.
- [ ] La pantalla muestra totales provisionales.
- [ ] El JSON enviado no incluye precio ni subtotal.
- [ ] La API rechaza 401 sin autenticación y 419 sin CSRF.
- [ ] La factura existe en PostgreSQL y está en estado emitida.
- [ ] Detalles, salidas y stock coinciden con los productos facturados.
- [ ] Un error cancela la transacción; no hay cambios a medias.
- [ ] El aprendiz reconoce que no es facturación DIAN.
- [ ] Se entrega evidencia antes/después y capturas de SQL Shell.
