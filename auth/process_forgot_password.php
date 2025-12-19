<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../includes/mailer.php';

// Verificar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

// Validar CSRF
if (!isset($_POST['csrf_token']) || !SecurityManager::validateCSRF($_POST['csrf_token'])) {
    http_response_code(403);
    die('Token CSRF inválido');
}

// Obtener y sanitizar email
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: forgot_password.php?error=invalid_email');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    // Verificar que la tabla password_resets existe
    try {
        $db->query("SELECT 1 FROM password_resets LIMIT 1");
    } catch (PDOException $e) {
        error_log("Tabla password_resets no existe. Ejecutar setup_password_reset.php");
        header('Location: forgot_password.php?error=system_error');
        exit;
    }

    // Buscar usuario por correo
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.email
        FROM usuarios u
        WHERE u.email = ? AND u.activo = 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // El correo no está registrado en el sistema
        header('Location: forgot_password.php?error=user_not_found');
        exit;
    }

    // Generar token único
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Guardar token en base de datos
    $stmt = $db->prepare("
        INSERT INTO password_resets (user_id, token, expires_at)
        VALUES (?, ?, ?)
    ");
    $stmt->execute([$user['id'], $token, $expiresAt]);

    // Enviar correo
    $mailer = new Mailer();
    $emailSent = $mailer->sendPasswordReset($email, $token, $user['username']);

    if ($emailSent) {
        // Log del evento
        error_log("Password reset requested for user: {$user['username']} ({$email})");
        header('Location: forgot_password.php?success=1');
    } else {
        error_log("Failed to send password reset email to: {$email}");
        header('Location: forgot_password.php?error=email_failed');
    }

} catch (Exception $e) {
    error_log("Error in forgot password process: " . $e->getMessage());
    header('Location: forgot_password.php?error=system_error');
}

exit;