@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\php85\php.exe"
if not exist "%PHP%" (
  echo [ERROR] No se encuentra C:\php85\php.exe. Configura PHP 8.5 primero.
  pause
  exit /b 1
)
echo === GUÍA 07: PRUEBAS DE VALIDACIÓN ===
"%PHP%" -v
"%PHP%" -l app\productos_edicion.php || exit /b 1
"%PHP%" -l public\editar_producto.php || exit /b 1
"%PHP%" -l public\actualizar_producto.php || exit /b 1
"%PHP%" -l public\estado_producto.php || exit /b 1
"%PHP%" -l public\ajustar_stock.php || exit /b 1
"%PHP%" pruebas\probar_validaciones_guia07.php || exit /b 1
echo Pruebas terminadas. Ahora realiza el laboratorio con PostgreSQL 18.
pause
