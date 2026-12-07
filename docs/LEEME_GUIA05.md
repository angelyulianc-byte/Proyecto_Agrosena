# Guía N.º 5 - Frontend y panel administrativo responsive

## Continuidad

Este paquete incluye los archivos acumulados de las guías 1 a 4. **No recrees** la base de datos `crud`, no vuelvas a cargar datos ficticios y no elimines usuarios. Se conserva `adminadso` como propietario y `crud_app` como usuario web de lectura.

## Instalación y ejecución (Windows)

1. Extrae el proyecto en `C:\ADSO\crud_ventas_adso`. Si ya trabajaste la guía 4, haz una copia de seguridad antes de actualizarlo.
2. Conserva tu archivo `app/credenciales.local.php` privado: no viene en el ZIP.
3. Abre CMD: `cd /d C:\ADSO\crud_ventas_adso`
4. Verifica: `C:\php85\php.exe -v` y `C:\php85\php.exe -m | findstr /I pdo_pgsql`.
5. Inicia el servidor: `C:\php85\php.exe -S 127.0.0.1:8000 -t public`.
6. Visita `http://127.0.0.1:8000/login.php`, ingresa con tu cuenta creada en la Guía 4.
7. En el panel pulsa «Actualizar cifras» y «Comprobar comunicación». Abre «Inventario» y prueba la búsqueda al escribir.

**Nuevos archivos**: `app/vistas/encabezado.php`, `app/vistas/pie.php`, `public/api/productos.php`.
**Archivos modificados**: `public/index.php`, `public/productos.php`, `public/assets/css/estilos.css`, `public/assets/js/app.js`, `app/consultas.php`.
**Sin modificaciones**: estructura de tablas, scripts SQL, usuarios existentes, autenticación y pantalla de login.

## Comportamiento responsive

- En pantallas de 992 px o más, el menú permanece visible a la izquierda.
- En pantallas menores, el menú aparece al pulsar el botón y se cierra con el control accesible.
- Las tarjetas cambian entre 1, 2 y 4 columnas según el ancho.
- Las tablas mantienen desplazamiento horizontal cuando se necesita.

## ¿Qué significa aquí «tiempo real»?

- La búsqueda usa `fetch()` con una pausa de 350 ms después de escribir.
- Los indicadores pueden actualizarse al hacer clic o cada 45 segundos con la pestaña visible.
- Esta técnica **no es WebSocket** ni actualización instantánea desde otros dispositivos.

## Advertencias

- El servidor PHP integrado es solo para aprendizaje local, no producción.
- Bootstrap 5.3.9 se carga desde CDN: requiere Internet.
- `public/api/productos.php` exige iniciar sesión antes de consultar.
- Este módulo **no** crea, edita ni elimina productos: eso llegará en las Guías 6 y 7.
- Todos los registros son de práctica; la facturación electrónica real es otro alcance.
