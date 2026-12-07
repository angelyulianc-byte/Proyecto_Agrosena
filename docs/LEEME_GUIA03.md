# GUÍA 03 / 12 — Conexión PHP 8.5 ↔ PostgreSQL 18 con PDO

**NO vuelvas a ejecutar** los scripts `00` a `04` de la guía anterior. Se continúa sobre la misma base `crud` y las mismas seis tablas. Este proyecto no requiere Composer ni Laravel.

1. Comprueba que en PostgreSQL 18 existen `crud` y `adminadso` y las seis tablas.
2. Desde CMD entra con el superusuario `postgres` a la base `postgres`; ejecuta `database/09_crear_rol_crud_app.sql` **una sola vez**. Dentro de psql ejecuta `\password crud_app` para establecer la contraseña sin escribirla en el archivo SQL.
3. Conéctate como `adminadso` a `crud`; ejecuta `database/10_permisos_lectura.sql` **una sola vez**.
4. Prueba psql como `crud_app`; ejecuta `database/11_consultas_pdo_comparativas.sql`.
5. Copia `app/credenciales.local.ejemplo.php` a `app/credenciales.local.php`, escribe tu contraseña real y **no entregues ese último archivo**. Ambos permanecen fuera de `public/`.
6. En CMD ejecuta `C:\php85\php.exe -m` y comprueba `PDO` y `pdo_pgsql`. Si falta `pdo_pgsql`, actívalo en el `php.ini` que muestra `php --ini`, reinicia servidor local y vuelve a comprobar.
7. Ejecuta `probar_pdo_windows.bat` o `C:\php85\php.exe pruebas\probar_conexion.php`.
8. Ejecuta `iniciar_windows.bat`, abre `http://127.0.0.1:8000` y `http://127.0.0.1:8000/productos.php`.
9. Pulsa **Actualizar resumen**. JavaScript consultará `GET /api/resumen.php` con `fetch()`.
10. Si quieres borrar archivos temporales, NO borres las tablas ni los registros existentes. Conserva `app/credenciales.local.php` solo en tu equipo local.

**Seguridad:** `crud_app` tiene solo `SELECT` sobre cinco tablas de esta etapa. No es superusuario y no accede a la tabla `usuarios`. No utilices `adminadso` como cuenta web. La aplicación aún no tiene inicio de sesión, por lo que **solo debe ejecutarse en localhost con datos ficticios**. Nunca subas credenciales o trazas de errores a repositorios.

## Continuidad
- Guía 01: estructura y dashboard.
- Guía 02: base crud y seis tablas (se conservan).
- Guía 03: PDO, consultas de lectura y resumen dinámico.
- Guía 04: login; extender permisos mínimos para autenticar.
- Guías 05-12: dashboard, módulos, inventario y facturación.
