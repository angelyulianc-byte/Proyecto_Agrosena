@echo off
setlocal
cd /d "%~dp0"
set "PSQL=C:\Program Files\PostgreSQL\18\bin\psql.exe"
if not exist "%PSQL%" (
  echo ERROR: Falta psql.exe en C:\Program Files\PostgreSQL\18\bin.
  pause
  exit /b 1
)
echo Antes de continuar, crea el rol adminadso y la base crud.
echo ESTE PASO CREA TABLAS: ejecutalo una sola vez.
choice /M "Confirmas que estas en la GUIA 02 y la base crud esta vacia"
if errorlevel 2 exit /b 0
"%PSQL%" -h 127.0.0.1 -p 5432 -U adminadso -d crud -W -v ON_ERROR_STOP=1 -f "%~dp0database\02_crear_tablas.sql"
if errorlevel 1 goto error
"%PSQL%" -h 127.0.0.1 -p 5432 -U adminadso -d crud -W -v ON_ERROR_STOP=1 -f "%~dp0database\03_crear_indices.sql"
if errorlevel 1 goto error
echo Tablas e indices creados. Los datos ficticios son opcionales.
pause
exit /b 0
:error
echo Se detecto un error. No vuelvas a ejecutar sin diagnosticarlo.
pause
exit /b 1
