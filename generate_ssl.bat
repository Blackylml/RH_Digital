@echo off
echo Generando certificado SSL para produccion...
echo.
echo IMPORTANTE: Reemplaza 'tudominio.com' con tu dominio real
echo.

REM Detener Apache temporalmente
echo Deteniendo Apache...
C:\xampp\apache_stop.bat

REM Generar certificado con Certbot
echo Generando certificado SSL...
certbot certonly --standalone -d tudominio.com -d www.tudominio.com

REM Copiar certificados a directorio XAMPP
echo Copiando certificados...
if not exist "C:\xampp\apache\conf\ssl" mkdir "C:\xampp\apache\conf\ssl"
copy "C:\Certbot\live\tudominio.com\fullchain.pem" "C:\xampp\apache\conf\ssl\server.crt"
copy "C:\Certbot\live\tudominio.com\privkey.pem" "C:\xampp\apache\conf\ssl\server.key"

echo.
echo Certificado generado exitosamente!
echo Ahora configura Apache para usar SSL.
pause