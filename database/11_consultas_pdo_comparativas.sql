-- GUÍA 03: probar conectado como crud_app a la base crud.
-- Todas son consultas de SOLO LECTURA.
SELECT current_database(), current_user;
SELECT id, codigo, nombre, precio, stock FROM public.productos
WHERE activo = TRUE ORDER BY nombre LIMIT 30;
SELECT COUNT(*) FROM public.clientes WHERE activo = TRUE;
SELECT COUNT(*) FROM public.facturas WHERE estado = 'emitida';
SELECT f.numero, c.nombre AS cliente, f.total
FROM public.facturas f
JOIN public.clientes c ON c.id = f.cliente_id
WHERE f.numero LIKE 'DEMO-%';
