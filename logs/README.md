# Sistema de Logs - Sistema RH

## Archivos de Log

### `php_errors.log`
- Errores PHP estándar del sistema
- Se genera automáticamente

### `critical_errors.log` 
- **ARCHIVO CLAVE**: Errores fatales que causan pantalla blanca
- Incluye contexto completo (usuario, IP, memoria, tiempo)
- Cada error tiene ID único para seguimiento

### `application.log`
- Logs de la aplicación
- Eventos importantes del sistema
- Performance warnings

### `performance.log`
- Operaciones lentas (>5 segundos)  
- Uso de memoria
- Cuellos de botella

### `security.log`
- Logs de seguridad existentes
- Logins/logouts

## Monitoreo

Cuando ocurra la pantalla blanca:

1. **Revisar**: `critical_errors.log` PRIMERO
2. **Buscar**: Error ID único en página de error
3. **Analizar**: Contexto completo del fallo

## Limpieza Automática

Los logs se rotan para evitar que crezcan demasiado.