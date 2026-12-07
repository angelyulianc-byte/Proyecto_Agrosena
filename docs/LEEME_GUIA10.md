# Guía 10/12 — Facturación II, transacciones y guardado real

**Continuación exacta de la Guía 09** del proyecto `crud_ventas_adso`.
Conserva base **`crud`**, propietario **`adminadso`**, conexión PHP **`crud_app`** y las seis tablas.

## Procedimiento en Windows

1. **Respalda** la carpeta de la Guía 09 y la base de datos. Conserva `app/credenciales.local.php` (no se incluye en el ZIP).
2. Extrae el proyecto acumulado dentro de `C:\ADSO\crud_ventas_adso` sin sobrescribir tu archivo privado.
3. Inicia PostgreSQL 18 y abre CMD.
4. Conecta a la base existente como propietario:

```cmd
"C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -U adminadso -d crud -W
```

5. **Una sola vez**, ejecuta el nuevo script de permisos desde psql:

```sql
\i 'C:/ADSO/crud_ventas_adso/database/23_permisos_facturacion.sql'
```

6. Comprueba PHP y su controlador:

```cmd
C:\php85\php.exe -v
C:\php85\php.exe -m
```

7. Inicia el servidor local en otra ventana CMD:

```cmd
cd /d C:\ADSO\crud_ventas_adso
C:\php85\php.exe -S 127.0.0.1:8000 -t public
```

8. Abre `http://127.0.0.1:8000/login.php`, entra con el usuario real creado en Guía 04 y abre **Facturación**.
9. Selecciona cliente, productos, cantidades; revisa totales y pulsa **Guardar factura en PostgreSQL**. Confirma la acción.
10. Abre **psql** y ejecuta `\i 'C:/ADSO/crud_ventas_adso/database/24_comprobar_facturas.sql'` para revisar datos.

## Puntos clave

- La API `/api/guardar_factura.php` recibe JSON exclusivamente por **POST** y requiere sesión + token CSRF.
- El cliente solo envía `cliente_id`, `producto_id`, `cantidad`. El servidor **vuelve a leer precio y stock**.
- Se usan `beginTransaction()`, `SELECT ... FOR UPDATE`, `INSERT ... RETURNING`, `UPDATE stock`, movimientos de salida, `commit()` y `rollBack()`.
- El número `FAC-YYYYMMDD-XXXXXXXX...` es **solo identificador pedagógico**, no consecutivo legal.
- El impuesto del laboratorio se fija en **0.00** como simulación matemática. No emite factura electrónica DIAN.
- En caso de corte de red tras el guardado, **comprueba las facturas recientes antes de reintentar**, ya que en esta fase no se ha implementado una clave de idempotencia persistente.
- No hay borrado físico ni anulaciones; esas funciones se estudiarán posteriormente.

## Comprobaciones sin PostgreSQL

```cmd
C:\php85\php.exe -l app\facturas_guardado.php
C:\php85\php.exe pruebas\probar_validaciones_guia10.php
```

## Archivos nuevos
- `app/facturas_validacion.php`: esquema de entrada y dinero en centavos.
- `app/facturas_guardado.php`: transacción completa de facturación.
- `public/api/guardar_factura.php`: endpoint POST autenticado.
- `database/23_permisos_facturacion.sql`: GRANT de mínimo privilegio.
- `database/24_comprobar_facturas.sql`: consultas SQL de verificación.
- `pruebas/probar_validaciones_guia10.php`: pruebas sin base real.
- `docs/RETOS_Y_EVIDENCIAS_GUIA10.md`: evidencia y autoevaluación.

Los archivos `public/facturacion.php` y `public/assets/js/facturacion.js` se actualizaron; los demás módulos se conservan.
