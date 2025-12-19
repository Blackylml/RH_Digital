<?php
/**
 * Configuración centralizada de sesiones seguras
 * Incluir este archivo ANTES de session_start() en todos los archivos
 */

// Prevenir acceso directo
if (!defined('RH_SYSTEM')) {
    http_response_code(403);
    exit('Acceso denegado');
}

// Configurar cookies de sesión seguras
ini_set('session.cookie_httponly', 1);      // Prevenir acceso JavaScript a cookies
ini_set('session.cookie_samesite', 'Strict'); // Prevenir CSRF
ini_set('session.use_only_cookies', 1);     // Solo usar cookies, no URLs
ini_set('session.cookie_secure', 1);        // Requiere HTTPS para cookies
ini_set('session.use_strict_mode', 1);      // Rechazar IDs de sesión no inicializados
ini_set('session.use_trans_sid', 0);        // No usar ID de sesión en URLs
ini_set('session.name', 'RH_SESSID');       // Nombre personalizado (ocultar que es PHP)

// Configurar tiempo de vida de sesión
ini_set('session.gc_maxlifetime', 3600);    // 1 hora
ini_set('session.cookie_lifetime', 0);      // Cookie expira al cerrar navegador
?>