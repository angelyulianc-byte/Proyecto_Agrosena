# Guía N.º 8 — Gestión de clientes (CREATE / READ / UPDATE / desactivación)

Continuidad real del proyecto `crud_ventas_adso`. **No se crean nuevas tablas ni bases.** Se mantienen `crud`, `adminadso` y el usuario PHP `crud_app`.

## Instalación sin perder datos

1. Respalda `C:\ADSO\crud_ventas_adso` y, si hay datos que quieres conservar, exporta la base de práctica. Nunca borres `crud`.
2. Copia los archivos de esta nueva versión sobre el proyecto anterior sin reemplazar `app/credenciales.local.php` (la contraseña privada no viene en el ZIP).
3. Desde **CMD de Windows**:

   ```cmd
   cd /d C:\ADSO\crud_ventas_adso
   C:\php85\php.exe -v
   C:\php85\php.exe pruebas\probar_validaciones_guia08.php
   ```

4. Conéctate a PostgreSQL 18 con el propietario:

   ```cmd
   "C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -U adminadso -d crud -W
   ```

5. **Dentro de psql**, no en CMD:

   ```psql
   \i 'C:/ADSO/crud_ventas_adso/database/19_permisos_clientes.sql'
   \i 'C:/ADSO/crud_ventas_adso/database/20_consultas_clientes.sql'
   ```

6. Inicia el servidor web:

   ```cmd
   C:\php85\php.exe -S 127.0.0.1:8000 -t public
   ```

7. Entra a `http://127.0.0.1:8000/login.php` con la cuenta administrativa creada en la Guía 4.
8. Abre `Clientes`, crea un cliente ficticio `ADSO-9001`, busca por nombre/documento, edítalo, desactívalo y reactívalo.

## SQL y permisos

`19_permisos_clientes.sql` concede **SELECT**, `INSERT` en las cinco columnas de captura y `UPDATE` solo en las seis columnas de edición/estado. **NO** habilita `DELETE`.

`20_consultas_clientes.sql` únicamente lee datos, incluyendo un `JOIN` de clientes y facturas.

`21_practica_rollback_clientes.sql` crea un cliente ficticio dentro de `BEGIN` y lo deshace con `ROLLBACK`. No deja datos persistidos.

## Seguridad

- Acceso administrativo a formularios de escritura y mensajes seguros ante errores.
- POST y token CSRF para cambios. GET se usa solo para consultar/abrir confirmación.
- Validaciones en PHP y restricciones SQL (`UNIQUE` de documento) para evitar duplicados.
- PDO con parámetros, escapado HTML y renderizado JS con `textContent`.
- Desactivación (`activo = false`) conserva referencias con facturas; no se ofrece borrado físico.
- Datos ficticios: no recolectar documentos, correos ni direcciones de personas reales.

## Archivos de esta etapa

- `app/clientes.php`: validaciones y consultas PDO.
- `app/vistas/formulario_cliente.php`: formulario compartido y accesible.
- `public/clientes.php`, `nuevo_cliente.php`, `guardar_cliente.php`, `editar_cliente.php`, `actualizar_cliente.php`, `estado_cliente.php`.
- `public/api/clientes.php`: API de búsqueda protegida.
- `public/assets/js/clientes.js`: búsqueda dinámica con respaldo GET.
- `database/19_permisos_clientes.sql`, `20_consultas_clientes.sql`, `21_practica_rollback_clientes.sql`.
- `pruebas/probar_validaciones_guia08.php`: pruebas sin PostgreSQL.

## Próxima guía

Guía 9: facturación I (interfaz de selección de clientes y productos). Sin guardar facturas todavía.
