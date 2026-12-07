# Actividades y evidencias - Guía 06

**Diez actividades guiadas**

1. Comprueba `php -v` y `php -m | findstr /I pdo_pgsql`.
2. Ejecuta la consulta de permisos y explica SELECT frente a INSERT.
3. Dibuja cómo viajan los datos: formulario -> PHP -> PDO -> PostgreSQL.
4. Registra un producto con código y precio válidos.
5. Comprueba con SELECT que PostgreSQL lo guardó.
6. Busca el producto por nombre con el formulario GET.
7. Comprueba la búsqueda dinámica usando fetch y describe la respuesta JSON.
8. Repite el código y observa el mensaje de UNIQUE.
9. Envía stock negativo y precio 0, justifica el rechazo.
10. Abre el registro sin sesión y con usuario vendedor, documenta el control de acceso.

**Retos autónomos:** agrega tres productos, uno con stock 0. Busca por nombre parcial. Explica por qué `precio` permanece como cadena hasta que PostgreSQL lo convierte a NUMERIC. Desactiva JS y demuestra el envío POST.

**Evidencias sugeridas:** capturas de terminal de PHP, comprobación del rol, formulario, validación fallida, INSERT correcto, SELECT, listado y explicación oral.
