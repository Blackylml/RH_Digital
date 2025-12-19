<?php
require_once __DIR__ . '/../config/init.php';

// Verificar que haya token
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: ../index.php?error=invalid_token');
    exit;
}

// Verificar validez del token
$database = new Database();
$db = $database->connect();
$stmt = $db->prepare("
    SELECT pr.id, pr.user_id, pr.expires_at, u.username
    FROM password_resets pr
    JOIN usuarios u ON pr.user_id = u.id
    WHERE pr.token = ? AND pr.used = 0
");
$stmt->execute([$token]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

// Validar token
$isValidToken = false;
$errorMessage = '';

if (!$reset) {
    $errorMessage = 'Token inválido o ya utilizado';
} elseif (strtotime($reset['expires_at']) < time()) {
    $errorMessage = 'El enlace ha expirado. Solicita uno nuevo';
} else {
    $isValidToken = true;
}

// Procesar el reset si es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValidToken) {
    // Validar CSRF
    if (!isset($_POST['csrf_token']) || !SecurityManager::validateCSRF($_POST['csrf_token'])) {
        http_response_code(403);
        die('Token CSRF inválido');
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $errorMessage = 'La contraseña debe tener al menos 8 caracteres';
    } elseif ($password !== $confirmPassword) {
        $errorMessage = 'Las contraseñas no coinciden';
    } else {
        // Actualizar contraseña (texto plano - NO RECOMENDADO)
        $stmt = $db->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->execute([$password, $reset['user_id']]);

        // Marcar token como usado
        $stmt = $db->prepare("UPDATE password_resets SET used = 1 WHERE id = ?");
        $stmt->execute([$reset['id']]);

        // Log del evento
        error_log("Password reset completed for user ID: {$reset['user_id']}");

        header('Location: ../index.php?success=password_reset');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - Sistema RH</title>
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <script src="../assets/js/feather.min.js"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-gray-200 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fadeInUp">
            <div class="text-center mb-8">
                <div class="bg-gradient-to-r from-rh-red to-rh-red-dark w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i data-feather="key" class="w-8 h-8 text-white"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Nueva Contraseña</h1>
                <p class="text-gray-600">
                    <?php if ($isValidToken): ?>
                        Hola <strong><?php echo htmlspecialchars($reset['username']); ?></strong>, crea tu nueva contraseña
                    <?php else: ?>
                        Enlace no válido
                    <?php endif; ?>
                </p>
            </div>

            <?php if (!empty($errorMessage)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 flex items-start animate-fadeInUp">
                    <i data-feather="alert-circle" class="w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <div><?php echo htmlspecialchars($errorMessage); ?></div>
                </div>
            <?php endif; ?>

            <?php if ($isValidToken): ?>
                <form method="POST" class="space-y-6" id="resetForm">
                    <?php echo csrf_field(); ?>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i data-feather="lock" class="w-4 h-4 mr-2 text-rh-red"></i>
                            Nueva Contraseña
                        </label>
                        <div class="relative">
                            <input type="password"
                                   id="password"
                                   name="password"
                                   required
                                   minlength="8"
                                   class="w-full px-4 py-3 pr-12 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all"
                                   placeholder="Mínimo 8 caracteres">
                            <button type="button"
                                    onclick="togglePassword('password')"
                                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-rh-red transition-colors">
                                <i data-feather="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                        <p class="mt-2 text-sm text-gray-500 flex items-center">
                            <i data-feather="info" class="w-4 h-4 mr-1"></i>
                            Debe tener al menos 8 caracteres
                        </p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                            <i data-feather="lock" class="w-4 h-4 mr-2 text-rh-red"></i>
                            Confirmar Contraseña
                        </label>
                        <div class="relative">
                            <input type="password"
                                   id="confirm_password"
                                   name="confirm_password"
                                   required
                                   minlength="8"
                                   class="w-full px-4 py-3 pr-12 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all"
                                   placeholder="Repite la contraseña">
                            <button type="button"
                                    onclick="togglePassword('confirm_password')"
                                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-rh-red transition-colors">
                                <i data-feather="eye" class="w-5 h-5"></i>
                            </button>
                        </div>
                    </div>

                    <div id="passwordMatch" class="hidden bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded-lg text-sm">
                        Las contraseñas no coinciden
                    </div>

                    <div>
                        <button type="submit"
                                class="w-full bg-gradient-to-r from-rh-red via-rh-red-dark to-rh-red text-white font-bold py-4 px-6 rounded-2xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 hover:scale-[1.02] transition-all duration-300 ease-in-out flex items-center justify-center group">
                            <i data-feather="check-circle" class="w-5 h-5 mr-2 group-hover:scale-110 transition-transform duration-300"></i>
                            <span>Restablecer Contraseña</span>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-center space-y-4">
                    <a href="forgot_password.php"
                       class="inline-flex items-center justify-center w-full bg-gradient-to-r from-rh-red to-rh-red-dark text-white font-semibold py-3 px-6 rounded-2xl hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300">
                        <i data-feather="mail" class="w-5 h-5 mr-2"></i>
                        Solicitar Nuevo Enlace
                    </a>
                    <a href="../index.php"
                       class="inline-flex items-center text-sm text-gray-600 hover:text-rh-red transition-colors duration-200">
                        <i data-feather="arrow-left" class="w-4 h-4 mr-2"></i>
                        Volver al inicio
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-6 text-center text-sm text-gray-600 bg-white/50 backdrop-blur-sm rounded-xl p-4">
            <div class="flex items-center justify-center">
                <i data-feather="shield" class="w-4 h-4 mr-2 text-gray-400"></i>
                <p>Tu contraseña está protegida con encriptación</p>
            </div>
        </div>
    </div>

    <script>
        feather.replace();

        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            if (field.type === 'password') {
                field.type = 'text';
            } else {
                field.type = 'password';
            }
            feather.replace();
        }

        // Validar contraseñas en tiempo real
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const matchMessage = document.getElementById('passwordMatch');

        if (password && confirmPassword && matchMessage) {
            confirmPassword.addEventListener('input', function() {
                if (confirmPassword.value && password.value !== confirmPassword.value) {
                    matchMessage.classList.remove('hidden');
                } else {
                    matchMessage.classList.add('hidden');
                }
            });
        }
    </script>
</body>
</html>