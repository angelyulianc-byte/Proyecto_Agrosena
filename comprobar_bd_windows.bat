@echo off
setlocal
cd /d "%~dp0"
set "PSQL=C:\Program Files\PostgreSQL\18\bin\psql.exe"
if not exist "%PSQL%" (
  echo ERROR: No se encuentra psql.exe en la ruta prevista.
  echo Revisa la instalacion de PostgreSQL 18.
  pause
  exit /b 1
)
echo COMPROBACION SOLO LECTURA DE LA BASE crud
"%PSQL%" -h 127.0.0.1 -p 5432 -U adminadso -d crud -W -v ON_ERROR_STOP=1 -f "%~dp0database\07_verificar_modelo.sql"
if errorlevel 1 (
  echo ERROR: revisa el mensaje mostrado arriba.
) else (
  echo Verificacion terminada.
)
pause
endlocal
