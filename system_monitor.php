<?php
// Monitor del sistema en tiempo real (versión ligera para producción)
header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once __DIR__ . '/error_handler.php';

$action = $_GET['action'] ?? 'status';

switch($action) {
    case 'status':
        getSystemStatus();
        break;
    case 'recent_errors':
        getRecentErrors();
        break;
    case 'clear_logs':
        clearOldLogs();
        break;
    default:
        echo json_encode(['error' => 'Invalid action']);
}

function getSystemStatus() {
    $status = [
        'timestamp' => date('Y-m-d H:i:s'),
        'status' => 'ok',
        'uptime' => getUptime(),
        'memory' => [
            'used' => memory_get_usage(true),
            'peak' => memory_get_peak_usage(true),
            'used_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)
        ],
        'logs' => []
    ];
    
    // Verificar logs recientes
    $logFiles = [
        'critical' => __DIR__ . '/logs/critical_errors.log',
        'php' => __DIR__ . '/logs/php_errors.log',
        'application' => __DIR__ . '/logs/application.log'
    ];
    
    foreach ($logFiles as $name => $file) {
        if (file_exists($file)) {
            $size = filesize($file);
            $modified = filemtime($file);
            $recentActivity = (time() - $modified) < 300; // Últimos 5 minutos
            
            $status['logs'][$name] = [
                'exists' => true,
                'size_kb' => round($size / 1024, 2),
                'last_modified' => date('Y-m-d H:i:s', $modified),
                'recent_activity' => $recentActivity
            ];
            
            // Revisar errores críticos recientes
            if ($name === 'critical' && $recentActivity) {
                $status['status'] = 'warning';
                $status['alert'] = 'Recent critical errors detected';
            }
        } else {
            $status['logs'][$name] = ['exists' => false];
        }
    }
    
    // Verificar DB
    try {
        require_once __DIR__ . '/config/database.php';
        $db = new Database();
        $pdo = $db->connect();
        
        $start = microtime(true);
        $stmt = $pdo->query("SELECT 1");
        $dbTime = microtime(true) - $start;
        
        $status['database'] = [
            'status' => 'ok',
            'response_time' => round($dbTime * 1000, 2) // ms
        ];
        
    } catch (Exception $e) {
        $status['database'] = [
            'status' => 'error',
            'error' => $e->getMessage()
        ];
        $status['status'] = 'error';
    }
    
    echo json_encode($status, JSON_PRETTY_PRINT);
}

function getRecentErrors() {
    $errors = [
        'timestamp' => date('Y-m-d H:i:s'),
        'critical' => [],
        'php' => []
    ];
    
    // Errores críticos (últimos 10)
    $criticalFile = __DIR__ . '/logs/critical_errors.log';
    if (file_exists($criticalFile)) {
        $lines = file($criticalFile, FILE_IGNORE_NEW_LINES);
        $recent = array_slice($lines, -10);
        
        foreach ($recent as $line) {
            if (strpos($line, 'CRITICAL:') !== false) {
                $errors['critical'][] = $line;
            }
        }
    }
    
    // Errores PHP (últimos 5)
    $phpFile = __DIR__ . '/logs/php_errors.log';
    if (file_exists($phpFile)) {
        $lines = file($phpFile, FILE_IGNORE_NEW_LINES);
        $recent = array_slice($lines, -5);
        $errors['php'] = $recent;
    }
    
    echo json_encode($errors, JSON_PRETTY_PRINT);
}

function clearOldLogs() {
    $result = [
        'timestamp' => date('Y-m-d H:i:s'),
        'cleared' => []
    ];
    
    $logFiles = [
        'php_errors.log',
        'application.log', 
        'performance.log'
    ];
    
    foreach ($logFiles as $logFile) {
        $filepath = __DIR__ . '/logs/' . $logFile;
        
        if (file_exists($filepath)) {
            $size = filesize($filepath);
            
            // Solo limpiar si es mayor a 5MB
            if ($size > 5 * 1024 * 1024) {
                // Mantener solo las últimas 100 líneas
                $lines = file($filepath);
                $keepLines = array_slice($lines, -100);
                
                file_put_contents($filepath, implode('', $keepLines));
                
                $result['cleared'][] = [
                    'file' => $logFile,
                    'old_size_mb' => round($size / 1024 / 1024, 2),
                    'new_size_mb' => round(filesize($filepath) / 1024 / 1024, 2)
                ];
            }
        }
    }
    
    echo json_encode($result, JSON_PRETTY_PRINT);
}

function getUptime() {
    // Aproximar uptime basado en cuando se creó el primer log
    $logFiles = glob(__DIR__ . '/logs/*.log');
    $oldestTime = time();
    
    foreach ($logFiles as $file) {
        $created = filectime($file);
        if ($created < $oldestTime) {
            $oldestTime = $created;
        }
    }
    
    $uptimeSeconds = time() - $oldestTime;
    $hours = floor($uptimeSeconds / 3600);
    $minutes = floor(($uptimeSeconds % 3600) / 60);
    
    return "{$hours}h {$minutes}m";
}
?>