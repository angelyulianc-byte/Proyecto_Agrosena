-- GUÍA N.º 4. Ejecutar UNA VEZ con adminadso en la base crud.
-- No recrea usuarios ni cambia tablas de las guías anteriores.
-- crud_app solo LEE la tabla usuarios; NO puede registrar cuentas desde web.
GRANT SELECT ON TABLE public.usuarios TO crud_app;

-- Verificación: los 3 primeros deben devolver true; INSERT, false.
SELECT has_database_privilege('crud_app', 'crud', 'CONNECT') AS conecta,
       has_schema_privilege('crud_app', 'public', 'USAGE') AS usa_public,
       has_table_privilege('crud_app', 'public.usuarios', 'SELECT') AS lee_usuarios,
       has_table_privilege('crud_app', 'public.usuarios', 'INSERT') AS inserta_usuarios;
