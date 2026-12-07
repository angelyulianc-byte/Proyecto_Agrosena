# Continuidad del proyecto — DOCE GUÍAS
Guía 01: infraestructura, panel Bootstrap, primera API JSON.
Guía 02: `crud`, `adminadso`, seis tablas relacionadas y datos de práctica.
Guía 03: `crud_app` con SELECT limitado, conexión PDO, listados y API de cifras.
Guía 04: cuenta inicial por CMD con adminadso; permiso SELECT usuarios para crud_app; login, sesiones, logout y protección de API/páginas.
Guía 05: navegación y dashboard administrativo autenticado.
Guías 06-07: CRUD productos; incorporar permisos INSERT/UPDATE/DELETE/USAGE secuencias necesarios.
Guía 08: CRUD clientes y permisos correspondientes.
Guías 09-11: facturación transaccional, historial e impresión.
Guía 12: cierre, pruebas y seguridad integral.

No borrar bases, no crear copias incompatibles, no cambiar los nombres de tablas.

Guía 06: registro CREATE con nuevo_producto.php, guardar_producto.php; READ desde productos.php. Sin cambios al modelo de BD; solo GRANT INSERT columnas de productos.


## Guía 07: UPDATE y DELETE lógico
- La base `crud` y seis tablas permanecen iguales; conservar credenciales privadas.
- Ejecutar solo `database/16_permisos_update_productos.sql` como `adminadso`.
- Nuevas páginas: editar_producto.php, actualizar_producto.php, estado_producto.php y ajustar_stock.php.
- `public/productos.php` filtra activos, inactivos o todos (solo administrador).
- `crud_app` tiene UPDATE solo en columnas seleccionadas de productos e INSERT solo en movimientos_inventario. No tiene DELETE.
- NO borrar físicamente productos facturados ni eliminar su trazabilidad.
- Guía 08 gestionará clientes; Guía 09-10 facturación e integración de inventario.


## Guía 08 - Gestión de clientes
Se conservan seis tablas. Archivos nuevos: app/clientes.php, vistas/formulario_cliente.php, rutas public/clientes*, API, JS y SQL 19-21. El menú Clientes ahora está habilitado. La Guía 09 usará solo clientes activos al facturar.


## Guía 11: historial, detalle e impresión/PDF
No cambia tablas ni GRANT; reutiliza permisos SELECT anteriores. Vendedor ve sus facturas; administrador ve todas. PDF se obtiene por la impresora virtual del navegador, sin nueva dependencia ni requisito fiscal.
