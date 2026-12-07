-- GUIA 03: Ejecutar conectado a crud como adminadso o postgres.
-- Debe devolver SELECT = true e INSERT/UPDATE/DELETE = false.
SELECT has_database_privilege('crud_app','crud','CONNECT') AS conectar,
       has_schema_privilege('crud_app','public','USAGE') AS usar_esquema,
       has_table_privilege('crud_app','public.productos','SELECT') AS leer_productos,
       has_table_privilege('crud_app','public.productos','INSERT') AS insertar_productos,
       has_table_privilege('crud_app','public.productos','UPDATE') AS editar_productos,
       has_table_privilege('crud_app','public.productos','DELETE') AS borrar_productos,
       has_table_privilege('crud_app','public.usuarios','SELECT') AS leer_usuarios;
