-- GUIA 11 - LEER factura, cliente y detalle desde la base crud.
-- Ejecutar conectado a crud. NO modifica tablas ni registros.

-- 1) Últimas facturas registradas.
SELECT f.id, f.numero, f.fecha, f.estado, c.nombre AS cliente, f.total
FROM public.facturas f
INNER JOIN public.clientes c ON c.id = f.cliente_id
ORDER BY f.fecha DESC, f.id DESC LIMIT 10;

-- 2) Todas las facturas emitidas de noviembre 2026 (hora Colombia).
SELECT f.numero, f.fecha, f.total
FROM public.facturas f
WHERE f.estado = 'emitida'
AND (f.fecha AT TIME ZONE 'America/Bogota')::date
    BETWEEN DATE '2026-11-01' AND DATE '2026-11-30'
ORDER BY f.fecha DESC, f.id DESC;

-- 3) Unir factura + cliente + responsable.
SELECT f.numero, c.nombre AS cliente, u.nombre AS responsable, f.total
FROM public.facturas f
JOIN public.clientes c ON c.id = f.cliente_id
JOIN public.usuarios u ON u.id = f.usuario_id
ORDER BY f.id DESC LIMIT 10;

-- 4) Consultar líneas de la última factura, si hay registros.
SELECT f.numero, p.codigo, p.nombre, d.cantidad,
       d.precio_unitario, d.subtotal_linea
FROM public.detalle_factura d
JOIN public.facturas f ON f.id = d.factura_id
JOIN public.productos p ON p.id = d.producto_id
WHERE d.factura_id = (SELECT MAX(id) FROM public.facturas)
ORDER BY d.id ASC;

-- 5) Comparar la suma de líneas con subtotal de factura.
SELECT f.id, f.numero, f.subtotal,
       COALESCE(SUM(d.subtotal_linea), 0) AS suma_lineas
FROM public.facturas f
LEFT JOIN public.detalle_factura d ON d.factura_id = f.id
GROUP BY f.id, f.numero, f.subtotal
ORDER BY f.id DESC LIMIT 10;

-- 6) Comprobar permisos de lectura.
SELECT has_table_privilege('crud_app', 'public.facturas', 'SELECT') AS puede_leer_facturas,
       has_table_privilege('crud_app', 'public.detalle_factura', 'SELECT') AS puede_leer_detalle,
       has_table_privilege('crud_app', 'public.facturas', 'DELETE') AS puede_borrar_facturas;
