@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" set "PHP=php"
echo =============================================
echo   GUIA 03 - PRUEBA DE CONEXION PDO - ADSO
echo =============================================
"%PHP%" -v
"%PHP%" -m | findstr /i "PDO pdo_pgsql"
echo.
"%PHP%" pruebas\probar_conexion.php
if errorlevel 1 (
    echo Revisa las instrucciones de la Guia 03.
    pause
    exit /b 1
)
echo.
"%PHP%" pruebas\probar_consultas.php
pause
endlocal
