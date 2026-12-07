# Guía N.º 4 — Acceso PHP y PostgreSQL

**Continuidad:** no ejecutar otra vez scripts 00 a 04 de la Guía N.º 2.

## 1. Verificar la base

En CMD: `psql -h 127.0.0.1 -p 5432 -U adminadso -d crud`.
Dentro de psql: `\dt public.*` y `SELECT id, correo, rol, activo FROM public.usuarios;`.
No borrar el usuario demo inactivo (se utiliza en la factura ficticia).

## 2. Dar permiso de consulta a crud_app

Ejecutar como `adminadso` conectado a `crud`:

`psql -h 127.0.0.1 -p 5432 -U adminadso -d crud -v ON_ERROR_STOP=1 -f database\13_permisos_login.sql`

Debe informar `lee_usuarios=true` e `inserta_usuarios=false`.

## 3. Preparar conexión de la guía 3

Copiar `app\credenciales.local.ejemplo.php` como `app\credenciales.local.php` y poner la contraseña local de `crud_app`. Nunca colocar credenciales en `public`.

## 4. Crear el primer administrador SOLO por CMD

`C:\php85\php.exe scripts\crear_administrador.php`

Completar nombre, correo, clave de la cuenta y la contraseña del rol PostgreSQL `adminadso`. En este ejercicio las entradas son visibles en CMD: **no proyectar la pantalla al ingresarlas**. El script no queda expuesto a Internet porque está fuera de `public/`.

## 5. Iniciar y comprobar

`iniciar_windows.bat` o `C:\php85\php.exe -S 127.0.0.1:8000 -t public`.

Visitar `http://127.0.0.1:8000/login.php`.

Comprobar: sin sesión /index.php redirige a /login.php; las API devuelven 401; una contraseña incorrecta no ingresa; la contraseña correcta permite ver panel/inventario; Salir impide volver a entrar sin autenticarse.

## 6. Límites del ejercicio

El sitio es **solo local**; usa HTTPS obligatorio en producción. El control de intentos es POR SESIÓN y no sustituye la limitación centralizada por cuenta/IP. No hay restablecimiento de contraseñas, MFA ni recuperación de cuenta, que se estudiarán posteriormente. No está destinado a publicarse directamente en Internet.
