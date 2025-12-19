<?php
/**
 * Funciones helper para tokens CSRF
 */

if (!defined('RH_SYSTEM')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Genera un campo input oculto con el token CSRF
 * Usar en todos los formularios
 */
function csrf_field() {
    $token = SecurityManager::getCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Valida el token CSRF del formulario
 * Usar en todos los archivos que procesen formularios POST
 */
function csrf_validate() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return true;
    }

    if (!isset($_POST['csrf_token'])) {
        http_response_code(403);
        die('Token CSRF no encontrado');
    }

    if (!SecurityManager::validateCSRF($_POST['csrf_token'])) {
        http_response_code(403);
        die('Token CSRF inválido');
    }

    return true;
}

/**
 * Obtiene el token CSRF para uso en JavaScript
 */
function csrf_token() {
    return SecurityManager::getCSRFToken();
}

/**
 * Genera un meta tag para el token CSRF (para AJAX)
 */
function csrf_meta() {
    $token = SecurityManager::getCSRFToken();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}
?>