<?php
/**
 * Archivo de inicialización centralizado
 * Incluir al inicio de cada archivo PHP del sistema
 */

// Definir constante del sistema
if (!defined('RH_SYSTEM')) {
    define('RH_SYSTEM', true);
}

// Cargar configuraciones base
require_once __DIR__ . '/../error_handler.php';
require_once __DIR__ . '/environment.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/session_config.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir funciones CSRF
require_once __DIR__ . '/../includes/csrf.php';

// Incluir base de datos
require_once __DIR__ . '/database.php';
?>