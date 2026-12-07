# Guía 11/12 — Historial, impresión y PDF

Se conserva el proyecto **crud_ventas_adso**, la base PostgreSQL **crud**, su propietario **adminadso**, la cuenta de conexión **crud_app** y las **seis tablas existentes**.

## Importante antes de instalar
1. Respalda la carpeta del proyecto y la base de datos. **No sobrescribas** `app/credenciales.local.php` ni archivos privados.
2. Extrae este ZIP como proyecto acumulado en `C:\ADSO\crud_ventas_adso`.
3. **No ejecutes** los SQL 00-04 ni 23: ya se desarrollaron en las guías anteriores.
4. La Guía 11 **no necesita GRANT nuevos**: en la Guía 03 se concedió SELECT sobre `facturas`, `clientes`, `usuarios` en Guía 04, `productos` y `detalle_factura`.
5. Verifica los permisos con el script `database/25_consultas_historial.sql`.

## Ejecutar
```cmd
cd /d C:\ADSO\crud_ventas_adso
C:\php85\php.exe -S 127.0.0.1:8000 -t public
```
Inicia sesión como en la Guía 04 y abre `http://127.0.0.1:8000/historial_facturas.php`.

## Flujo del usuario
1. Escribe el número de factura, nombre o documento.
2. Selecciona el estado y/o rango de fechas.
3. Pulsa Buscar. Se muestran diez registros por página.
4. Pulsa Ver factura para ver cliente, responsable y detalles.
5. Pulsa **Imprimir / Guardar como PDF**.
6. En el diálogo del navegador, selecciona **Guardar como PDF** o **Microsoft Print to PDF**.
7. Se genera el archivo en tu equipo, **no en PostgreSQL**.

## Archivos de esta guía
- `app/facturas_historial.php`: normalización de filtros, consultas PDO, detalle, formato de fechas y dinero.
- `public/historial_facturas.php`: filtros, tabla, paginación.
- `public/ver_factura.php`: comprobante imprimible y exportación nativa desde navegador.
- `public/assets/css/facturas_impresion.css`: estilos de pantalla y `@media print`.
- `app/vistas/encabezado.php`: nueva opción Historial en menú.
- `public/assets/js/facturacion.js`: enlace al comprobante tras guardar.
- `database/25_consultas_historial.sql`: seis consultas de comprobación (solo lectura).
- `pruebas/probar_filtros_guia11.php`: pruebas sin conexión BD.

## Pruebas sin PostgreSQL
```cmd
C:\php85\php.exe -l app\facturas_historial.php
C:\php85\php.exe pruebas\probar_filtros_guia11.php
```

## Límites pedagógicos
- La impresión y PDF dependen del navegador y la impresora virtual disponible; **no** existe generación PDF autónoma en PHP.
- Documento académico sin validez tributaria DIAN. No se incorporan firma, numeración autorizada ni XML electrónico.
- La tabla detalle conserva **precio histórico**, pero toma el **nombre actual** del producto. En una versión posterior se podría guardar el nombre histórico como instantánea, previa migración.
- Usuarios vendedores consultan **solo sus facturas**. Administradores pueden consultar las del sistema.
- La guía no añade anulaciones ni altera datos.
- El proyecto aún no tiene idempotencia persistente para resolver reintentos de guardado después de un corte de red.

## Fuentes oficiales
- https://www.postgresql.org/docs/18/sql-select.html
- https://www.postgresql.org/docs/18/queries-limit.html
- https://www.php.net/manual/es/pdo.prepared-statements.php
- https://getbootstrap.com/docs/5.3/components/pagination/
- https://developer.mozilla.org/es/docs/Web/API/Window/print
- https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_media_queries/Printing
