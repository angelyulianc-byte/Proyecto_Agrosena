# Retos y evidencias — Guía 08 ADSO

Usa exclusivamente información ficticia.

1. Crea un cliente con documento `ADSO-9001`, nombre `Cliente de prueba`, correo `cliente@example.test` y teléfono ficticio.
2. Verifica que la base de datos contenga ese documento usando `SELECT` en psql.
3. Intenta registrar por segunda vez el mismo documento. Explica la restricción `UNIQUE`.
4. Busca por nombre con el formulario GET y luego con JavaScript activo. Compara las respuestas.
5. Modifica el teléfono, comprueba que el ID no cambió.
6. Prueba `correo = "dato-incorrecto"` y explica el mensaje de validación.
7. Inyecta `nombre[]=` mediante una petición de laboratorio y verifica que PHP no acepte un arreglo.
8. Desactiva y reactiva el cliente. Consulta `activo` desde `psql`.
9. En caso de factura relacionada, explica por qué `DELETE` está bloqueado y no debes borrar físicamente al cliente.
10. Usa una cuenta con rol `vendedor` y comprueba que solo puede consultar clientes activos, sin editar.

## Evidencias sugeridas

- Capturas de CMD con `php -v` y pruebas aprobadas.
- Capturas del SQL de privilegios y listado de clientes.
- Captura del registro, búsqueda, edición y desactivación.
- Explicación en palabras propias de `prepare()`, `execute()`, `RETURNING`, `WHERE id`, `CSRF`, `UNIQUE` y `activo`.
- Lista de pruebas con resultado esperado y observado; no marcar algo como ejecutado sin evidencia.

## Rúbrica propuesta (100 puntos)

| Criterio | Puntos |
|---|---:|
| Instala y conserva el proyecto existente | 15 |
| Explica modelo de clientes y permisos | 15 |
| Registro y validaciones | 20 |
| Consulta, búsqueda y presentación responsive | 20 |
| Modificación y desactivación seguras | 20 |
| Pruebas, evidencias y buenas prácticas | 10 |
