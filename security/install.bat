@echo off
echo ================================================
echo   INSTALACION DE SISTEMA DE SEGURIDAD
echo   RhDigital - Proteccion contra Ciberataques
echo ================================================
echo.

:: Verificar que estamos en el directorio correcto
if not exist "security\ip_blocker.php" (
    echo ERROR: Ejecute este script desde el directorio raiz del proyecto
    pause
    exit /b 1
)

echo [1/5] Verificando PHP...
C:\xampp\php\php.exe -v > nul 2>&1
if %ERRORLEVEL% NEQ 0 (
    echo ERROR: PHP no encontrado en C:\xampp\php\
    pause
    exit /b 1
)
echo      OK - PHP encontrado

echo.
echo [2/5] Creando directorios de seguridad...
if not exist "security" mkdir security
echo      OK - Directorio security creado

echo.
echo [3/5] Ejecutando analisis inicial de IPs maliciosas...
C:\xampp\php\php.exe security\ip_blocker.php
echo.

echo [4/5] Desea bloquear las IPs detectadas ahora? (S/N)
set /p BLOCK_NOW=
if /i "%BLOCK_NOW%"=="S" (
    echo      Bloqueando IPs maliciosas...
    C:\xampp\php\php.exe security\ip_blocker.php --block
    echo      OK - IPs bloqueadas
) else (
    echo      OMITIDO - Puede bloquear manualmente despues
)

echo.
echo [5/5] Verificando configuracion de .htaccess...
if exist ".htaccess" (
    echo      OK - .htaccess encontrado
) else (
    echo      ADVERTENCIA - .htaccess no encontrado
)

echo.
echo ================================================
echo   INSTALACION COMPLETADA
echo ================================================
echo.
echo Comandos disponibles:
echo.
echo   1. Analizar y bloquear IPs:
echo      php security/ip_blocker.php --block
echo.
echo   2. Monitorear seguridad en tiempo real:
echo      php security/monitor.php watch
echo.
echo   3. Ver estadisticas del dia:
echo      php security/monitor.php daily
echo.
echo   4. Analisis puntual (ultimos 5 min):
echo      php security/monitor.php monitor
echo.
echo Documentacion completa en: security/README.md
echo.
pause
