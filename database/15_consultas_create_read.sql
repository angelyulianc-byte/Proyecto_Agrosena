-- GUÍA 06 | PRÁCTICAS MANUALES en psql; usar CON CUIDADO.
-- A. Leer sin cambiar datos.
SELECT id, codigo, nombre, precio, stock, activo
FROM public.productos ORDER BY id DESC LIMIT 30;

-- B. Buscar por código exacto.
SELECT id, codigo, nombre FROM public.productos
WHERE codigo = 'TEC-001';

-- C. Buscar parcialmente por nombre (ILIKE no distingue mayúsculas).
SELECT codigo, nombre, precio FROM public.productos
WHERE nombre ILIKE '%tecla%' ORDER BY nombre;

-- D. Contar activos.
SELECT COUNT(*) AS total_activos FROM public.productos WHERE activo = TRUE;

-- E. Probar inserción SIN DEJAR CAMBIOS.
BEGIN;
INSERT INTO public.productos(codigo, nombre, descripcion, precio, stock)
VALUES ('PRU-999', 'Producto de ensayo', 'Solo laboratorio', 12345.50, 2)
RETURNING id, codigo, precio, stock;
SELECT codigo, nombre FROM public.productos WHERE codigo = 'PRU-999';
ROLLBACK;
-- Al volver a buscar PRU-999 no debería aparecer.
SELECT codigo FROM public.productos WHERE codigo = 'PRU-999';
