-- GUÍA 10/12. Ejecutar SOLO como adminadso conectado a la base existente crud.
-- NO recrea tablas, NO borra registros, NO cambia datos previos.
BEGIN;
-- La lectura ya se concedió en Guía 03.
-- INSERT únicamente en las columnas necesarias.
GRANT INSERT (numero, cliente_id, usuario_id, estado, subtotal, impuesto, total)
  ON public.facturas TO crud_app;
GRANT INSERT (factura_id, producto_id, cantidad, precio_unitario)
  ON public.detalle_factura TO crud_app;
GRANT INSERT (producto_id, usuario_id, factura_id, tipo, cantidad, motivo)
  ON public.movimientos_inventario TO crud_app;
-- La Guía 07 ya otorgó UPDATE(stock); se reafirma el alcance.
GRANT UPDATE (stock) ON public.productos TO crud_app;
COMMIT;

-- Comprobar: los permisos de escritura deben ser precisos; DELETE debe ser FALSE.
SELECT
  has_column_privilege('crud_app','public.facturas','numero','INSERT') AS inserta_factura,
  has_column_privilege('crud_app','public.detalle_factura','precio_unitario','INSERT') AS inserta_detalle,
  has_column_privilege('crud_app','public.movimientos_inventario','factura_id','INSERT') AS enlaza_movimiento,
  has_column_privilege('crud_app','public.productos','stock','UPDATE') AS descuenta_stock,
  has_table_privilege('crud_app','public.facturas','DELETE') AS puede_borrar_facturas;
-- Esperado: t, t, t, t, f.
