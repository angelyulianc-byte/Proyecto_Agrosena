-- GUÍA 07/12: ejecutar conectado a crud como adminadso.
-- NO recrear base ni tablas. Principio de mínimo privilegio.
BEGIN;
GRANT UPDATE (codigo, nombre, descripcion, precio, stock, activo)
    ON TABLE public.productos TO crud_app;
GRANT INSERT (producto_id, usuario_id, tipo, cantidad, motivo)
    ON TABLE public.movimientos_inventario TO crud_app;
COMMIT;

-- Comprobaciones: valores esperados TRUE / FALSE.
SELECT
    has_column_privilege('crud_app','public.productos','nombre','UPDATE') AS modifica_nombre,
    has_column_privilege('crud_app','public.productos','stock','UPDATE') AS modifica_stock,
    has_column_privilege('crud_app','public.productos','activo','UPDATE') AS cambia_estado,
    has_column_privilege('crud_app','public.movimientos_inventario','motivo','INSERT') AS registra_movimiento,
    has_table_privilege('crud_app','public.productos','DELETE') AS puede_borrar_fisicamente;
-- El último resultado debe ser FALSE.
