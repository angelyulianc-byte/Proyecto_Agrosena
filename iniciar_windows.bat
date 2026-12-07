@echo off
setlocal
cd /d "%~dp0"
echo ===============================
echo   PROYECTO ADSO - GUIA 04
 echo ===============================
set "EJECUTABLE=C:\php85\php.exe"
if not exist "%EJECUTABLE%" (
  where php >nul 2>nul
  if errorlevel 1 (
    echo ERROR: no se encontro PHP. Verifica C:\php85\php.exe
    pause
    exit /b 1
  )
  set "EJECUTABLE=php"
)
echo PHP seleccionado: %EJECUTABLE%
"%EJECUTABLE%" -v
 echo.
echo Abre en tu navegador: http://127.0.0.1:8000
 echo Para detener el servidor presiona Ctrl+C.
"%EJECUTABLE%" -S 127.0.0.1:8000 -t public
endlocal
