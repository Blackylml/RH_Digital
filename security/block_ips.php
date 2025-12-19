<?php
/**
 * API para bloquear IPs desde el dashboard
 */

define('RH_SYSTEM', true);
require_once '../config/session_config.php';
session_start();

// Verificar autenticación y permisos
if (!isset($_SESSION['user_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Acceso denegado']));
}

require_once 'ip_blocker.php';

header('Content-Type: application/json');

try {
    $blocker = new IPBlocker();

    // Analizar IPs
    $ipCounts = $blocker->analyzeLog();
    $ipsToBlock = $blocker->getIPsToBlock($ipCounts);

    if (empty($ipsToBlock)) {
        echo json_encode([
            'success' => true,
            'message' => 'No hay IPs que bloquear en este momento',
            'blocked_count' => 0
        ]);
        exit;
    }

    // Guardar IPs bloqueadas
    $totalBlocked = $blocker->saveBlockedIPs($ipsToBlock);

    // Actualizar .htaccess (modo silencioso para evitar salida de texto)
    $blocker->updateHtaccess(true);

    echo json_encode([
        'success' => true,
        'message' => "Se bloquearon exitosamente $totalBlocked IPs maliciosas",
        'blocked_count' => $totalBlocked,
        'blocked_ips' => $ipsToBlock
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al bloquear IPs: ' . $e->getMessage()
    ]);
}
