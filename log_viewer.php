<?php
// Visor de logs para análisis rápido
require_once __DIR__ . '/error_handler.php';

if (!isset($_GET['log'])) {
    die('Usa: ?log=critical|php|app|performance');
}

$logType = $_GET['log'];
$lines = (int)($_GET['lines'] ?? 50);

echo "<h2>📋 Visor de Logs - " . ucfirst($logType) . "</h2>";

$logFiles = [
    'critical' => __DIR__ . '/logs/critical_errors.log',
    'php' => __DIR__ . '/logs/php_errors.log', 
    'app' => __DIR__ . '/logs/application.log',
    'performance' => __DIR__ . '/logs/performance.log'
];

if (!isset($logFiles[$logType])) {
    die("Tipo de log inválido");
}

$logFile = $logFiles[$logType];

echo "<div style='background: #000; color: #0f0; padding: 15px; font-family: monospace; border-radius: 8px;'>";

if (!file_exists($logFile)) {
    echo "<div style='color: #yellow;'>📝 Archivo de log no existe aún: {$logFile}</div>";
} else {
    $fileSize = filesize($logFile);
    $lastModified = date('Y-m-d H:i:s', filemtime($logFile));
    
    echo "<div style='color: #cyan; margin-bottom: 10px;'>";
    echo "📁 Archivo: {$logFile}<br>";
    echo "📏 Tamaño: " . round($fileSize / 1024, 2) . " KB<br>";
    echo "🕒 Modificado: {$lastModified}<br>";
    echo "👁️ Mostrando últimas {$lines} líneas<br>";
    echo "</div>";
    
    $content = file($logFile, FILE_IGNORE_NEW_LINES);
    $recentLines = array_slice($content, -$lines);
    
    if (empty($recentLines)) {
        echo "<div style='color: #yellow;'>📝 Log vacío o sin entradas recientes</div>";
    } else {
        foreach ($recentLines as $line) {
            $color = '#0f0'; // Verde por defecto
            
            // Colorear según tipo de mensaje
            if (strpos($line, 'CRITICAL') !== false || strpos($line, 'FATAL') !== false) {
                $color = '#ff0000'; // Rojo
            } elseif (strpos($line, 'WARNING') !== false) {
                $color = '#ffff00'; // Amarillo
            } elseif (strpos($line, 'ERROR') !== false) {
                $color = '#ff8800'; // Naranja
            } elseif (strpos($line, 'INFO') !== false) {
                $color = '#00ffff'; // Cyan
            } elseif (strpos($line, 'PERFORMANCE') !== false) {
                $color = '#ff00ff'; // Magenta
            }
            
            echo "<div style='color: {$color}; margin-bottom: 2px;'>" . htmlspecialchars($line) . "</div>";
        }
    }
}

echo "</div>";

// Navegación entre logs
echo "<br><div style='margin-top: 20px;'>";
echo "<h3>📊 Navegación de Logs:</h3>";
echo "<a href='?log=critical&lines={$lines}' style='color: red; margin-right: 15px;'>🔴 Critical</a>";
echo "<a href='?log=php&lines={$lines}' style='color: orange; margin-right: 15px;'>🟠 PHP Errors</a>";
echo "<a href='?log=app&lines={$lines}' style='color: blue; margin-right: 15px;'>🔵 Application</a>";
echo "<a href='?log=performance&lines={$lines}' style='color: purple; margin-right: 15px;'>🟣 Performance</a>";
echo "</div>";

echo "<br><div style='margin-top: 20px;'>";
echo "<h3>🔢 Cantidad de líneas:</h3>";
foreach ([10, 25, 50, 100, 200] as $lineCount) {
    $current = ($lineCount == $lines) ? " style='font-weight: bold; color: red;'" : "";
    echo "<a href='?log={$logType}&lines={$lineCount}'{$current} style='margin-right: 10px;'>{$lineCount}</a>";
}
echo "</div>";

// Estadísticas rápidas
if (file_exists($logFiles['critical'])) {
    $criticalContent = file_get_contents($logFiles['critical']);
    $errorCount = substr_count($criticalContent, 'CRITICAL');
    
    if ($errorCount > 0) {
        echo "<br><div style='background: #red; color: white; padding: 10px; border-radius: 5px;'>";
        echo "<h3>⚠️ ALERTA: {$errorCount} errores críticos registrados</h3>";
        echo "<p>Revisa el log crítico para análisis detallado</p>";
        echo "</div>";
    }
}
?>