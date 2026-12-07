-- GUÍA 09: CONSULTAS DE SOLO LECTURA. NO CREA FACTURAS.
-- Ejecutar conectado a crud con psql o en pgAdmin, sin modificar datos.

-- 1. Clientes que el vendedor puede seleccionar.
SELECT id, documento, nombre
FROM public.clientes
WHERE activo = TRUE
ORDER BY nombre LIMIT 20;

-- 2. Productos disponibles, con precio exacto y stock.
SELECT id, codigo, nombre, precio, stock
FROM public.productos
WHERE activo = TRUE AND stock > 0
ORDER BY nombre LIMIT 20;

-- 3. Búsqueda de producto por nombre o código.
SELECT id, codigo, nombre, precio, stock
FROM public.productos
WHERE activo = TRUE AND stock > 0
  AND (nombre ILIKE '%mouse%' OR codigo ILIKE '%mouse%')
ORDER BY nombre LIMIT 20;

-- 4. Comprobación: las facturas existentes no se crean ni modifican en la Guía 09.
SELECT COUNT(*) AS facturas_antes_despues FROM public.facturas;
SELECT COUNT(*) AS detalles_antes_despues FROM public.detalle_factura;

-- 5. Comprender cómo se relacionarán las tablas en la Guía 10.
-- Solo consulta; no usa INSERT/UPDATE/DELETE.
SELECT f.numero, c.nombre AS cliente, u.nombre AS responsable, f.total
FROM public.facturas f
JOIN public.clientes c ON f.cliente_id = c.id
JOIN public.usuarios u ON f.usuario_id = u.id
ORDER BY f.fecha DESC LIMIT 10;
