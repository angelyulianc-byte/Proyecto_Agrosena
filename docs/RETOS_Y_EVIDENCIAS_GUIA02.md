# Actividades para la Guía N.º 2

1. Captura la versión de psql (`psql --version`).
2. Ejecuta `\du`, `\l` y explica cuál es el dueño de la base `crud`.
3. Lista las seis tablas con `\dt public.*` y describe dos de ellas con `\d public.productos`.
4. Consulta las columnas y tipos de `usuarios` y `detalle_factura` desde `information_schema.columns`.
5. Explica la diferencia entre `NUMERIC(12,2)` y `REAL/DOUBLE PRECISION`.
6. Comprueba que no se aceptan productos con `stock = -1`.
7. Comprueba que un `codigo` duplicado en productos es rechazado por `UNIQUE`.
8. Ejecuta una consulta `JOIN` que relacione facturas con clientes y usuarios.
9. Ejecuta la consulta que suma los subtotales del detalle y compárala con `facturas.subtotal`.
10. Ejecuta la transacción reversible y explica por qué `ROLLBACK` restaura el stock.
11. Identifica las siete relaciones `FOREIGN KEY` del modelo (dos desde facturas, dos desde detalle y tres desde movimientos).
12. Presenta una conclusión breve: ¿qué protege una clave foránea y qué NO garantiza?

**Evidencias:** capturas de comandos sin contraseñas, archivo SQL con consultas propias y un párrafo de reflexión.

**Criterios sugeridos:** preparación 15%, creación 30%, relaciones 25%, consultas 20%, seguridad y reflexión 10%.
