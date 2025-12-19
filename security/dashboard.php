<?php
/**
 * Dashboard de Seguridad - Visualización Web
 * Solo accesible para administradores
 */

define('RH_SYSTEM', true);
require_once '../config/session_config.php';
session_start();

// Verificar que el usuario esté autenticado y sea administrador
if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    http_response_code(403);
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Acceso Denegado</title>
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
            .error-box {
                background: white;
                padding: 40px;
                border-radius: 10px;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                text-align: center;
            }
            h1 { color: #e74c3c; }
            a {
                display: inline-block;
                margin-top: 20px;
                padding: 10px 20px;
                background: #667eea;
                color: white;
                text-decoration: none;
                border-radius: 5px;
            }
            a:hover { background: #5568d3; }
        </style>
    </head>
    <body>
        <div class="error-box">
            <h1>🔒 Acceso Denegado</h1>
            <p>Solo los administradores pueden acceder al Dashboard de Seguridad.</p>
            <a href="../index.php">Volver al inicio</a>
        </div>
    </body>
    </html>
    ');
}

require_once 'ip_blocker.php';
require_once 'monitor.php';

$blocker = new IPBlocker();
$monitor = new SecurityMonitor();

// Obtener datos
$ipCounts = $blocker->analyzeLog();
$blockedIPs = $blocker->getBlockedIPs();
$attackData = $monitor->detectAttackPatterns(60); // Última hora
$dailyStats = $monitor->getDailyStats();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Seguridad - RhDigital</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .header h1 {
            color: #667eea;
            font-size: 2em;
            margin-bottom: 10px;
        }

        .header p {
            color: #666;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }

        .stat-card.danger {
            border-left-color: #e74c3c;
        }

        .stat-card.warning {
            border-left-color: #f39c12;
        }

        .stat-card.success {
            border-left-color: #27ae60;
        }

        .stat-card h3 {
            font-size: 0.9em;
            color: #666;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        .stat-card .value {
            font-size: 2.5em;
            font-weight: bold;
            color: #333;
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 1.5em;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f8f9fa;
            color: #333;
            font-weight: 600;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }

        .badge.danger {
            background-color: #ffe6e6;
            color: #e74c3c;
        }

        .badge.warning {
            background-color: #fff3cd;
            color: #f39c12;
        }

        .badge.success {
            background-color: #d4edda;
            color: #27ae60;
        }

        .chart {
            margin-top: 20px;
        }

        .bar {
            height: 30px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            margin-bottom: 10px;
            border-radius: 5px;
            display: flex;
            align-items: center;
            padding: 0 10px;
            color: white;
            font-weight: bold;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            margin-right: 10px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5568d3;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .timestamp {
            color: #999;
            font-size: 0.9em;
            text-align: right;
            margin-top: 10px;
        }

        .alert-box {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .alert-box.high {
            background-color: #ffe6e6;
            border-left: 4px solid #e74c3c;
        }

        .alert-box.medium {
            background-color: #fff3cd;
            border-left: 4px solid #f39c12;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛡️ Dashboard de Seguridad</h1>
            <p>Sistema de Monitoreo y Protección contra Ciberataques</p>
            <div>
                <button class="btn btn-primary" onclick="location.reload()">🔄 Actualizar</button>
                <button class="btn btn-danger" id="blockIpsBtn" onclick="blockMaliciousIPs()">🔒 Bloquear IPs Maliciosas</button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card danger">
                <h3>Ataques Bloqueados (Hoy)</h3>
                <div class="value"><?= number_format($dailyStats['total_attacks']) ?></div>
            </div>

            <div class="stat-card warning">
                <h3>IPs Únicas Detectadas</h3>
                <div class="value"><?= number_format($dailyStats['unique_ips']) ?></div>
            </div>

            <div class="stat-card success">
                <h3>IPs Bloqueadas</h3>
                <div class="value"><?= count($blockedIPs) ?></div>
            </div>

            <div class="stat-card">
                <h3>Ataques (Última Hora)</h3>
                <div class="value"><?= $attackData['total_attacks'] ?></div>
            </div>
        </div>

        <?php
        $alerts = $monitor->checkThresholds($attackData);
        if (!empty($alerts)):
        ?>
        <div class="section">
            <h2>🚨 Alertas Activas</h2>
            <?php foreach ($alerts as $alert): ?>
                <div class="alert-box <?= strtolower($alert['level']) ?>">
                    <strong><?= $alert['type'] ?>:</strong> <?= $alert['message'] ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="section">
            <h2>🌐 Top 20 IPs Más Agresivas</h2>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Dirección IP</th>
                        <th>Intentos de Ataque</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    arsort($ipCounts);
                    $count = 0;
                    foreach ($ipCounts as $ip => $attempts):
                        if ($count >= 20) break;
                        if ($ip === '127.0.0.1') continue;
                        $count++;
                        $isBlocked = in_array($ip, $blockedIPs);
                    ?>
                    <tr>
                        <td><?= $count ?></td>
                        <td><?= htmlspecialchars($ip) ?></td>
                        <td><?= number_format($attempts) ?></td>
                        <td>
                            <?php if ($isBlocked): ?>
                                <span class="badge danger">🔒 BLOQUEADA</span>
                            <?php elseif ($attempts >= 50): ?>
                                <span class="badge warning">⚠️ CRÍTICA</span>
                            <?php else: ?>
                                <span class="badge success">✓ Monitoreando</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h2>📊 Distribución de Ataques por Hora</h2>
            <div class="chart">
                <?php
                $maxValue = max($dailyStats['hourly_distribution']);
                for ($h = 0; $h < 24; $h++):
                    $count = $dailyStats['hourly_distribution'][$h];
                    if ($count > 0):
                        $width = $maxValue > 0 ? ($count / $maxValue) * 100 : 0;
                ?>
                    <div class="bar" style="width: <?= $width ?>%">
                        <?= sprintf("%02d:00", $h) ?> - <?= $count ?> ataques
                    </div>
                <?php
                    endif;
                endfor;
                ?>
            </div>
        </div>

        <div class="section">
            <h2>📋 IPs Actualmente Bloqueadas</h2>
            <?php if (!empty($blockedIPs)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Dirección IP</th>
                            <th>Intentos Registrados</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $index = 1;
                        foreach ($blockedIPs as $ip):
                            $attempts = $ipCounts[$ip] ?? 0;
                        ?>
                        <tr>
                            <td><?= $index++ ?></td>
                            <td><?= htmlspecialchars($ip) ?></td>
                            <td><?= number_format($attempts) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hay IPs bloqueadas actualmente.</p>
            <?php endif; ?>
        </div>

        <div class="timestamp">
            Última actualización: <?= date('Y-m-d H:i:s') ?>
        </div>
    </div>

    <script>
        // Auto-refresh cada 60 segundos
        setTimeout(() => location.reload(), 60000);

        // Función para bloquear IPs maliciosas
        async function blockMaliciousIPs() {
            const btn = document.getElementById('blockIpsBtn');

            if (!confirm('¿Está seguro que desea bloquear todas las IPs maliciosas detectadas?\n\nEsto actualizará el archivo .htaccess y bloqueará permanentemente el acceso de estas IPs.')) {
                return;
            }

            btn.disabled = true;
            btn.textContent = '⏳ Bloqueando...';

            try {
                const response = await fetch('block_ips.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    alert('✓ ' + data.message + '\n\nIPs bloqueadas: ' + data.blocked_count);
                    location.reload();
                } else {
                    alert('✗ Error: ' + data.message);
                    btn.disabled = false;
                    btn.textContent = '🔒 Bloquear IPs Maliciosas';
                }
            } catch (error) {
                alert('✗ Error al bloquear IPs: ' + error.message);
                btn.disabled = false;
                btn.textContent = '🔒 Bloquear IPs Maliciosas';
            }
        }
    </script>
</body>
</html>
