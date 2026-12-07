@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" set "PHP=php"
echo === COMPROBACION DE SINTAXIS DEL LOGIN ===
for %%F in (app\autenticacion.php public\login.php public\procesar_login.php public\salir.php scripts\crear_administrador.php public\index.php public\productos.php public\api\estado.php public\api\resumen.php) do (
  echo Revisando %%F
  "%PHP%" -l "%%F"
  if errorlevel 1 exit /b 1
)
echo.
echo Revision completada. Prueba el login en el navegador.
endlocal
