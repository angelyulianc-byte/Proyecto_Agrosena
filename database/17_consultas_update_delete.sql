-- GUÍA 07/12: EJEMPLOS DE APRENDIZAJE. Leer antes de ejecutar.
-- En psql, la primera consulta SELECT es segura y no modifica datos.
SELECT id, codigo, nombre, precio, stock, activo
FROM public.productos ORDER BY id LIMIT 20;

-- Practica sin conservar cambios (ejecutar como adminadso).
BEGIN;
-- Cambia solo el precio del producto de ejemplo, si existe.
UPDATE public.productos SET precio = precio + 1000
WHERE codigo = 'TEC-001'
RETURNING id, codigo, precio;
ROLLBACK;

-- Desactivación reversible: NO elimina productos.
BEGIN;
UPDATE public.productos SET activo = FALSE
WHERE codigo = 'MOU-001'
RETURNING id, codigo, activo;
ROLLBACK;

-- Consulta para relacionar productos con facturas (no destructiva).
SELECT p.codigo, p.nombre, f.numero AS factura, d.cantidad
FROM public.productos AS p
JOIN public.detalle_factura AS d ON d.producto_id = p.id
JOIN public.facturas AS f ON f.id = d.factura_id
ORDER BY f.numero, p.codigo;

-- Importante: DELETE FROM eliminaría físicamente una fila.
-- NO usar DELETE contra la tabla de producción; las FK pueden impedirlo.
-- Ver database/18_delete_simulacion_NO_EJECUTAR.sql.
