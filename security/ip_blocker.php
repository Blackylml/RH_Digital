<?php
/**
 * Script de Bloqueo de IPs Maliciosas
 * Analiza los logs de Apache y bloquea IPs con comportamiento sospechoso
 */

class IPBlocker {
    private $logFile = 'C:/xampp/apache/logs/error.log';
    private $blockFile = 'C:/xampp/htdocs/web/RhDigital/security/blocked_ips.txt';
    private $htaccessFile = 'C:/xampp/htdocs/web/RhDigital/.htaccess';
    private $threshold = 50; // Número de intentos antes de bloquear

    public function __construct() {
        // Crear directorio si no existe
        if (!file_exists(dirname($this->blockFile))) {
            mkdir(dirname($this->blockFile), 0755, true);
        }
    }

    /**
     * Analiza el log y extrae IPs maliciosas
     */
    public function analyzeLog() {
        if (!file_exists($this->logFile)) {
            echo "Error: No se encuentra el archivo de log\n";
            return [];
        }

        $ipCounts = [];
        $handle = fopen($this->logFile, 'r');

        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                // Buscar patrones de ataque
                if (preg_match('/client denied by server configuration/', $line)) {
                    // Extraer IP
                    if (preg_match('/\[client ([\d\.]+):/', $line, $matches)) {
                        $ip = $matches[1];

                        // Ignorar localhost
                        if ($ip === '127.0.0.1') {
                            continue;
                        }

                        if (!isset($ipCounts[$ip])) {
                            $ipCounts[$ip] = 0;
                        }
                        $ipCounts[$ip]++;
                    }
                }
            }
            fclose($handle);
        }

        // Ordenar por número de intentos
        arsort($ipCounts);

        return $ipCounts;
    }

    /**
     * Obtiene IPs que deben ser bloqueadas
     */
    public function getIPsToBlock($ipCounts) {
        $toBlock = [];

        foreach ($ipCounts as $ip => $count) {
            if ($count >= $this->threshold) {
                $toBlock[] = $ip;
            }
        }

        return $toBlock;
    }

    /**
     * Guarda IPs bloqueadas en archivo
     */
    public function saveBlockedIPs($ips) {
        $existingIPs = $this->getBlockedIPs();
        $allIPs = array_unique(array_merge($existingIPs, $ips));

        $content = "# IPs Bloqueadas - Generado automáticamente\n";
        $content .= "# Fecha: " . date('Y-m-d H:i:s') . "\n\n";

        foreach ($allIPs as $ip) {
            $content .= $ip . "\n";
        }

        file_put_contents($this->blockFile, $content);

        return count($allIPs);
    }

    /**
     * Obtiene IPs actualmente bloqueadas
     */
    public function getBlockedIPs() {
        if (!file_exists($this->blockFile)) {
            return [];
        }

        $content = file_get_contents($this->blockFile);
        $lines = explode("\n", $content);
        $ips = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line && !str_starts_with($line, '#')) {
                $ips[] = $line;
            }
        }

        return $ips;
    }

    /**
     * Actualiza .htaccess con reglas de bloqueo
     */
    public function updateHtaccess($silent = false) {
        $blockedIPs = $this->getBlockedIPs();

        if (empty($blockedIPs)) {
            if (!$silent) echo "No hay IPs para bloquear\n";
            return false;
        }

        // Leer .htaccess existente
        $htaccessContent = '';
        if (file_exists($this->htaccessFile)) {
            $htaccessContent = file_get_contents($this->htaccessFile);
        }

        // Eliminar bloque anterior de IPs bloqueadas
        $htaccessContent = preg_replace(
            '/# BEGIN IP BLOCKER.*?# END IP BLOCKER\n/s',
            '',
            $htaccessContent
        );

        // Crear nuevo bloque
        $blockRules = "# BEGIN IP BLOCKER - Auto-generado\n";
        $blockRules .= "# Última actualización: " . date('Y-m-d H:i:s') . "\n";
        $blockRules .= "<RequireAll>\n";
        $blockRules .= "    Require all granted\n";

        foreach ($blockedIPs as $ip) {
            $blockRules .= "    Require not ip $ip\n";
        }

        $blockRules .= "</RequireAll>\n";
        $blockRules .= "# END IP BLOCKER\n\n";

        // Agregar al inicio del .htaccess
        $newContent = $blockRules . $htaccessContent;

        file_put_contents($this->htaccessFile, $newContent);

        if (!$silent) {
            echo "✓ .htaccess actualizado con " . count($blockedIPs) . " IPs bloqueadas\n";
        }

        return true;
    }

    /**
     * Genera reporte de análisis
     */
    public function generateReport($ipCounts) {
        echo "\n=== REPORTE DE SEGURIDAD ===\n\n";
        echo "Total de IPs detectadas: " . count($ipCounts) . "\n";
        echo "Umbral de bloqueo: $this->threshold intentos\n\n";

        echo "Top 20 IPs más agresivas:\n";
        echo str_repeat("-", 50) . "\n";
        printf("%-20s %s\n", "IP", "Intentos");
        echo str_repeat("-", 50) . "\n";

        $count = 0;
        foreach ($ipCounts as $ip => $attempts) {
            if ($count >= 20) break;

            $status = $attempts >= $this->threshold ? " [BLOQUEADA]" : "";
            printf("%-20s %d%s\n", $ip, $attempts, $status);
            $count++;
        }

        echo str_repeat("-", 50) . "\n";
    }

    /**
     * Ejecuta el proceso completo
     */
    public function run($autoBlock = false) {
        echo "Analizando logs de Apache...\n";

        $ipCounts = $this->analyzeLog();
        $this->generateReport($ipCounts);

        $ipsToBlock = $this->getIPsToBlock($ipCounts);

        if (empty($ipsToBlock)) {
            echo "\nNo se encontraron IPs que superen el umbral.\n";
            return;
        }

        echo "\n" . count($ipsToBlock) . " IPs superan el umbral de bloqueo.\n";

        if ($autoBlock) {
            $this->saveBlockedIPs($ipsToBlock);
            $this->updateHtaccess();
            echo "\n✓ IPs bloqueadas automáticamente\n";
        } else {
            echo "\nEjecuta con --block para bloquear estas IPs automáticamente.\n";
        }
    }
}

// Ejecutar si se llama directamente
if (php_sapi_name() === 'cli') {
    $autoBlock = in_array('--block', $argv);

    $blocker = new IPBlocker();
    $blocker->run($autoBlock);
}
// Si no es CLI, la clase está disponible para incluir en otros scripts
