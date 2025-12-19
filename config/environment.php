<?php
/**
 * Configuración de entorno para diferentes tipos de hosting
 */

require_once __DIR__ . '/env_loader.php';

// Detectar automáticamente el entorno
function detectEnvironment() {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    
    // Entorno local (XAMPP, WAMP, etc.)
    if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
        return 'local';
    }
    
    // Hosting compartido (común en la mayoría de proveedores)
    if (strpos($scriptName, '/public_html/') !== false || strpos($scriptName, '/www/') !== false) {
        return 'shared';
    }
    
    // VPS/Servidor dedicado
    return 'dedicated';
}

// Configuraciones por entorno
$environments = [
    'local' => [
        'base_url' => env('BASE_URL', '/web/RH/'),
        'absolute_path' => $_SERVER['DOCUMENT_ROOT'] . env('BASE_URL', '/web/RH/'),
        'assets_url' => env('ASSETS_URL', '/web/RH/assets/'),
        'use_relative_paths' => false
    ],
    'shared' => [
        'base_url' => '/',
        'absolute_path' => $_SERVER['DOCUMENT_ROOT'] . '/',
        'assets_url' => '/assets/',
        'use_relative_paths' => true
    ],
    'dedicated' => [
        'base_url' => '/',
        'absolute_path' => $_SERVER['DOCUMENT_ROOT'] . '/',
        'assets_url' => '/assets/',
        'use_relative_paths' => false
    ]
];

// Obtener configuración actual
$current_env = detectEnvironment();
$config = $environments[$current_env];

// Funciones helper para URLs
function getBaseUrl() {
    global $config;
    
    if ($config['use_relative_paths']) {
        return getRelativeBaseUrl();
    }
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host . $config['base_url'];
}

function getRelativeBaseUrl() {
    $currentPath = $_SERVER['SCRIPT_NAME'];
    $depth = substr_count($currentPath, '/') - 2; // -2 para ajustar el nivel base
    return str_repeat('../', $depth);
}

function asset($path) {
    global $config;
    return $config['assets_url'] . ltrim($path, '/');
}

function url($path = '') {
    return getBaseUrl() . ltrim($path, '/');
}

// Establecer variables globales para compatibilidad con código existente
$GLOBALS['base_url'] = getBaseUrl();
$GLOBALS['environment'] = $current_env;
$GLOBALS['config'] = $config;

// Debug info (solo en desarrollo)
if ($current_env === 'local' && isset($_GET['debug_env'])) {
    echo "<pre>";
    echo "Environment: " . $current_env . "\n";
    echo "Base URL: " . getBaseUrl() . "\n";
    echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "\n";
    echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
    echo "Config: " . print_r($config, true);
    echo "</pre>";
    exit;
}
?>