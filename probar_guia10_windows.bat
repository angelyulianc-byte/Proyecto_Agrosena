@echo off
cd /d "%~dp0"
echo === GUIA 10: sintaxis PHP ===
"C:\php85\php.exe" -l app\facturas_validacion.php || exit /b 1
"C:\php85\php.exe" -l app\facturas_guardado.php || exit /b 1
"C:\php85\php.exe" -l public\api\guardar_factura.php || exit /b 1
echo === GUIA 10: validaciones sin PostgreSQL ===
"C:\php85\php.exe" pruebas\probar_validaciones_guia10.php || exit /b 1
pause
