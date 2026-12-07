-- GUÍA 03 | EJECUTAR CONECTADO COMO adminadso A LA BASE crud.
-- SIN DROP, SIN recrear tablas, SIN modificar los datos de guía 2.
-- Solo otorgamos lectura para los temas de esta guía.
BEGIN;
GRANT CONNECT ON DATABASE crud TO crud_app;
GRANT USAGE ON SCHEMA public TO crud_app;
GRANT SELECT ON TABLE public.productos, public.clientes,
    public.facturas, public.detalle_factura,
    public.movimientos_inventario TO crud_app;
-- NO concedemos lectura a public.usuarios en esta etapa.
-- La próxima guía habilitará solo los permisos necesarios para autenticar.
COMMIT;
