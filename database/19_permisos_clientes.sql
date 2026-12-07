-- GUIA 08 / 12 | Ejecutar SOLO conectado a crud como adminadso.
-- Conserva las tablas, los registros, los roles y los permisos anteriores.
BEGIN;
GRANT SELECT ON TABLE public.clientes TO crud_app;
GRANT INSERT (documento, nombre, correo, telefono, direccion)
    ON TABLE public.clientes TO crud_app;
GRANT UPDATE (documento, nombre, correo, telefono, direccion, activo)
    ON TABLE public.clientes TO crud_app;
COMMIT;

-- Debe mostrar TRUE para insertar/modificar, FALSE para DELETE.
SELECT
 has_column_privilege('crud_app','public.clientes','documento','INSERT') AS registrar_documento,
 has_column_privilege('crud_app','public.clientes','nombre','UPDATE') AS actualizar_nombre,
 has_column_privilege('crud_app','public.clientes','activo','UPDATE') AS cambiar_estado,
 has_table_privilege('crud_app','public.clientes','DELETE') AS eliminar_fisicamente;
