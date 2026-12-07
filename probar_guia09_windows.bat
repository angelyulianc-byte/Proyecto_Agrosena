@echo off
setlocal
cd /d "%~dp0"
echo === PRUEBAS SIN POSTGRESQL - GUIA 09 ===
C:\php85\php.exe -l public\facturacion.php
C:\php85\php.exe pruebas\probar_consultas_guia09.php
where node >nul 2>nul
if %errorlevel%==0 (node pruebas\probar_calculos_guia09.js) else (echo Prueba JS opcional: Node.js no instalado. Abrir en el navegador.)
pause
