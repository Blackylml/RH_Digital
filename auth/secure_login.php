<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/paths.php';

// Verificar IP permitida
if (!SecurityManager::checkAllowedIP()) {
    http_response_code(403);
    exit('Acceso denegado desde esta ubicación');
}

$error = '';
$success = '';

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar token CSRF
        if (!isset($_POST['csrf_token']) || !SecurityManager::validateCSRF($_POST['csrf_token'])) {
            throw new Exception('Token de seguridad inválido');
        }
        
        $username = SecurityManager::sanitizeInput($_POST['username']);
        $password = SecurityManager::sanitizeInput($_POST['password']);
        
        if (empty($username) || empty($password)) {
            throw new Exception('Usuario y contraseña son requeridos');
        }
        
        // Verificar límite de intentos
        SecurityManager::checkLoginAttempts($username);
        
        // Conectar a base de datos
        $db = new Database();
        $pdo = $db->connect();
        
        // Buscar usuario (SIN hash por requerimiento de testing)
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario = ? AND password = ? AND activo = 1");
        $stmt->execute([$username, $password]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            SecurityManager::recordFailedLogin($username);
            throw new Exception('Credenciales incorrectas');
        }
        
        // Login exitoso
        SecurityManager::clearLoginAttempts($username);
        SecurityManager::setupSecureSession($user['id'], $user['usuario'], $user['tipo_usuario']);
        
        // Redireccionar al dashboard
        header('Location: ' . rhUrl('dashboard.php'));
        exit;
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Variables para el layout
$page_title = "Acceso Seguro - Sistema RH";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <script src="../assets/js/feather.min.js"></script>
    
    
    <style>
        .login-bg {
            background: linear-gradient(135deg, #DC2626 0%, #B91C1C 100%);
        }
        .security-badge {
            animation: pulse 2s infinite;
        }
    </style>
</head>
<body class="login-bg min-h-screen flex items-center justify-center p-4">
    
    <div class="w-full max-w-md">
        <!-- Logo y título -->
        <div class="text-center mb-8">
            <div class="inline-block bg-white/20 backdrop-blur-sm p-4 rounded-2xl mb-4">
                <i data-feather="shield-check" class="w-12 h-12 text-white"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">Sistema RH</h1>
            <p class="text-white/80">Acceso Seguro</p>
        </div>
        
        <!-- Indicador de seguridad -->
        <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4 mb-6 text-center">
            <div class="flex items-center justify-center space-x-2 text-white/90">
                <i data-feather="lock" class="w-5 h-5 security-badge"></i>
                <span class="text-sm font-medium">Conexión Segura SSL</span>
                <i data-feather="check-circle" class="w-5 h-5 text-green-300"></i>
            </div>
        </div>
        
        <!-- Formulario de login -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            
            <!-- Mensajes -->
            <?php if ($error): ?>
            <div class="bg-red-50 border-l-4 border-red-500 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i data-feather="alert-circle" class="w-5 h-5 text-red-500 mr-3"></i>
                    <span class="text-red-700 text-sm"><?php echo htmlspecialchars($error); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-6" id="loginForm">
                <!-- Token CSRF -->
                <input type="hidden" name="csrf_token" value="<?php echo SecurityManager::getCSRFToken(); ?>">
                
                <!-- Usuario -->
                <div>
                    <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i data-feather="user" class="w-4 h-4 inline mr-2"></i>
                        Usuario
                    </label>
                    <input type="text" id="username" name="username" required
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red transition-colors"
                           placeholder="Ingrese su usuario" autocomplete="username">
                </div>
                
                <!-- Contraseña -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i data-feather="lock" class="w-4 h-4 inline mr-2"></i>
                        Contraseña
                    </label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red transition-colors pr-12"
                               placeholder="Ingrese su contraseña" autocomplete="current-password">
                        <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <i data-feather="eye" id="toggleIcon" class="w-5 h-5"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Información de seguridad -->
                <div class="bg-blue-50 rounded-lg p-4">
                    <div class="flex items-start space-x-3">
                        <i data-feather="info" class="w-5 h-5 text-blue-500 mt-0.5"></i>
                        <div class="text-sm text-blue-700">
                            <p class="font-medium mb-1">Medidas de Seguridad Activas:</p>
                            <ul class="text-xs space-y-1">
                                <li>• Límite de 5 intentos de login</li>
                                <li>• Bloqueo temporal por 15 minutos</li>
                                <li>• Monitoreo de IP y actividad</li>
                                <li>• Sesiones con timeout automático</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Botón de login -->
                <button type="submit" class="w-full bg-rh-red hover:bg-rh-red-dark text-white font-bold py-4 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center space-x-2">
                    <i data-feather="log-in" class="w-5 h-5"></i>
                    <span>Acceder de Forma Segura</span>
                </button>
            </form>
        </div>
        
        <!-- Footer de seguridad -->
        <div class="text-center mt-6">
            <div class="text-white/60 text-xs space-y-1">
                <p>🔒 Todas las comunicaciones están encriptadas</p>
                <p>📱 Sistema monitorizado 24/7</p>
                <p>⚡ IP: <?php echo SecurityManager::getClientIP(); ?></p>
            </div>
        </div>
    </div>
    
    <script>
        feather.replace();
        
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.setAttribute('data-feather', 'eye-off');
            } else {
                passwordInput.type = 'password';
                toggleIcon.setAttribute('data-feather', 'eye');
            }
            feather.replace();
        }
        
        // Loading state
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = `
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Verificando...
            `;
        });
        
        // Auto-focus en el campo usuario
        document.getElementById('username').focus();
    </script>
</body>
</html>