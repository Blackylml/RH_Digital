<?php
/**
 * Sistema de Monitoreo de Seguridad
 * Monitorea logs de Apache en tiempo real y envía alertas
 */

class SecurityMonitor {
    private $logFile = 'C:/xampp/apache/logs/error.log';
    private $accessLogFile = 'C:/xampp/apache/logs/access.log';
    private $alertFile = 'C:/xampp/htdocs/web/RhDigital/security/alerts.log';
    private $thresholds = [
        'attacks_per_minute' => 10,
        'attacks_per_hour' => 100,
        'unique_ips_per_hour' => 20
    ];

    /**
     * Analiza últimas N líneas del log
     */
    public function getTailLines($file, $lines = 100) {
        if (!file_exists($file)) {
            return [];
        }

        $output = [];
        exec("tail -n $lines " . escapeshellarg($file) . " 2>&1", $output);
        return $output;
    }

    /**
     * Detecta patrones de ataque en tiempo real
     */
    public function detectAttackPatterns($minutes = 5) {
        $lines = $this->getTailLines($this->logFile, 500);
        $now = time();
        $timeWindow = $minutes * 60;

        $attacks = [];
        $ips = [];

        foreach ($lines as $line) {
            // Parsear timestamp del log de Apache
            if (preg_match('/\[(.*?)\]/', $line, $timeMatch)) {
                $logTime = strtotime($timeMatch[1]);

                if (($now - $logTime) <= $timeWindow) {
                    // Detectar denegaciones
                    if (preg_match('/client denied by server configuration/', $line)) {
                        if (preg_match('/\[client ([\d\.]+):/', $line, $ipMatch)) {
                            $ip = $ipMatch[1];
                            if ($ip !== '127.0.0.1') {
                                $attacks[] = [
                                    'ip' => $ip,
                                    'time' => $logTime,
                                    'line' => $line
                                ];
                                $ips[$ip] = isset($ips[$ip]) ? $ips[$ip] + 1 : 1;
                            }
                        }
                    }
                }
            }
        }

        return [
            'total_attacks' => count($attacks),
            'unique_ips' => count($ips),
            'ip_counts' => $ips,
            'attacks' => $attacks,
            'time_window' => $minutes
        ];
    }

    /**
     * Analiza códigos de respuesta HTTP sospechosos
     */
    public function analyzeHTTPResponses($minutes = 5) {
        $lines = $this->getTailLines($this->accessLogFile, 500);
        $now = time();
        $timeWindow = $minutes * 60;

        $suspicious = [];

        foreach ($lines as $line) {
            // Parsear línea de access log
            if (preg_match('/^([\d\.]+).*?\[(.*?)\].*? (\d{3}) /', $line, $matches)) {
                $ip = $matches[1];
                $timestamp = $matches[2];
                $statusCode = $matches[3];

                // Códigos sospechosos
                if (in_array($statusCode, ['403', '404', '500', '503'])) {
                    $logTime = strtotime($timestamp);

                    if (($now - $logTime) <= $timeWindow && $ip !== '127.0.0.1') {
                        if (!isset($suspicious[$ip])) {
                            $suspicious[$ip] = [];
                        }
                        if (!isset($suspicious[$ip][$statusCode])) {
                            $suspicious[$ip][$statusCode] = 0;
                        }
                        $suspicious[$ip][$statusCode]++;
                    }
                }
            }
        }

        return $suspicious;
    }

    /**
     * Genera alerta si se superan umbrales
     */
    public function checkThresholds($data) {
        $alerts = [];

        if ($data['total_attacks'] >= $this->thresholds['attacks_per_minute'] * $data['time_window']) {
            $alerts[] = [
                'level' => 'HIGH',
                'type' => 'MASS_ATTACK',
                'message' => "Se detectaron {$data['total_attacks']} intentos de ataque en {$data['time_window']} minutos",
                'data' => $data
            ];
        }

        if ($data['unique_ips'] >= $this->thresholds['unique_ips_per_hour']) {
            $alerts[] = [
                'level' => 'MEDIUM',
                'type' => 'DISTRIBUTED_ATTACK',
                'message' => "Se detectaron {$data['unique_ips']} IPs únicas atacando",
                'data' => $data
            ];
        }

        // Alertar sobre IPs individuales muy agresivas
        foreach ($data['ip_counts'] as $ip => $count) {
            if ($count >= 20) {
                $alerts[] = [
                    'level' => 'HIGH',
                    'type' => 'AGGRESSIVE_IP',
                    'message' => "IP $ip realizó $count intentos de ataque",
                    'data' => ['ip' => $ip, 'count' => $count]
                ];
            }
        }

        return $alerts;
    }

    /**
     * Guarda alertas en archivo
     */
    public function logAlert($alert) {
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] [{$alert['level']}] {$alert['type']}: {$alert['message']}\n";

        file_put_contents($this->alertFile, $logEntry, FILE_APPEND);
    }

    /**
     * Muestra reporte de monitoreo
     */
    public function displayReport($data, $alerts, $httpData) {
        echo "\n╔══════════════════════════════════════════════════╗\n";
        echo "║     REPORTE DE MONITOREO DE SEGURIDAD          ║\n";
        echo "╚══════════════════════════════════════════════════╝\n\n";

        echo "Período analizado: Últimos {$data['time_window']} minutos\n";
        echo "Fecha/Hora: " . date('Y-m-d H:i:s') . "\n\n";

        echo "📊 ESTADÍSTICAS:\n";
        echo "  • Total de intentos de ataque: {$data['total_attacks']}\n";
        echo "  • IPs únicas atacando: {$data['unique_ips']}\n\n";

        if (!empty($alerts)) {
            echo "🚨 ALERTAS ACTIVAS (" . count($alerts) . "):\n";
            foreach ($alerts as $alert) {
                $icon = $alert['level'] === 'HIGH' ? '🔴' : '🟡';
                echo "  $icon [{$alert['level']}] {$alert['message']}\n";
            }
            echo "\n";
        } else {
            echo "✅ No se detectaron alertas críticas\n\n";
        }

        if (!empty($data['ip_counts'])) {
            echo "🌐 TOP 10 IPs MÁS AGRESIVAS:\n";
            arsort($data['ip_counts']);
            $count = 0;
            foreach ($data['ip_counts'] as $ip => $attempts) {
                if ($count >= 10) break;
                printf("  %-18s %d intentos\n", $ip, $attempts);
                $count++;
            }
            echo "\n";
        }

        if (!empty($httpData)) {
            echo "⚠️  CÓDIGOS HTTP SOSPECHOSOS:\n";
            foreach ($httpData as $ip => $codes) {
                arsort($codes);
                $total = array_sum($codes);
                if ($total >= 10) {
                    echo "  IP: $ip\n";
                    foreach ($codes as $code => $count) {
                        echo "    - HTTP $code: $count veces\n";
                    }
                }
            }
            echo "\n";
        }

        echo "═══════════════════════════════════════════════════\n\n";
    }

    /**
     * Ejecuta monitoreo
     */
    public function monitor($minutes = 5, $continuous = false) {
        do {
            system('clear');

            $data = $this->detectAttackPatterns($minutes);
            $httpData = $this->analyzeHTTPResponses($minutes);
            $alerts = $this->checkThresholds($data);

            // Guardar alertas
            foreach ($alerts as $alert) {
                $this->logAlert($alert);
            }

            $this->displayReport($data, $alerts, $httpData);

            if ($continuous) {
                echo "Actualizando en 30 segundos... (Ctrl+C para salir)\n";
                sleep(30);
            }
        } while ($continuous);
    }

    /**
     * Obtiene estadísticas del día
     */
    public function getDailyStats() {
        $lines = $this->getTailLines($this->logFile, 10000);
        $today = date('Y-m-d');

        $stats = [
            'total_attacks' => 0,
            'unique_ips' => [],
            'hourly_distribution' => array_fill(0, 24, 0)
        ];

        foreach ($lines as $line) {
            if (preg_match('/\[.*?' . preg_quote($today) . ' (\d{2}):/', $line, $timeMatch)) {
                $hour = (int)$timeMatch[1];

                if (preg_match('/client denied by server configuration/', $line)) {
                    $stats['total_attacks']++;
                    $stats['hourly_distribution'][$hour]++;

                    if (preg_match('/\[client ([\d\.]+):/', $line, $ipMatch)) {
                        $ip = $ipMatch[1];
                        if ($ip !== '127.0.0.1') {
                            $stats['unique_ips'][$ip] = true;
                        }
                    }
                }
            }
        }

        $stats['unique_ips'] = count($stats['unique_ips']);

        return $stats;
    }

    /**
     * Muestra estadísticas diarias
     */
    public function showDailyStats() {
        $stats = $this->getDailyStats();

        echo "\n📈 ESTADÍSTICAS DEL DÍA: " . date('Y-m-d') . "\n";
        echo str_repeat("═", 50) . "\n";
        echo "Total de ataques bloqueados: {$stats['total_attacks']}\n";
        echo "IPs únicas detectadas: {$stats['unique_ips']}\n\n";

        echo "Distribución por hora:\n";
        for ($h = 0; $h < 24; $h++) {
            if ($stats['hourly_distribution'][$h] > 0) {
                $bar = str_repeat('█', min(50, $stats['hourly_distribution'][$h] / 2));
                printf("%02d:00 │ %s %d\n", $h, $bar, $stats['hourly_distribution'][$h]);
            }
        }
        echo str_repeat("═", 50) . "\n\n";
    }
}

// Ejecutar desde CLI
if (php_sapi_name() === 'cli') {
    $monitor = new SecurityMonitor();

    $action = $argv[1] ?? 'monitor';

    switch ($action) {
        case 'monitor':
            $minutes = (int)($argv[2] ?? 5);
            $monitor->monitor($minutes, false);
            break;

        case 'watch':
            $minutes = (int)($argv[2] ?? 5);
            $monitor->monitor($minutes, true);
            break;

        case 'daily':
            $monitor->showDailyStats();
            break;

        default:
            echo "Uso:\n";
            echo "  php monitor.php monitor [minutos]  - Análisis puntual (default: 5 min)\n";
            echo "  php monitor.php watch [minutos]    - Monitoreo continuo\n";
            echo "  php monitor.php daily              - Estadísticas del día\n";
    }
}
// Si no es CLI, la clase está disponible para incluir en otros scripts
