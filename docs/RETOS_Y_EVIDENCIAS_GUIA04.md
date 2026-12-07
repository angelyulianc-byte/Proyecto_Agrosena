# Retos y evidencias — Guía 04

1. Explica clase por clase qué hacen `password_hash`, `password_verify`, `session_start`, `session_regenerate_id`, `hash_equals`.
2. Captura `/login.php` desde pantalla móvil con herramientas del navegador.
3. Prueba 3 correos erróneos y explica por qué el mensaje es genérico.
4. Abre `/index.php` sin iniciar sesión; documenta la redirección.
5. Desde una sesión no autenticada solicita `/api/resumen.php` y anota el código HTTP 401.
6. Verifica `SELECT` de `crud_app` y ausencia de `INSERT` sobre `public.usuarios`.
7. Prueba token CSRF inválido en el formulario usando herramientas de desarrollo.
8. Inicia sesión, consulta el inventario, cierra sesión y comprueba la protección.
9. Explica por qué no se debe guardar una contraseña en texto plano.
10. Propón dos mejoras que serían necesarias antes de publicar el sistema en Internet.
