-- GUÍA 03 | EJECUTAR SOLO UNA VEZ desde postgres, conectado a postgres.
-- NO se incluye la contraseña en el archivo SQL.
-- Después de CREATE ROLE, escribe manualmente en psql: \password crud_app
CREATE ROLE crud_app WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;
