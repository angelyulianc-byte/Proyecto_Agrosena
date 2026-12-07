# Guía N.º 7 — CRUD de productos II

Este proyecto ACUMULA los archivos de las guías 1–6. No cree otra vez `crud`, no repita los scripts de tablas y conserve la contraseña privada en `app/credenciales.local.php`.

## Instalación en Windows
1. Respalda la carpeta `C:\ADSO\crud_ventas_adso` y, si existen datos importantes, la base de práctica.
2. Copia el proyecto actualizado preservando `app/credenciales.local.php`.
3. CMD: `cd /d C:\ADSO\crud_ventas_adso`
4. Conéctate a PostgreSQL: `"C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -U adminadso -d crud -W`.
5. Dentro de psql ejecuta: `\i 'C:/ADSO/crud_ventas_adso/database/16_permisos_update_productos.sql'`
6. Verifica que `puede_borrar_fisicamente` es `f`.
7. Ejecuta: `C:\php85\php.exe -S 127.0.0.1:8000 -t public`.
8. Abre `http://127.0.0.1:8000/login.php` e ingresa como `administrador`.

## Qué aprenderás
- **UPDATE**: editar datos comerciales sin alterar las cantidades.
- **Stock**: entrada/salida con motivo, en una transacción PDO.
- **DELETE lógico**: `activo=false` preserva las referencias de facturación.
- **DELETE físico**: solo estudio en SQL, no disponible para `crud_app`.
- **Seguridad**: rol admin, CSRF, POST, validación en servidor y consulta preparada.

## Archivos nuevos
- `app/productos_edicion.php`: validar, editar, desactivar y ajustar.
- `public/editar_producto.php` y `public/actualizar_producto.php`: formulario y procesamiento.
- `public/ajustar_stock.php`: formulario para registrar un movimiento transaccional.
- `public/estado_producto.php`: pantalla de confirmación, desactivar o reactivar.
- `database/16_permisos_update_productos.sql`, `17_consultas_update_delete.sql`, `18_delete_simulacion_NO_EJECUTAR.sql`.
- `pruebas/probar_validaciones_guia07.php`: ejercicios automatizados, sin BD.

## Pruebas manuales con PostgreSQL
- Editar `TEC-001` y comprobar que conserva su ID y stock.
- Dar entrada +3 al producto y comprobar el stock y movimiento.
- Intentar salida mayor al stock y comprobar que no cambió la cantidad.
- Desactivar un producto facturado; comprobar que aparece en `estado=todos` y mantiene la factura.
- Reactivar el producto y verificar que vuelve a las búsquedas normales.
- Entrar como vendedor y comprobar que no tiene botones de edición.

## Próxima etapa
Guía 08: gestión de clientes; Guías 09–10: facturación y transacciones.
