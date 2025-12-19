<?php
/**
 * Middleware de autenticación y autorización
 * Incluir este archivo al inicio de cada página protegida
 */

if (!defined('RH_SYSTEM')) {
    define('RH_SYSTEM', true);
}

require_once dirname(__DIR__) . '/config/security.php';
require_once dirname(__DIR__) . '/config/paths.php';

class AuthGuard {
    
    /**
     * Verificar autenticación básica
     */
    public static function requireAuth() {
        // La sesión ya está iniciada por init.php

        // Verificar si la sesión es válida
        if (!SecurityManager::validateSession()) {
            self::redirectToLogin();
        }

        return true;
    }
    
    /**
     * Verificar permisos por tipo de usuario
     */
    public static function requireRole($allowedRoles) {
        self::requireAuth();
        
        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }
        
        $userType = $_SESSION['tipo_usuario'] ?? '';
        
        if (!in_array($userType, $allowedRoles)) {
            SecurityManager::logSecurity("Acceso denegado por rol. Usuario: " . ($_SESSION['nombre_usuario'] ?? 'unknown') . " intentó acceder con rol: $userType");
            
            http_response_code(403);
            self::showAccessDenied();
        }
        
        return true;
    }
    
    /**
     * Verificar token CSRF para operaciones POST
     */
    public static function requireCSRF() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
            
            if (!SecurityManager::validateCSRF($token)) {
                SecurityManager::logSecurity("Token CSRF inválido desde IP: " . SecurityManager::getClientIP());
                
                http_response_code(419);
                exit(json_encode([
                    'error' => true,
                    'message' => 'Token de seguridad inválido. Recargue la página.'
                ]));
            }
        }
        
        return true;
    }
    
    /**
     * Middleware completo (auth + role + csrf)
     */
    public static function protect($allowedRoles = null, $requireCSRF = true) {
        self::requireAuth();
        
        if ($allowedRoles !== null) {
            self::requireRole($allowedRoles);
        }
        
        if ($requireCSRF) {
            self::requireCSRF();
        }
        
        return true;
    }
    
    /**
     * Redireccionar al login
     */
    private static function redirectToLogin() {
        // Limpiar cualquier output previo
        if (ob_get_length()) ob_clean();
        
        $loginUrl = rhUrl('index.php');
        
        // Si es una petición AJAX, devolver JSON
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'error' => true,
                'message' => 'Sesión expirada',
                'redirect' => $loginUrl
            ]);
            exit;
        }
        
        // Redirección normal
        header('Location: ' . $loginUrl);
        exit;
    }
    
    /**
     * Mostrar página de acceso denegado
     */
    private static function showAccessDenied() {
        ?>
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Acceso Denegado - Sistema RH</title>
            <link rel="stylesheet" href="../assets/css/fonts.css">
            <link rel="stylesheet" href="../assets/css/tailwind.css">
            <script src="../assets/js/feather.min.js"></script>
        </head>
        <body class="bg-gray-100 min-h-screen flex items-center justify-center">
            <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-8 text-center">
                <div class="bg-red-100 rounded-full w-20 h-20 flex items-center justify-center mx-auto mb-6">
                    <i data-feather="shield-off" class="w-10 h-10 text-red-600"></i>
                </div>
                
                <h1 class="text-2xl font-bold text-gray-800 mb-4">Acceso Denegado</h1>
                <p class="text-gray-600 mb-6">No tienes permisos para acceder a esta sección del sistema.</p>
                
                <div class="space-y-3">
                    <a href="<?php echo rhUrl('dashboard.php'); ?>" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg inline-block transition-colors">
                        <i data-feather="home" class="w-4 h-4 inline mr-2"></i>
                        Ir al Dashboard
                    </a>
                    
                    <a href="<?php echo rhUrl('auth/logout.php'); ?>" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-6 rounded-lg inline-block transition-colors">
                        <i data-feather="log-out" class="w-4 h-4 inline mr-2"></i>
                        Cerrar Sesión
                    </a>
                </div>
                
                <div class="mt-6 text-sm text-gray-500">
                    <p>Si necesitas acceso, contacta al administrador del sistema.</p>
                    <p class="mt-2">IP: <?php echo SecurityManager::getClientIP(); ?></p>
                </div>
            </div>
            
            <script>feather.replace();</script>
        </body>
        </html>
        <?php
        exit;
    }
    
    /**
     * Obtener información del usuario actual
     */
    public static function user() {
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['nombre_usuario'] ?? null,
            'type' => $_SESSION['tipo_usuario'] ?? null,
            'last_activity' => $_SESSION['last_activity'] ?? null,
            'ip' => $_SESSION['ip_address'] ?? null
        ];
    }
    
    /**
     * Verificar si el usuario tiene un rol específico
     */
    public static function hasRole($role) {
        return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === $role;
    }
    
    /**
     * Verificar si el usuario tiene cualquiera de los roles dados
     */
    public static function hasAnyRole($roles) {
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        
        $userType = $_SESSION['tipo_usuario'] ?? '';
        return in_array($userType, $roles);
    }
}

// Auto-proteger archivos que incluyan este middleware
// Solo se ejecuta si no se está definiendo manualmente la protección
if (!defined('SKIP_AUTO_PROTECTION')) {
    // Determinar tipo de protección basado en la ruta del archivo
    $currentFile = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Rutas que requieren roles específicos
    if (strpos($currentFile, '/revisiones/rh.php') !== false) {
        AuthGuard::protect(['rh']);
    } elseif (strpos($currentFile, '/revisiones/gerencia.php') !== false) {
        AuthGuard::protect(['revisor']);
    } elseif (strpos($currentFile, '/revisiones/consulta.php') !== false) {
        AuthGuard::protect(['revisor_lectura']);
    } elseif (strpos($currentFile, '/revisiones/consulta_vacaciones.php') !== false) {
        AuthGuard::protect(['revisor_lectura']);
    } elseif (strpos($currentFile, '/revisiones/consulta_prestamos.php') !== false) {
        AuthGuard::protect(['revisor_lectura']);
    } elseif (strpos($currentFile, '/revisiones/lean.php') !== false) {
        AuthGuard::protect(['lean']);
    } elseif (strpos($currentFile, '/seguridad/') !== false) {
        AuthGuard::protect(['seguridad']);
    } elseif (strpos($currentFile, '/empleados/') !== false) {
        AuthGuard::protect(['rh', 'supervisor']);
    } else {
        // Protección básica para el resto de archivos
        AuthGuard::requireAuth();
    }
}
?>