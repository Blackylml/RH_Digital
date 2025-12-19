# 🛡️ Sistema de Seguridad - RhDigital

Este directorio contiene las herramientas de seguridad implementadas para proteger la aplicación contra ataques cibernéticos.

## 📋 Archivos Incluidos

### 1. `ip_blocker.php`
Script automático para bloquear IPs maliciosas basándose en el análisis de logs de Apache.

**Uso:**
```bash
# Analizar logs sin bloquear (modo reporte)
php security/ip_blocker.php

# Analizar y bloquear automáticamente
php security/ip_blocker.php --block
```

**Características:**
- Analiza el log de errores de Apache
- Cuenta intentos de ataque por IP
- Bloquea automáticamente IPs que superan el umbral (50 intentos por default)
- Actualiza `.htaccess` con reglas de bloqueo
- Genera reportes detallados

**Configuración:**
- Umbral de bloqueo: Modifica `$threshold` en el script (default: 50 intentos)
- Las IPs bloqueadas se guardan en `security/blocked_ips.txt`

### 2. `monitor.php`
Sistema de monitoreo en tiempo real de la seguridad del servidor.

**Uso:**
```bash
# Análisis puntual de los últimos 5 minutos
php security/monitor.php monitor

# Análisis de los últimos 15 minutos
php security/monitor.php monitor 15

# Monitoreo continuo (actualiza cada 30 seg)
php security/monitor.php watch

# Estadísticas del día
php security/monitor.php daily
```

**Características:**
- Detección de patrones de ataque en tiempo real
- Análisis de códigos HTTP sospechosos
- Alertas automáticas basadas en umbrales
- Reportes visuales de IPs más agresivas
- Estadísticas por hora del día
- Log de alertas en `security/alerts.log`

**Umbrales de alerta:**
- 10 ataques por minuto
- 100 ataques por hora
- 20 IPs únicas por hora

### 3. `.htaccess` (mejorado)
Configuración de seguridad en Apache con múltiples capas de protección.

**Protecciones implementadas:**

1. **Bloqueo de archivos sensibles:**
   - `.env`, `.git`, `composer.json`, `package.json`, etc.

2. **Protección contra inyecciones:**
   - SQL injection en URLs
   - XSS en query strings
   - Path traversal

3. **Bloqueo de herramientas de hacking:**
   - sqlmap, nikto, nmap, masscan, nessus, openvas

4. **Métodos HTTP restringidos:**
   - TRACE, DELETE, TRACK, DEBUG bloqueados

5. **Protección de recursos:**
   - Hotlinking de imágenes bloqueado
   - Listado de directorios deshabilitado
   - Límite de 10MB en subida de archivos

6. **Rate limiting básico:**
   - Limitación de ancho de banda a 400 KB/s

## 🔒 Medidas de Seguridad Activas

### Headers de Seguridad
- Content-Security-Policy (CSP)
- X-Frame-Options (anti-clickjacking)
- Strict-Transport-Security (HSTS)
- X-Content-Type-Options
- X-XSS-Protection
- Referrer-Policy
- Permissions-Policy

### Bloqueo de IPs
Las IPs bloqueadas se gestionan automáticamente a través de `.htaccess` usando directivas `Require not ip`.

## 📊 Monitoreo Recomendado

### Automatización con Cron (Linux) o Task Scheduler (Windows)

**Windows Task Scheduler:**
1. Abrir "Programador de tareas"
2. Crear tarea básica
3. Trigger: Diario a las 00:00
4. Acción: Ejecutar programa
   - Programa: `C:\xampp\php\php.exe`
   - Argumentos: `C:\xampp\htdocs\web\RhDigital\security\ip_blocker.php --block`

**Monitoreo continuo (opcional):**
Crear otra tarea para ejecutar cada hora:
```
Programa: C:\xampp\php\php.exe
Argumentos: C:\xampp\htdocs\web\RhDigital\security\monitor.php monitor 60
```

## 🚨 Respuesta a Incidentes

### Si detectas un ataque en curso:

1. **Identificar IPs atacantes:**
   ```bash
   php security/monitor.php monitor
   ```

2. **Bloquear inmediatamente:**
   ```bash
   php security/ip_blocker.php --block
   ```

3. **Revisar alertas:**
   ```bash
   cat security/alerts.log
   ```

4. **Analizar logs de Apache:**
   ```bash
   tail -100 C:/xampp/apache/logs/error.log
   ```

### Desbloquear una IP

Editar manualmente:
1. `security/blocked_ips.txt` - Eliminar la IP
2. Ejecutar: `php security/ip_blocker.php --block` para actualizar `.htaccess`

O editar directamente `.htaccess` y eliminar la línea `Require not ip X.X.X.X`

## 📈 Métricas de Seguridad

### Comandos útiles:

```bash
# Ver top 20 IPs atacantes
grep "client denied" C:/xampp/apache/logs/error.log | grep -oE "[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+" | sort | uniq -c | sort -rn | head -20

# Contar ataques hoy
grep "$(date +%d/%b/%Y)" C:/xampp/apache/logs/error.log | grep "denied" | wc -l

# Tipos de archivos más buscados
grep "client denied" C:/xampp/apache/logs/error.log | grep -oE "\.(php|env|git|sql|sh|exe)" | sort | uniq -c | sort -rn
```

## 🔧 Mantenimiento

### Tareas periódicas recomendadas:

- **Diario:** Ejecutar `ip_blocker.php --block`
- **Semanal:** Revisar `alerts.log` y analizar patrones
- **Mensual:** Rotar logs y limpiar IPs bloqueadas antiguas
- **Trimestral:** Revisar y actualizar reglas de `.htaccess`

## ⚠️ Consideraciones Importantes

1. **Backup antes de cambios:**
   Antes de modificar `.htaccess`, hacer backup:
   ```bash
   cp .htaccess .htaccess.backup
   ```

2. **Falsos positivos:**
   Revisar periódicamente las IPs bloqueadas para evitar bloquear usuarios legítimos.

3. **Rendimiento:**
   El rate limiting puede afectar el rendimiento en sitios de alto tráfico.

4. **ModSecurity:**
   Para protección avanzada, considerar instalar ModSecurity (requiere compilación).

## 📞 Soporte

En caso de problemas con las reglas de seguridad:
1. Revisar logs de Apache: `C:/xampp/apache/logs/error.log`
2. Verificar sintaxis de .htaccess
3. Deshabilitar temporalmente secciones específicas comentándolas con `#`

## 🔄 Actualizaciones

Este sistema se actualiza según las amenazas detectadas. Mantener los scripts actualizados y revisar regularmente los logs de seguridad.

---

**Última actualización:** 2025-10-07
**Versión:** 1.0
