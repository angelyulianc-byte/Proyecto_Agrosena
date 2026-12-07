-- DATOS FICTICIOS PARA APRENDER RELACIONES. Ejecutar UNA SOLA VEZ.
-- IMPORTANTE: usuario demostración INACTIVO, hash generado con contraseña
-- aleatoria desconocida. No sirve para acceder al futuro login.
-- Factura DEMO-0001 no es factura electrónica oficial.
-- Se preserva la coherencia entre venta, existencias y movimientos.
BEGIN;

INSERT INTO public.usuarios (nombre, correo, contrasena_hash, rol, activo)
VALUES ('Usuario de demostracion', 'demo.adso@example.invalid', '$2y$12$g9BjzH9zRdbGzGYYw0EtDu2Xaezn7cpMQmt4IY0P02wNQpsv2Hi/C', 'vendedor', FALSE);

INSERT INTO public.clientes (documento, nombre, correo, telefono)
VALUES
 ('DOC-001', 'Cliente Ejemplo Uno', 'cliente1@example.invalid', '3000000001'),
 ('DOC-002', 'Cliente Ejemplo Dos', 'cliente2@example.invalid', '3000000002');

INSERT INTO public.productos (codigo, nombre, descripcion, precio, stock)
VALUES
 ('TEC-001', 'Teclado USB', 'Teclado de practica', 75000.00, 8),
 ('MOU-001', 'Mouse optico', 'Mouse de practica', 35000.00, 10),
 ('MON-001', 'Monitor LED', 'Monitor de practica', 650000.00, 3);

INSERT INTO public.facturas
    (numero, cliente_id, usuario_id, estado, subtotal, impuesto, total)
SELECT 'DEMO-0001', c.id, u.id, 'emitida', 145000.00, 0.00, 145000.00
FROM public.clientes c CROSS JOIN public.usuarios u
WHERE c.documento = 'DOC-001'
  AND u.correo = 'demo.adso@example.invalid';

INSERT INTO public.detalle_factura (factura_id, producto_id, cantidad, precio_unitario)
SELECT f.id, p.id, 1, p.precio
FROM public.facturas f CROSS JOIN public.productos p
WHERE f.numero = 'DEMO-0001' AND p.codigo = 'TEC-001';

INSERT INTO public.detalle_factura (factura_id, producto_id, cantidad, precio_unitario)
SELECT f.id, p.id, 2, p.precio
FROM public.facturas f CROSS JOIN public.productos p
WHERE f.numero = 'DEMO-0001' AND p.codigo = 'MOU-001';

-- Venta ficticia: descuenta 1 teclado y 2 mouse del stock inicial.
UPDATE public.productos SET stock = stock - 1
WHERE codigo = 'TEC-001' AND stock >= 1;
UPDATE public.productos SET stock = stock - 2
WHERE codigo = 'MOU-001' AND stock >= 2;

INSERT INTO public.movimientos_inventario
    (producto_id, usuario_id, factura_id, tipo, cantidad, motivo)
SELECT p.id, u.id, f.id, 'salida', 1, 'Salida por factura DEMO-0001'
FROM public.productos p CROSS JOIN public.usuarios u CROSS JOIN public.facturas f
WHERE p.codigo = 'TEC-001' AND u.correo = 'demo.adso@example.invalid'
  AND f.numero = 'DEMO-0001';

INSERT INTO public.movimientos_inventario
    (producto_id, usuario_id, factura_id, tipo, cantidad, motivo)
SELECT p.id, u.id, f.id, 'salida', 2, 'Salida por factura DEMO-0001'
FROM public.productos p CROSS JOIN public.usuarios u CROSS JOIN public.facturas f
WHERE p.codigo = 'MOU-001' AND u.correo = 'demo.adso@example.invalid'
  AND f.numero = 'DEMO-0001';

COMMIT;
