-- ARCHIVO DE ESTUDIO. NO EJECUTAR COMPLETO.
-- Cada instrucción que sigue está comentada, para que el aprendiz la
-- copie individualmente en psql y observe el mensaje de error esperado.

-- Error CHECK: no se permiten stocks negativos.
-- INSERT INTO public.productos (codigo, nombre, precio, stock)
-- VALUES ('ERR-001', 'Prueba negativa', 1000.00, -3);

-- Error UNIQUE: código repetido, si ya ejecutaste datos de prueba.
-- INSERT INTO public.productos (codigo, nombre, precio, stock)
-- VALUES ('TEC-001', 'Duplicado', 1000.00, 1);

-- Error FOREIGN KEY: cliente 999999 no existe.
-- INSERT INTO public.facturas
-- (numero, cliente_id, usuario_id, subtotal, impuesto, total)
-- VALUES ('PRUEBA-INVALIDA', 999999, 999999, 0, 0, 0);

-- REGLA: no utilizar DROP TABLE ... CASCADE para "arreglar" errores.
