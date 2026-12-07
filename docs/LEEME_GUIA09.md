# Guía 09 / 12 - Facturación I: interfaz dinámica

Este ZIP continúa exactamente el proyecto de la Guía 08, conservando `crud`, `adminadso`, `crud_app` y las 6 tablas. **No ejecutar los scripts de creación de la base ni de tablas otra vez.**

## Instalación segura

1. Respaldar el proyecto y, si se desea, la base de datos `crud`.
2. Extraer el ZIP y copiar la carpeta `crud_ventas_adso` sobre la anterior, manteniendo `app/credenciales.local.php` sin modificar.
3. Confirmar las herramientas desde CMD:

```cmd
cd /d C:\ADSO\crud_ventas_adso
C:\php85\php.exe -v
C:\php85\php.exe -m
```

4. No se necesita ejecutar ningún GRANT adicional. `crud_app` ya dispone de `SELECT` en `clientes` y `productos` por las guías anteriores.
5. Iniciar servidor local:

```cmd
C:\php85\php.exe -S 127.0.0.1:8000 -t public
```

6. Abrir `http://127.0.0.1:8000/login.php`, autenticarse y hacer clic en **Facturación**.
7. Buscar un cliente activo; seleccionar productos disponibles y cambiar cantidades.
8. Verificar el importe y usar **Ver datos que se enviarán en la Guía 10**.
9. Confirmar que **Guardar factura** está deshabilitado y que no se han añadido facturas a PostgreSQL.

## Archivos nuevos

- `app/facturacion_consultas.php`: consultas PDO parametrizadas, solo SELECT.
- `public/api/catalogo_facturacion.php`: API GET autenticada para clientes y productos.
- `public/facturacion.php`: pantalla Bootstrap responsive.
- `public/assets/js/facturacion_calculos.js`: cálculos en centavos y restricciones; probado con Node.
- `public/assets/js/facturacion.js`: búsqueda `fetch`, selección, líneas, totales y JSON preliminar.
- `public/assets/css/facturacion.css`: estilos del módulo.
- `database/22_consultas_facturacion_I.sql`: consultas de solo lectura.
- `pruebas/probar_calculos_guia09.js` y `pruebas/probar_consultas_guia09.php`: pruebas independientes.

## Diferencias entre esta guía y la próxima

- G09: vista previa local en memoria, navegación dinámica, **sin guardar**.
- G10: revalidación de cliente, productos y precios en PHP, control de concurrencia de stock, transacciones SQL, facturas y detalle reales.
- El 0 % de impuesto se utiliza únicamente como ejemplo matemático, NO como determinación tributaria/DIAN.

## Seguridad

Autenticación y 401 en API; PDO SELECT; datos de salida mínimos; JSON; `textContent` en JS; controles de cantidades. No se permite POST al API y no se conceden INSERT/UPDATE sobre facturas. Los precios y existencias serán validados nuevamente en el servidor en la Guía 10.
