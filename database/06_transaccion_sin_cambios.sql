-- PRÁCTICA REVERSIBLE: modifica un producto y luego deshace el cambio.
-- Puedes ejecutar este archivo muchas veces; el cambio se revierte.
BEGIN;
SELECT codigo, stock FROM public.productos WHERE codigo = 'MOU-001';
UPDATE public.productos SET stock = stock + 5 WHERE codigo = 'MOU-001';
SELECT codigo, stock FROM public.productos WHERE codigo = 'MOU-001';
ROLLBACK;
SELECT codigo, stock FROM public.productos WHERE codigo = 'MOU-001';
