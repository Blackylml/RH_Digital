<?php
/**
 * Configuración de seguridad para producción
 * Medidas de seguridad sin hashear contraseñas (para testing)
 */

// Prevenir acceso directo a este archivo
if (!defined('RH_SYSTEM')) {
    http_response_code(403);
    exit('Acceso denegado');
}

require_once __DIR__ . '/env_loader.php';

class SecurityManager {
    
    private static $maxLoginAttempts;
    private static $lockoutTime;
    private static $sessionTimeout;
    private static $allowedIPs = []; // Array de IPs permitidas (vacío = todas)
    
    /**
     * Initialize security settings from environment
     */
    private static function initSettings() {
        if (self::$maxLoginAttempts === null) {
            self::$maxLoginAttempts = (int) env('MAX_LOGIN_ATTEMPTS', 5);
            self::$lockoutTime = (int) env('LOCKOUT_TIME', 900);
            self::$sessionTimeout = (int) env('SESSION_TIMEOUT', 3600);
        }
    }
    
    /**
     * Verificar límite de intentos de login
     */
    public static function checkLoginAttempts($username) {
        self::initSettings();
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = [];
        }
        
        $attempts = $_SESSION['login_attempts'][$username] ?? ['count' => 0, 'last_attempt' => 0];
        
        // Si han pasado más de 15 minutos, resetear intentos
        if (time() - $attempts['last_attempt'] > self::$lockoutTime) {
            $_SESSION['login_attempts'][$username] = ['count' => 0, 'last_attempt' => 0];
            return true;
        }
        
        // Si excede el límite, bloquear
        if ($attempts['count'] >= self::$maxLoginAttempts) {
            $timeLeft = self::$lockoutTime - (time() - $attempts['last_attempt']);
            throw new Exception("Cuenta bloqueada. Intente nuevamente en " . ceil($timeLeft/60) . " minutos.");
        }
        
        return true;
    }
    
    /**
     * Registrar intento fallido de login
     */
    public static function recordFailedLogin($username) {
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = [];
        }
        
        $attempts = $_SESSION['login_attempts'][$username] ?? ['count' => 0, 'last_attempt' => 0];
        $_SESSION['login_attempts'][$username] = [
            'count' => $attempts['count'] + 1,
            'last_attempt' => time()
        ];
        
        // Log del intento fallido
        self::logSecurity("Login fallido para usuario: $username desde IP: " . self::getClientIP());
    }
    
    /**
     * Limpiar intentos de login tras éxito
     */
    public static function clearLoginAttempts($username) {
        if (isset($_SESSION['login_attempts'][$username])) {
            unset($_SESSION['login_attempts'][$username]);
        }
    }
    
    /**
     * Verificar IP permitida
     */
    public static function checkAllowedIP() {
        if (empty(self::$allowedIPs)) {
            return true; // Si no hay restricciones, permitir todas
        }
        
        $clientIP = self::getClientIP();
        if (!in_array($clientIP, self::$allowedIPs)) {
            self::logSecurity("Acceso denegado desde IP no autorizada: $clientIP");
            return false;
        }
        
        return true;
    }
    
    /**
     * Validar sesión activa
     */
    public static function validateSession() {
        // Verificar si la sesión existe
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['last_activity'])) {
            return false;
        }
        
        // Verificar timeout de sesión
        if (time() - $_SESSION['last_activity'] > self::$sessionTimeout) {
            self::logSecurity("Sesión expirada para usuario ID: " . $_SESSION['user_id']);
            return false;
        }
        
        // Verificar cambio de IP (opcional - para mayor seguridad)
        if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== self::getClientIP()) {
            self::logSecurity("Cambio de IP detectado. Usuario ID: " . $_SESSION['user_id'] . " IP anterior: " . $_SESSION['ip_address'] . " IP actual: " . self::getClientIP());
            // Puedes decidir si esto invalida la sesión o solo lo registras
        }
        
        // Actualizar última actividad
        $_SESSION['last_activity'] = time();
        
        return true;
    }
    
    /**
     * Configurar sesión segura
     */
    public static function setupSecureSession($userId, $username, $userType) {
        // Regenerar ID de sesión para prevenir session fixation
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $userId;
        $_SESSION['nombre_usuario'] = $username;
        $_SESSION['tipo_usuario'] = $userType;
        $_SESSION['last_activity'] = time();
        $_SESSION['ip_address'] = self::getClientIP();
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Token CSRF
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        
        self::logSecurity("Login exitoso para usuario: $username desde IP: " . self::getClientIP());
    }
    
    /**
     * Validar token CSRF
     */
    public static function validateCSRF($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Obtener token CSRF
     */
    public static function getCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Limpiar datos sensibles de logs
     */
    public static function sanitizeForLog($data) {
        $sensitive = ['password', 'passwd', 'pwd', 'token', 'key'];
        if (is_array($data)) {
            foreach ($sensitive as $field) {
                if (isset($data[$field])) {
                    $data[$field] = '[REDACTED]';
                }
            }
        }
        return $data;
    }
    
    /**
     * Obtener IP real del cliente
     */
    public static function getClientIP() {
        $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }
    
    /**
     * Log de eventos de seguridad
     */
    public static function logSecurity($message) {
        $logFile = dirname(__DIR__) . '/logs/security.log';
        $logDir = dirname($logFile);
        
        // Crear directorio de logs si no existe
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        $timestamp = date('Y-m-d H:i:s');
        $ip = self::getClientIP();
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $logEntry = "[$timestamp] IP: $ip | UA: $userAgent | $message" . PHP_EOL;
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Validar entrada de datos
     */
    public static function sanitizeInput($input, $type = 'string') {
        switch ($type) {
            case 'int':
                return filter_var($input, FILTER_VALIDATE_INT);
            case 'email':
                return filter_var($input, FILTER_VALIDATE_EMAIL);
            case 'url':
                return filter_var($input, FILTER_VALIDATE_URL);
            case 'string':
            default:
                return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * Verificar cabeceras de seguridad
     */
    public static function setSecurityHeaders() {
        // Prevenir XSS
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('X-XSS-Protection: 1; mode=block');
        
        // HTTPS en producción
        if (self::isProduction()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        
        // CSP básico - solo recursos locales
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; font-src 'self'; connect-src 'self'; img-src 'self' data:;");
    }
    
    /**
     * Detectar si está en producción
     */
    public static function isProduction() {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        return !in_array($host, ['localhost', '127.0.0.1', '::1']) && 
               !preg_match('/\.local$/', $host);
    }
    
    /**
     * Destruir sesión de forma segura
     */
    public static function destroySession() {
        if (isset($_SESSION['user_id'])) {
            self::logSecurity("Logout para usuario ID: " . $_SESSION['user_id']);
        }
        
        // Destruir todas las variables de sesión
        $_SESSION = array();
        
        // Eliminar cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destruir sesión
        session_destroy();
    }
}

// Configurar headers de seguridad al cargar
SecurityManager::setSecurityHeaders();
?>