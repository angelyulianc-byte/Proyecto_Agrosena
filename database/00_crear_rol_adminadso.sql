-- EJECUTAR UNA SOLA VEZ CONECTADO COMO postgres A LA BASE postgres.
-- No escribimos contraseñas en este archivo. Luego, dentro de psql:
--    \password adminadso
-- El propietario NO tendrá permisos de superusuario.
CREATE ROLE adminadso WITH LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION;
