-- TODAS ESTAS CONSULTAS SON DE SOLO LECTURA.
-- Deben existir exactamente 6 tablas del proyecto en public.
SELECT COUNT(*) AS total_tablas
FROM information_schema.tables
WHERE table_schema='public' AND table_type='BASE TABLE';

SELECT table_name FROM information_schema.tables
WHERE table_schema='public' AND table_type='BASE TABLE'
ORDER BY table_name;

-- Lista de claves foráneas y a qué tabla apuntan.
SELECT tc.table_name AS tabla_origen,
       kcu.column_name AS columna,
       ccu.table_name AS tabla_destino,
       ccu.column_name AS columna_destino
FROM information_schema.table_constraints tc
JOIN information_schema.key_column_usage kcu
  ON tc.constraint_name = kcu.constraint_name
 AND tc.constraint_schema = kcu.constraint_schema
JOIN information_schema.constraint_column_usage ccu
  ON tc.constraint_name = ccu.constraint_name
 AND tc.constraint_schema = ccu.constraint_schema
WHERE tc.constraint_type = 'FOREIGN KEY' AND tc.table_schema='public'
ORDER BY tc.table_name, kcu.column_name;

SELECT 'usuarios' AS tabla, COUNT(*) AS registros FROM public.usuarios
UNION ALL SELECT 'clientes', COUNT(*) FROM public.clientes
UNION ALL SELECT 'productos', COUNT(*) FROM public.productos
UNION ALL SELECT 'facturas', COUNT(*) FROM public.facturas
UNION ALL SELECT 'detalle_factura', COUNT(*) FROM public.detalle_factura
UNION ALL SELECT 'movimientos_inventario', COUNT(*) FROM public.movimientos_inventario;

-- Verificar que el subtotal guardado coincide con los detalles.
SELECT f.numero, f.subtotal, COALESCE(SUM(d.subtotal_linea),0) AS suma_lineas,
       f.subtotal = COALESCE(SUM(d.subtotal_linea),0) AS coherente
FROM public.facturas f LEFT JOIN public.detalle_factura d
  ON d.factura_id=f.id
GROUP BY f.id, f.numero, f.subtotal;
