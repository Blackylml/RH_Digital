<?php
/**
 * Configuración de rutas dinámicas para máxima compatibilidad
 */

// Función para obtener la URL base del sistema automáticamente
function getRHBaseUrl() {
    // Obtener protocolo
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    
    // Obtener host
    $host = $_SERVER['HTTP_HOST'];
    
    // Obtener la ruta del script actual
    $scriptPath = $_SERVER['SCRIPT_NAME'];
    
    // Encontrar la posición de '/RH/' en la ruta
    $rhPos = strpos($scriptPath, '/RH/');
    
    if ($rhPos !== false) {
        // Extraer la ruta base hasta '/RH/'
        $basePath = substr($scriptPath, 0, $rhPos + 4); // +4 para incluir '/RH/'
    } else {
        // Fallback: asumir que estamos en la raíz
        $basePath = '/';
    }
    
    return $protocol . '://' . $host . $basePath;
}

// Función para obtener rutas relativas desde cualquier archivo
function getRelativePath($targetPath = '') {
    // Obtener la ruta actual del script
    $currentPath = $_SERVER['SCRIPT_NAME'];
    
    // Encontrar la posición de '/RH/' 
    $rhPos = strpos($currentPath, '/RH/');
    
    if ($rhPos !== false) {
        // Extraer la parte después de '/RH/'
        $currentRelative = substr($currentPath, $rhPos + 4);
        
        // Contar niveles de profundidad
        $levels = substr_count($currentRelative, '/') - 1; // -1 porque el archivo actual no cuenta
        
        // Construir la ruta relativa
        $relativePath = str_repeat('../', $levels);
        
        return $relativePath . $targetPath;
    }
    
    return $targetPath; // Fallback
}

// Configurar variable global para compatibilidad
$GLOBALS['rh_base_url'] = getRHBaseUrl();
$GLOBALS['rh_relative_base'] = getRelativePath();

// Funciones de conveniencia
function rhUrl($path = '') {
    return $GLOBALS['rh_base_url'] . ltrim($path, '/');
}

function rhPath($path = '') {
    return $GLOBALS['rh_relative_base'] . ltrim($path, '/');
}
?>