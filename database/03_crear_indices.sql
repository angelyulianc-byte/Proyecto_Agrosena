-- Ejecutar UNA SOLA VEZ después de 02_crear_tablas.sql.
-- PRIMARY KEY y UNIQUE crean índices automáticamente.
-- Estas claves foráneas se benefician de índices en las columnas de consulta.
BEGIN;
CREATE INDEX idx_facturas_cliente ON public.facturas (cliente_id);
CREATE INDEX idx_facturas_usuario ON public.facturas (usuario_id);
CREATE INDEX idx_detalle_producto ON public.detalle_factura (producto_id);
CREATE INDEX idx_mov_producto_fecha ON public.movimientos_inventario (producto_id, fecha DESC);
CREATE INDEX idx_mov_usuario ON public.movimientos_inventario (usuario_id);
CREATE INDEX idx_mov_factura ON public.movimientos_inventario (factura_id);
COMMIT;
