# Verificación de la Guía 07

## Ejecutado en el entorno de generación
- PHP CLI 8.4.24: comprobación de sintaxis sobre todos los PHP del proyecto.
- Node: comprobación de sintaxis del archivo public/assets/js/app.js.
- 14 casos de validación: correctos, ID manipulado, valores maliciosos, stock cero, errores de precio.
- Servidor PHP local: login HTTP 200; páginas privadas redirigen al login HTTP 302; API sin sesión HTTP 401.

## Pendiente de verificar en el aula
- Ejecución nativa con PHP 8.5 y pdo_pgsql.
- Ejecución real del script de permisos en PostgreSQL 18.
- Prueba transaccional de stock + movimiento y rollback por error.
- Edición, desactivación/reactivación con sesión administradora y comprobaciones SELECT.

**Nota:** El proyecto es de aprendizaje local. No está listo para operar facturación real en Internet.
