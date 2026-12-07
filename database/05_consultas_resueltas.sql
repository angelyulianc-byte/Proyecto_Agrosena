-- CONSULTAS DE PRACTICA: no cambian información.
-- 1. Todas las tablas.
SELECT table_name FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name;

-- 2. Productos ordenados por nombre.
SELECT id, codigo, nombre, precio, stock
FROM public.productos ORDER BY nombre;

-- 3. Solo productos con precio de 50.000 o más.
SELECT codigo, nombre, precio FROM public.productos
WHERE precio >= 50000 ORDER BY precio DESC;

-- 4. Buscar por una parte del nombre (ILIKE no distingue mayúsculas).
SELECT codigo, nombre FROM public.productos
WHERE nombre ILIKE '%mouse%';

-- 5. Factura y comprador, con el usuario que la registró.
SELECT f.numero, f.fecha, c.nombre AS cliente,
       u.nombre AS usuario, f.subtotal, f.impuesto, f.total
FROM public.facturas AS f
INNER JOIN public.clientes AS c ON c.id = f.cliente_id
INNER JOIN public.usuarios AS u ON u.id = f.usuario_id;

-- 6. Detalle por producto y total calculado automáticamente.
SELECT f.numero, p.nombre AS producto, d.cantidad,
       d.precio_unitario, d.subtotal_linea
FROM public.detalle_factura AS d
INNER JOIN public.facturas AS f ON f.id = d.factura_id
INNER JOIN public.productos AS p ON p.id = d.producto_id
ORDER BY f.numero, p.nombre;

-- 7. Sumar líneas de la factura (no incluye impuestos).
SELECT f.numero, SUM(d.subtotal_linea) AS suma_lineas
FROM public.facturas f
JOIN public.detalle_factura d ON d.factura_id = f.id
GROUP BY f.numero ORDER BY f.numero;

-- 8. Comparar suma de líneas contra subtotal almacenado.
SELECT f.numero, f.subtotal,
       COALESCE(SUM(d.subtotal_linea), 0) AS suma_lineas,
       f.subtotal = COALESCE(SUM(d.subtotal_linea), 0) AS coincide
FROM public.facturas f LEFT JOIN public.detalle_factura d
  ON d.factura_id = f.id
GROUP BY f.id, f.numero, f.subtotal;

-- 9. Trazabilidad de movimientos y responsables.
SELECT m.tipo, p.codigo, p.nombre, m.cantidad,
       u.nombre AS responsable, f.numero AS factura
FROM public.movimientos_inventario m
JOIN public.productos p ON p.id = m.producto_id
JOIN public.usuarios u ON u.id = m.usuario_id
LEFT JOIN public.facturas f ON f.id = m.factura_id
ORDER BY m.id;

-- 10. Número de productos y stock total.
SELECT COUNT(*) AS productos, SUM(stock) AS unidades
FROM public.productos;
