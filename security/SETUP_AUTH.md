# 🔐 Configuración de Autenticación para Dashboard

## Configurar Protección con Contraseña

Para proteger el dashboard de seguridad con usuario y contraseña:

### Opción 1: Usando htpasswd (Recomendado)

1. **Abrir terminal/CMD en el directorio security:**
   ```bash
   cd C:\xampp\htdocs\web\RhDigital\security
   ```

2. **Crear archivo de contraseñas:**
   ```bash
   C:\xampp\apache\bin\htpasswd.exe -c .htpasswd admin
   ```

   Te pedirá una contraseña. Ingrésala dos veces.

3. **Descomentar las líneas en `security/.htaccess`:**

   Buscar la sección:
   ```apache
   # AuthType Basic
   # AuthName "Dashboard de Seguridad"
   # AuthUserFile "C:/xampp/htdocs/web/RhDigital/security/.htpasswd"
   # Require valid-user
   ```

   Eliminar los `#` para activarla:
   ```apache
   AuthType Basic
   AuthName "Dashboard de Seguridad"
   AuthUserFile "C:/xampp/htdocs/web/RhDigital/security/.htpasswd"
   Require valid-user
   ```

4. **Probar acceso:**
   - Visitar: `http://localhost/web/RhDigital/security/dashboard.php`
   - Debería pedir usuario y contraseña

### Opción 2: Usando PHP Session (Alternativo)

Si prefieres autenticación por sesión PHP:

1. **Crear archivo de login:**

Crear `security/login.php`:
```php
<?php
session_start();

$ADMIN_USER = 'admin';
$ADMIN_PASS = 'tu_contraseña_segura'; // Cambiar esto

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['username'] === $ADMIN_USER &&
        $_POST['password'] === $ADMIN_PASS) {
        $_SESSION['admin'] = true;
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Credenciales incorrectas';
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Dashboard de Seguridad</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            width: 300px;
        }
        h2 { color: #667eea; text-align: center; }
        input {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        button {
            width: 100%;
            padding: 10px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover { background: #5568d3; }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>🔐 Login</h2>
        <?php if (isset($error)): ?>
            <p class="error"><?= $error ?></p>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Ingresar</button>
        </form>
    </div>
</body>
</html>
```

2. **Descomentar la protección en `dashboard.php`:**

En la línea 7-10 de `dashboard.php`, descomentar:
```php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
```

### Opción 3: Restricción por IP (Más Simple)

Ya está configurada por defecto. Solo permite acceso desde `localhost`.

Para permitir otras IPs, editar `security/.htaccess`:
```apache
<RequireAll>
    Require ip 127.0.0.1
    Require ip ::1
    Require ip 192.168.1.100  # Agregar IP permitida
</RequireAll>
```

## Agregar Usuarios Adicionales

Con htpasswd:
```bash
# Agregar otro usuario (sin -c para no sobrescribir)
C:\xampp\apache\bin\htpasswd.exe .htpasswd usuario2
```

## Cambiar Contraseña

```bash
C:\xampp\apache\bin\htpasswd.exe .htpasswd admin
```

## Eliminar Usuario

Editar manualmente `.htpasswd` y eliminar la línea del usuario.

## Recomendaciones de Seguridad

1. **Usar HTTPS:** Si el servidor está en producción, configurar SSL/TLS
2. **Contraseñas fuertes:** Mínimo 12 caracteres, con números y símbolos
3. **Cambiar credenciales por defecto:** Nunca usar 'admin/admin'
4. **Limitar intentos de login:** Implementar rate limiting
5. **Logs de acceso:** Revisar regularmente quién accede al dashboard

## Troubleshooting

**Error: "Internal Server Error"**
- Verificar que la ruta en `AuthUserFile` sea correcta y absoluta
- Verificar permisos del archivo `.htpasswd`

**No pide contraseña:**
- Verificar que mod_auth_basic esté habilitado en Apache
- Revisar la sintaxis de `.htaccess`

**Contraseña no funciona:**
- Recrear el archivo `.htpasswd`
- Verificar que no haya espacios extra en las directivas

---

**IMPORTANTE:** No subir el archivo `.htpasswd` a repositorios públicos. Agregarlo a `.gitignore`.
