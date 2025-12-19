# Guía de Seguridad - Sistema RH

## 🔒 Medidas de Seguridad Implementadas

### 1. Autenticación y Sesiones
- **Login seguro** con límite de intentos (5 máximo)
- **Bloqueo temporal** de 15 minutos tras intentos fallidos
- **Regeneración de ID de sesión** para prevenir session fixation
- **Timeout automático** de sesiones (1 hora de inactividad)
- **Monitoreo de IP** y User-Agent por sesión

### 2. Autorización por Roles
- **Middleware de protección** automático por rutas
- **Verificación de permisos** granular por tipo de usuario
- **Páginas de acceso denegado** personalizadas

### 3. Protección CSRF
- **Tokens CSRF** para todas las operaciones POST
- **Validación automática** en formularios
- **Regeneración de tokens** por sesión

### 4. Headers de Seguridad
- **X-Content-Type-Options**: nosniff
- **X-Frame-Options**: DENY  
- **X-XSS-Protection**: 1; mode=block
- **Strict-Transport-Security** (HTTPS)
- **Content-Security-Policy** básico

### 5. Protección de Archivos
- **Acceso denegado** a archivos sensibles (.sql, .log, .txt)
- **Directorio config/** completamente protegido
- **Directorio logs/** inaccesible
- **Uploads/** sin ejecución de scripts

### 6. Validación de Entrada
- **Sanitización automática** de inputs
- **Filtros por tipo** (int, email, url, string)
- **Escape de HTML** para prevenir XSS

### 7. Logging de Seguridad
- **Registro de eventos** críticos
- **Log de intentos fallidos** de login
- **Monitoreo de cambios de IP**
- **Registro de accesos denegados**

## 🚀 Archivos Nuevos Creados

### Configuración
- `config/security.php` - Gestor principal de seguridad
- `config/.htaccess` - Protección de configuración

### Autenticación
- `auth/secure_login.php` - Login seguro mejorado
- `auth/secure_logout.php` - Logout con limpieza completa
- `middleware/auth_guard.php` - Middleware de protección

### Protección
- `.htaccess` - Configuración de servidor
- `logs/.htaccess` - Protección de logs

## 🛡️ Cómo Usar

### Proteger una página nueva:
```php
<?php
// Al inicio del archivo
require_once '../middleware/auth_guard.php';

// Solo usuarios autenticados
AuthGuard::requireAuth(true); // true = usar login seguro

// Solo roles específicos
AuthGuard::requireRole(['rh', 'supervisor']);

// Protección completa (auth + role + csrf)
AuthGuard::protect(['rh'], true);
?>
```

### Agregar CSRF a formularios:
```php
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo SecurityManager::getCSRFToken(); ?>">
    <!-- resto del formulario -->
</form>
```

### Sanitizar entrada de datos:
```php
$username = SecurityManager::sanitizeInput($_POST['username']);
$email = SecurityManager::sanitizeInput($_POST['email'], 'email');
$age = SecurityManager::sanitizeInput($_POST['age'], 'int');
```

## 📊 Monitoreo

### Ver logs de seguridad:
```bash
tail -f logs/security.log
```

### Verificar intentos de login:
Los intentos fallidos se registran automáticamente con:
- IP del cliente
- User-Agent
- Timestamp
- Usuario intentado

## ⚠️ Para Producción

### Configurar IPs permitidas (opcional):
```php
// En security.php línea 11
private static $allowedIPs = ['192.168.1.100', '203.0.113.1'];
```

### Ajustar timeouts:
```php
// En security.php
private static $sessionTimeout = 1800; // 30 minutos
private static $lockoutTime = 1800;    // 30 minutos
```

### Habilitar HTTPS:
1. Obtener certificado SSL
2. Configurar servidor web
3. Las headers HSTS se aplicarán automáticamente

## 🔧 Testing

### Verificar protecciones:
1. **Login**: Intentar 6 veces con credenciales incorrectas
2. **CSRF**: Enviar POST sin token
3. **Roles**: Acceder con usuario sin permisos
4. **Sesión**: Esperar timeout y intentar acceder
5. **Archivos**: Intentar acceder a `/config/database.php`

### Debug de rutas:
Agregar `?debug_env=1` a cualquier URL para ver configuración de rutas.

## 📝 Notas Importantes

- **Sin hash de contraseñas** por requerimiento de testing
- **Compatible con hosting compartido**
- **Rutas dinámicas** para máxima portabilidad  
- **Logs automáticos** de eventos de seguridad
- **Protección automática** por rutas

## 🆘 Solución de Problemas

### Error "Token CSRF inválido":
- Recargar la página
- Verificar que el formulario incluya el token

### "Acceso denegado por rol":
- Verificar tipo de usuario en base de datos
- Revisar configuración de roles en auth_guard.php

### Sesión expira muy rápido:
- Ajustar `$sessionTimeout` en security.php
- Verificar configuración de PHP session.gc_maxlifetime

---

**Sistema RH - Configuración de Seguridad Avanzada**  
*Sin contraseñas hasheadas para facilitar testing*