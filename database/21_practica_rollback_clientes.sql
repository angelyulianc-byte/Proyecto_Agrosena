-- GUIA 08 | Ejercicio reversible: ejecutar conectado como adminadso a crud.
-- Se revierte TODO al terminar: no deja registros permanentes.
BEGIN;
INSERT INTO public.clientes (documento,nombre,correo,telefono,direccion)
VALUES ('ADSO-TEST-900','Cliente Demo ADSO','cliente.demo@example.test','3000000000','Dirección ficticia')
RETURNING id, documento, nombre;
SELECT documento,nombre FROM public.clientes WHERE documento = 'ADSO-TEST-900';
ROLLBACK;
SELECT documento,nombre FROM public.clientes WHERE documento = 'ADSO-TEST-900';
