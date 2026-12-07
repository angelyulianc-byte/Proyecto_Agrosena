# Guía 02 / 12 - Modelo relacional PostgreSQL 18

**Continuidad:** el ZIP contiene todos los archivos de la Guía 01 sin reemplazar su lógica. No conecta PHP a la base todavía; eso es la Guía 03.

Base acordada: `crud`. Rol propietario: `adminadso`. Esquema: `public`.

## Primeros pasos
1. Extrae la carpeta `crud_ventas_adso` en `C:\ADSO\crud_ventas_adso`. Si conservas la Guía 01 en esa carpeta, guarda antes tus cambios personales.
2. Confirma PostgreSQL 18 desde CMD:
   `"C:\Program Files\PostgreSQL\18\bin\psql.exe" --version`
3. Conecta como administrador a `postgres`:
   `"C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -p 5432 -U postgres -d postgres -W`
4. Comprueba con `\du` que `adminadso` no existe. Si no existe, ejecuta `database/00_crear_rol_adminadso.sql` (desde CMD con `-f` o `\i` desde psql). Después en psql escribe `\password adminadso` y establece tu contraseña de práctica.
5. Ejecuta `database/01_crear_base_crud.sql` conectado a `postgres` como administrador.
6. Sal de psql con `\q`. Conecta como `adminadso` a `crud`.
7. Ejecuta `02_crear_tablas.sql` y luego `03_crear_indices.sql`.
8. Opcional: ejecuta `04_datos_de_practica.sql` UNA SOLA VEZ. Los datos de clientes son ficticios y el usuario está inactivo, sin contraseña conocida.
9. Ejecuta `05_consultas_resueltas.sql`, `06_transaccion_sin_cambios.sql` y `07_verificar_modelo.sql`.
10. `08_practicas_restricciones_NO_EJECUTAR.sql` se estudia y copia instrucción por instrucción: NO se ejecuta como lote.

## Ejecución desde CMD (ejemplo)
```
"C:\Program Files\PostgreSQL\18\bin\psql.exe" -h 127.0.0.1 -p 5432 -U adminadso -d crud -W -v ON_ERROR_STOP=1 -f "C:\ADSO\crud_ventas_adso\database\02_crear_tablas.sql"
```

**Seguridad:** no escribas contraseñas en scripts, archivos SQL ni capturas de pantalla. No crees la base con un usuario `SUPERUSER`. Usa únicamente datos ficticios. No ejecutes `DROP ... CASCADE` para intentar solucionar errores.

**Nota:** como algunas operaciones son irreversibles, antes de ejecutar los archivos `00` a `04` verifica el usuario, la base de datos y el estado de tus tablas. Si ya existen, no los vuelvas a ejecutar.
