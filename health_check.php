<?php
// Script de monitoreo de salud del sistema
header('Content-Type: application/json');

$health = [
    'status' => 'ok',
    'timestamp' => date('Y-m-d H:i:s'),
    'checks' => []
];

// Verificar conexión a base de datos
try {
    require_once __DIR__ . '/config/database.php';
    $db = new Database();
    $pdo = $db->connect();
    $stmt = $pdo->query("SELECT 1");
    $health['checks']['database'] = 'ok';
} catch (Exception $e) {
    $health['status'] = 'error';
    $health['checks']['database'] = 'failed';
    error_log("Health check DB failed: " . $e->getMessage());
}

// Verificar espacio en logs
$logDir = __DIR__ . '/logs';
if (is_dir($logDir)) {
    $freeSpace = disk_free_space($logDir);
    $health['checks']['disk_space'] = $freeSpace > 10 * 1024 * 1024 ? 'ok' : 'warning'; // 10MB mínimo
} else {
    $health['checks']['disk_space'] = 'unknown';
}

// Verificar memoria
$memoryUsage = memory_get_usage(true);
$memoryLimit = ini_get('memory_limit');
$memoryLimitBytes = intval($memoryLimit) * 1024 * 1024;
$health['checks']['memory'] = [
    'used' => $memoryUsage,
    'limit' => $memoryLimitBytes,
    'status' => ($memoryUsage / $memoryLimitBytes) < 0.8 ? 'ok' : 'warning'
];

// Establecer código HTTP según estado
if ($health['status'] !== 'ok') {
    http_response_code(503);
}

echo json_encode($health, JSON_PRETTY_PRINT);
?>