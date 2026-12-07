-- GUIA 08 | Consultas de aprendizaje SIN ALTERAR información.
-- Conectarse a crud (psql, usuario adminadso o crud_app).
\dt public.*
\d public.clientes
SELECT id, documento, nombre, correo, telefono, activo
FROM public.clientes ORDER BY nombre LIMIT 20;

-- Filtrar por documento o nombre sin modificar registros.
SELECT id, documento, nombre FROM public.clientes
WHERE nombre ILIKE '%ana%' OR documento ILIKE '%123%'
ORDER BY nombre LIMIT 20;

-- Relación entre clientes y facturas (sin exponer datos reales).
SELECT c.documento, c.nombre, f.numero, f.fecha, f.total
FROM public.clientes AS c
JOIN public.facturas AS f ON f.cliente_id = c.id
ORDER BY f.fecha DESC LIMIT 20;

SELECT c.id, c.nombre, COUNT(f.id) AS cantidad_facturas
FROM public.clientes AS c
LEFT JOIN public.facturas AS f ON f.cliente_id = c.id
GROUP BY c.id, c.nombre ORDER BY c.nombre;

-- Solo para el usuario administrador: consultar privilegios.
SELECT has_table_privilege('crud_app','public.clientes','DELETE') AS puede_delete;
