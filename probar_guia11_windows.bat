@echo off
cd /d "%~dp0"
echo === PRUEBA DE SINTAXIS ===
C:\php85\php.exe -l app\facturas_historial.php
C:\php85\php.exe -l public\historial_facturas.php
C:\php85\php.exe -l public\ver_factura.php
echo === PRUEBAS DE VALIDACION ===
C:\php85\php.exe pruebas\probar_filtros_guia11.php
pause
