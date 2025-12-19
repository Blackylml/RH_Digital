<?php
// Sistema avanzado de monitoreo y captura de errores

// Configuración de logging mejorada
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/php_errors.log');
ini_set('ignore_repeated_errors', 0); // Capturar errores repetidos
ini_set('ignore_repeated_source', 0);

// Mostrar errores solo en desarrollo
if (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === 'true') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(E_ALL); // Cambiar a E_ALL para capturar todo
}

// Variables globales para tracking
$_RH_ERROR_CONTEXT = [
    'start_time' => microtime(true),
    'start_memory' => memory_get_usage(true),
    'user_id' => $_SESSION['user_id'] ?? 'anonymous',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
];

// Handler personalizado para errores fatales
function handleShutdown() {
    global $_RH_ERROR_CONTEXT;
    
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
        
        // Información detallada del contexto
        $errorId = date('YmdHis') . rand(100, 999);
        $context = $_RH_ERROR_CONTEXT;
        $context['end_time'] = microtime(true);
        $context['end_memory'] = memory_get_usage(true);
        $context['peak_memory'] = memory_get_peak_usage(true);
        $context['execution_time'] = round($context['end_time'] - $context['start_time'], 4);
        $context['memory_used'] = $context['end_memory'] - $context['start_memory'];
        $context['error_id'] = $errorId;
        
        // Log detallado del error fatal
        $logMessage = "FATAL ERROR [{$errorId}]: " . $error['message'] . 
                     " | File: " . $error['file'] . 
                     " | Line: " . $error['line'] . 
                     " | User: " . $context['user_id'] . 
                     " | IP: " . $context['ip'] . 
                     " | URI: " . $context['request_uri'] . 
                     " | Memory: " . round($context['peak_memory'] / 1024 / 1024, 2) . "MB" . 
                     " | Time: " . $context['execution_time'] . "s";
        
        error_log($logMessage);
        
        // Log adicional en archivo crítico
        $criticalLog = __DIR__ . '/logs/critical_errors.log';
        $criticalEntry = date('[Y-m-d H:i:s] ') . "CRITICAL: {$logMessage}" . PHP_EOL;
        $criticalEntry .= "Context: " . json_encode($context) . PHP_EOL;
        $criticalEntry .= str_repeat('-', 100) . PHP_EOL;
        
        file_put_contents($criticalLog, $criticalEntry, FILE_APPEND | LOCK_EX);
        
        // Notificación por email si está configurada
        notifyAdminOfCriticalError($errorId, $error, $context);
        
        // Mostrar página de error con ID único
        if (!headers_sent()) {
            http_response_code(500);
            
            // Crear página de error personalizada con el ID
            $errorPageContent = file_get_contents(__DIR__ . '/error_pages/500.html');
            $errorPageContent = str_replace('<?php echo date(\'YmdHis\') . rand(100,999); ?>', $errorId, $errorPageContent);
            
            echo $errorPageContent;
        }
    }
}

// Handler para excepciones no capturadas
function handleException($exception) {
    global $_RH_ERROR_CONTEXT;
    
    $errorId = date('YmdHis') . rand(100, 999);
    $context = $_RH_ERROR_CONTEXT;
    $context['error_id'] = $errorId;
    
    $logMessage = "UNCAUGHT EXCEPTION [{$errorId}]: " . $exception->getMessage() . 
                 " | File: " . $exception->getFile() . 
                 " | Line: " . $exception->getLine() . 
                 " | User: " . $context['user_id'] . 
                 " | IP: " . $context['ip'] . 
                 " | URI: " . $context['request_uri'];
    
    error_log($logMessage);
    
    // Log stack trace
    error_log("Stack trace [{$errorId}]: " . $exception->getTraceAsString());
    
    if (!headers_sent()) {
        http_response_code(500);
        include_once __DIR__ . '/error_pages/500.html';
    }
}

// Handler para warnings y notices
function handleError($errno, $errstr, $errfile, $errline) {
    global $_RH_ERROR_CONTEXT;
    
    // Solo logear errores significativos para no llenar logs
    if ($errno & (E_ERROR | E_WARNING | E_USER_ERROR | E_USER_WARNING | E_RECOVERABLE_ERROR)) {
        $errorType = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING', 
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR'
        ][$errno] ?? 'UNKNOWN';
        
        $logMessage = "{$errorType}: {$errstr} | File: {$errfile} | Line: {$errline} | User: " . ($_RH_ERROR_CONTEXT['user_id'] ?? 'unknown');
        
        error_log($logMessage);
    }
    
    // No interrumpir la ejecución para warnings
    return false;
}

// Función para notificación por email (si está configurada)
function notifyAdminOfCriticalError($errorId, $error, $context) {
    // Solo notificar en producción y si no hay demasiadas notificaciones recientes
    $notificationFile = __DIR__ . '/logs/last_notification.txt';
    $lastNotification = file_exists($notificationFile) ? (int)file_get_contents($notificationFile) : 0;
    
    // Solo notificar cada 30 minutos máximo
    if ((time() - $lastNotification) > 1800) {
        // Aquí podrías agregar notificación por email si quieres
        // mail('admin@domain.com', "Critical Error [{$errorId}]", "Error occurred...");
        
        file_put_contents($notificationFile, time());
    }
}

// Función de logging mejorada
function logError($message, $context = [], $level = 'ERROR') {
    global $_RH_ERROR_CONTEXT;
    
    $timestamp = date('[Y-m-d H:i:s]');
    $userInfo = "User: " . ($_RH_ERROR_CONTEXT['user_id'] ?? 'unknown') . 
                " | IP: " . ($_RH_ERROR_CONTEXT['ip'] ?? 'unknown');
    
    $log = "{$timestamp} {$level}: {$message} | {$userInfo}";
    
    if (!empty($context)) {
        $log .= ' | Context: ' . json_encode($context);
    }
    
    error_log($log . PHP_EOL, 3, __DIR__ . '/logs/application.log');
}

// Función para monitoreo de performance
function logPerformance($operation, $duration, $memoryUsed = 0) {
    global $_RH_ERROR_CONTEXT;
    
    $timestamp = date('[Y-m-d H:i:s]');
    $userInfo = "User: " . ($_RH_ERROR_CONTEXT['user_id'] ?? 'unknown');
    
    $log = "{$timestamp} PERFORMANCE: {$operation} | Duration: {$duration}s | Memory: " . 
           round($memoryUsed / 1024 / 1024, 2) . "MB | {$userInfo}";
    
    file_put_contents(__DIR__ . '/logs/performance.log', $log . PHP_EOL, FILE_APPEND | LOCK_EX);
    
    // Si es muy lento, también logear como warning
    if ($duration > 5) {
        logError("Slow operation detected: {$operation} took {$duration}s", [], 'WARNING');
    }
}

// Registrar handlers
register_shutdown_function('handleShutdown');
set_exception_handler('handleException');
set_error_handler('handleError');

// Log del inicio de la request
if (!headers_sent()) {
    logError("Request started: " . ($_SERVER['REQUEST_URI'] ?? 'unknown'), [], 'INFO');
}
?>