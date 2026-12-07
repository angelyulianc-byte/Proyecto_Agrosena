@echo off
setlocal
 echo =====================================
 echo  DIAGNOSTICO DEL ENTORNO - ADSO
 echo =====================================
if exist "C:\php85\php.exe" (
  "C:\php85\php.exe" -v
  "C:\php85\php.exe" -m | findstr /i "PDO pdo_pgsql pgsql mbstring"
) else (
  echo PHP no encontrado en C:\php85. Prueba manualmente php -v.
)
 echo.
if exist "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe" (
  "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe" -h 127.0.0.1 -p 5432
) else (
  echo PostgreSQL 18 no se encontro en la ruta habitual.
)
 echo.
 echo El rol adminadso y la base crud deben existir desde la Guia 2.
pause
endlocal
