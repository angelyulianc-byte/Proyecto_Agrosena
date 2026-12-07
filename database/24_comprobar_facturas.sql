-- GUÍA 10: consultas de SOLO LECTURA. Usar en psql / pgAdmin 4.
-- 1. Últimas facturas; DEMO-0001 puede existir de la Guía 02.
SELECT f.id, f.numero, f.fecha, f.estado, f.subtotal, f.impuesto, f.total,
       c.nombre AS cliente, u.nombre AS vendedor
FROM public.facturas f
JOIN public.clientes c ON c.id = f.cliente_id
JOIN public.usuarios u ON u.id = f.usuario_id
ORDER BY f.id DESC LIMIT 15;

-- 2. Detalle de facturas creadas por este módulo.
SELECT f.numero, p.codigo, p.nombre, d.cantidad,
       d.precio_unitario, d.subtotal_linea
FROM public.facturas f
JOIN public.detalle_factura d ON d.factura_id = f.id
JOIN public.productos p ON p.id = d.producto_id
WHERE f.numero LIKE 'FAC-%'
ORDER BY f.id DESC, d.id;

-- 3. Salidas ligadas a facturas nuevas.
SELECT f.numero, p.codigo, m.tipo, m.cantidad, m.motivo
FROM public.movimientos_inventario m
JOIN public.facturas f ON f.id = m.factura_id
JOIN public.productos p ON p.id = m.producto_id
WHERE f.numero LIKE 'FAC-%'
ORDER BY m.id DESC LIMIT 50;

-- 4. Comprobar sumas: la diferencia debe ser 0.00.
SELECT f.numero, f.subtotal,
       COALESCE(SUM(d.subtotal_linea),0)::numeric(14,2) AS suma_detalles,
       (f.subtotal - COALESCE(SUM(d.subtotal_linea),0))::numeric(14,2) AS diferencia
FROM public.facturas f
LEFT JOIN public.detalle_factura d ON d.factura_id = f.id
GROUP BY f.id, f.numero, f.subtotal
ORDER BY f.id DESC LIMIT 20;

-- 5. Stock posterior: SELECT codigo, stock FROM public.productos ORDER BY codigo;
