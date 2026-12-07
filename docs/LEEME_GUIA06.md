# Guía N.º 6 - CRUD productos I: CREATE y READ

Continuación de las guías 1-5. **No recrear la base `crud`**, el rol `adminadso`, ni sus 6 tablas; no borrar datos de ejemplo. Conserva `app/credenciales.local.php` de tu equipo.

## Ruta rápida Windows

1. Copiar el proyecto conservando las credenciales privadas y respaldando la carpeta anterior.
2. CMD: `cd /d C:\ADSO\crud_ventas_adso`.
3. Conectarse como administrador: `"C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -U adminadso -d crud -W`.
4. En psql ejecutar: `\i 'C:/ADSO/crud_ventas_adso/database/14_permisos_create_productos.sql'`. No repetir los scripts de creación.
5. Ejecutar `C:\php85\php.exe -S 127.0.0.1:8000 -t public` desde la carpeta raíz del proyecto.
6. Abrir `http://127.0.0.1:8000/login.php`, iniciar sesión como `administrador`, ir a Inventario y pulsar **Nuevo producto**.
7. Registrar `LAP-004`, `Portátil ADSO`, descripción opcional, precio `2800000.00`, stock `4`.
8. Buscarlo en el inventario y verificar desde psql: `SELECT id,codigo,nombre,precio,stock FROM public.productos WHERE codigo='LAP-004';`.

## Archivos nuevos
- `app/productos_registro.php`: validaciones y función de inserción PDO.
- `public/nuevo_producto.php`: formulario Bootstrap 5.3.
- `public/guardar_producto.php`: procesa POST, CSRF, rol y errores SQL.
- `database/14_permisos_create_productos.sql`: permisos mínimos.
- `database/15_consultas_create_read.sql`: prácticas.
- `pruebas/probar_validaciones_guia06.php`: casos sin PostgreSQL.

## Seguridad básica
- La creación requiere sesión activa y rol de aplicación `administrador`.
- `crud_app` solo necesita INSERT en columnas registrables y SELECT existente; no UPDATE ni DELETE.
- PDO usa parámetros nombrados y RETURNING id. La contraseña nunca va al código.
- Los nombres, precios y cantidades se validan en el servidor; los resultados se escapan al mostrar HTML.
- Los campos insertados son código, nombre, descripción, precio y stock. `id`, `activo` y `creado_en` usan valores automáticos de PostgreSQL.
- No usar el servidor de desarrollo de PHP en Internet.
- AJAX usa fetch; sin JavaScript se envía POST tradicional. El formulario valida y retorna errores.

## Comprobación pendiente
Pruebas de integración deben realizarse en Windows con PHP 8.5 + PDO_PGSQL y PostgreSQL 18. No asumir persistencia sin ejecutar la consulta SELECT en el aula.
