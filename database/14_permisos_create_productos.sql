-- GUÍA 06 / 12. Ejecutar como adminadso, conectado a la base EXISTENTE crud.
-- No recrear la base de datos, las tablas, el login ni los registros.
-- Permiso de escritura ÚNICAMENTE en las columnas registrables de productos.
BEGIN;
GRANT INSERT (codigo, nombre, descripcion, precio, stock)
  ON TABLE public.productos TO crud_app;
COMMIT;

-- Verificaciones (t debe ser verdadero, f falso):
SELECT has_column_privilege('crud_app', 'public.productos', 'codigo', 'INSERT') AS inserta_codigo,
       has_column_privilege('crud_app', 'public.productos', 'precio', 'INSERT') AS inserta_precio,
       has_table_privilege('crud_app', 'public.productos', 'UPDATE') AS puede_modificar,
       has_table_privilege('crud_app', 'public.productos', 'DELETE') AS puede_eliminar;
-- No necesitamos GRANT a la secuencia identity para insertar sin suministrar id.
