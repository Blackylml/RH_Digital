<?php
require_once 'config/env_loader.php';

// Evitar la auto-protección del middleware
define('SKIP_AUTO_PROTECTION', true);
require_once 'middleware/auth_guard.php';

// Verificar autenticación manualmente
AuthGuard::requireAuth();

// Verificar parámetros
if (!isset($_GET['file']) || !isset($_GET['type'])) {
    http_response_code(400);
    die('Parámetros inválidos');
}

$file = $_GET['file'];
$type = $_GET['type'];

// Tipos de archivo permitidos y sus directorios
$allowed_types = [
    'bajas' => 'uploads/bajas/',
    'ausentismo' => 'uploads/ausentismo/',
    'tiempo_extra' => 'uploads/tiempo_extra/',
    'tiempo_por_tiempo' => 'uploads/tiempo_por_tiempo/'
];

// Verificar que el tipo sea válido
if (!array_key_exists($type, $allowed_types)) {
    http_response_code(400);
    die('Tipo de archivo inválido');
}

// Construir la ruta del archivo
$file_path = $allowed_types[$type] . basename($file);

// Verificar que el archivo existe
if (!file_exists($file_path)) {
    http_response_code(404);
    die('Archivo no encontrado');
}

// Verificar que es un archivo seguro
$allowed_extensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx'];
$file_extension = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    http_response_code(403);
    die('Tipo de archivo no permitido');
}

// Determinar el tipo MIME
$mime_types = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

$mime_type = $mime_types[$file_extension] ?? 'application/octet-stream';

// Configurar headers para descarga
header('Content-Type: ' . $mime_type);
header('Content-Disposition: attachment; filename="' . basename($file) . '"');
header('Content-Length: ' . filesize($file_path));
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

// Leer y enviar el archivo
readfile($file_path);
exit;
?>