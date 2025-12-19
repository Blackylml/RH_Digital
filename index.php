<?php
define('RH_SYSTEM', true);
require_once __DIR__ . '/error_handler.php';
require_once __DIR__ . '/config/security.php';

// Configurar cookies de sesión seguras
require_once __DIR__ . '/config/session_config.php';
session_start();

// Incluir funciones CSRF
require_once __DIR__ . '/includes/csrf.php';

// ===== INICIO: SISTEMA DE RESET =====
if (isset($_GET['reset'])) {
    // Cargar variables del .env
    $envFile = __DIR__ . '/.env';
    $resetPassword = '';

    if (file_exists($envFile)) {
        $envContent = file_get_contents($envFile);
        if (preg_match('/RESET_PASSWORD=(.+)/', $envContent, $matches)) {
            $resetPassword = trim($matches[1]);
        }
    }

    // DEBUG - eliminar después de probar
    if ($_GET['reset'] === 'debug') {
        echo "DEBUG INFO:<br>";
        echo "Archivo .env existe: " . (file_exists($envFile) ? 'SÍ' : 'NO') . "<br>";
        echo "Contraseña encontrada: '" . $resetPassword . "'<br>";
        echo "Contraseña recibida: '" . $_GET['reset'] . "'<br>";
        echo "Coinciden: " . ($_GET['reset'] === $resetPassword ? 'SÍ' : 'NO') . "<br>";
        exit;
    }

    if ($_GET['reset'] === $resetPassword && !empty($resetPassword)) {
        // Ejecutar reset del sistema
        $resetActions = [];

        // 1. Limpiar sesiones
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
            $resetActions[] = "✅ Sesiones limpiadas";
        }

        // 2. Limpiar OPCache si está disponible
        if (function_exists('opcache_reset')) {
            opcache_reset();
            $resetActions[] = "✅ OPCache reseteado";
        }

        // 3. Limpiar buffer de salida
        while (ob_get_level()) {
            ob_end_clean();
        }
        $resetActions[] = "✅ Buffer de salida limpiado";

        // 4. Limpiar archivos temporales de sesión
        $tempDir = sys_get_temp_dir();
        $sessionFiles = glob($tempDir . '/sess_*');
        $cleanedSessions = 0;
        foreach ($sessionFiles as $file) {
            if (is_file($file) && (time() - filemtime($file)) > 3600) {
                unlink($file);
                $cleanedSessions++;
            }
        }
        if ($cleanedSessions > 0) {
            $resetActions[] = "✅ {$cleanedSessions} archivos de sesión limpiados";
        }

        // 5. Forzar garbage collection
        if (function_exists('gc_collect_cycles')) {
            $collected = gc_collect_cycles();
            $resetActions[] = "✅ Garbage collection ejecutado ({$collected} objetos)";
        }

        // Mostrar resultado del reset
        echo '<!DOCTYPE html><html><head><title>Reset Ejecutado</title><style>body{font-family:Arial;margin:50px;background:#f5f5f5;}h2{color:#dc2626;}ul{background:white;padding:20px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);}</style></head><body>';
        echo '<h2>🔄 Reset del Sistema Ejecutado</h2>';
        echo '<ul>';
        foreach ($resetActions as $action) {
            echo '<li>' . $action . '</li>';
        }
        echo '</ul>';
        echo '<p><strong>Timestamp:</strong> ' . date('Y-m-d H:i:s') . '</p>';
        echo '<p><a href="index.php" style="color:#dc2626;">← Volver al sitio</a></p>';
        echo '</body></html>';
        exit;
    } else {
        http_response_code(404);
        exit('Page not found');
    }
}
// ===== FIN: SISTEMA DE RESET =====

// Si el usuario ya ha iniciado sesión, redirigir al dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema RH - Iniciar Sesión</title>
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png">
    <link rel="stylesheet" href="assets/css/fonts.css">
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <script src="assets/js/feather.min.js"></script>
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes slideInLeft { from { opacity: 0; transform: translateX(-50px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes slideInRight { from { opacity: 0; transform: translateX(50px); } to { opacity: 1; transform: translateX(0); } }
        @keyframes pulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        @keyframes float { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-10px); } }
        @keyframes shimmer { 0% { background-position: -200% 0; } 100% { background-position: 200% 0; } }
        .animate-fadeInUp { animation: fadeInUp 0.8s ease-out; }
        .animate-slideInLeft { animation: slideInLeft 0.8s ease-out; }
        .animate-slideInRight { animation: slideInRight 0.8s ease-out; }
        .animate-float { animation: float 3s ease-in-out infinite; }
        .animate-pulse-custom { animation: pulse 2s ease-in-out infinite; }
        .shimmer-effect { background: linear-gradient(90deg, transparent 0%, rgba(0, 0, 0, 0.4) 50%, transparent 100%); background-size: 200% 100%; animation: shimmer 10s infinite; }
        .delay-100 { animation-delay: 0.1s; } .delay-200 { animation-delay: 0.2s; } .delay-300 { animation-delay: 0.3s; } .delay-400 { animation-delay: 0.4s; } .delay-500 { animation-delay: 0.5s; }
        
        /* Estilos para el modal del Easter Egg */
        #konami-modal {
            transition: opacity 0.3s ease-in-out;
        }
        #konami-modal-content {
            transition: transform 0.3s ease-in-out;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex min-h-screen">
        <!-- Columna de Branding (Izquierda) -->
        <div class="hidden lg:flex w-1/2 bg-gradient-to-br from-rh-red to-rh-red-dark items-center justify-center p-12 text-white relative overflow-hidden animate-slideInLeft">
            <div class="absolute bg-black/10 inset-0"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent"></div>
            <div class="absolute inset-0 shimmer-effect"></div>
            <div class="z-10 text-center">
                <div class="bg-white/10 backdrop-blur-md w-32 h-32 rounded-3xl flex items-center justify-center mx-auto mb-8 shadow-2xl border border-white/20 animate-float animate-pulse-custom">
                    <img src="logo-blanco.png" alt="Logo de la empresa" class="w-20 h-20 object-contain">
                </div>
                <h1 class="text-5xl font-bold mb-4 tracking-tight animate-fadeInUp delay-200">Sistema RH</h1>
                <p class="text-xl font-light max-w-md leading-relaxed opacity-90 animate-fadeInUp delay-300">Plataforma centralizada para la gestión integral de Recursos Humanos</p>
                <div class="mt-8 flex justify-center space-x-2 animate-fadeInUp delay-400">
                    <div class="w-2 h-2 bg-white/60 rounded-full animate-pulse delay-100"></div>
                    <div class="w-2 h-2 bg-white/40 rounded-full animate-pulse delay-200"></div>
                    <div class="w-2 h-2 bg-white/60 rounded-full animate-pulse delay-300"></div>
                </div>
            </div>
        </div>

        <!-- Columna del Formulario (Derecha) -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-6 sm:p-12 animate-slideInRight">
            <div class="max-w-md w-full">
                <div class="text-center mb-8 lg:hidden animate-fadeInUp">
                     <div class="bg-rh-red-light w-20 h-20 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg animate-pulse-custom">
                         <img src="logo-rojo.png" alt="Logo de la empresa" class="w-12 h-12 object-contain">
                     </div>
                     <h1 class="text-3xl font-bold text-rh-red mb-2 animate-fadeInUp delay-100">Sistema RH</h1>
                     <p class="text-gray-600 animate-fadeInUp delay-200">Gestión de Recursos Humanos</p>
                </div>

                <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 p-8 backdrop-blur-sm animate-fadeInUp delay-300">
                    <div class="text-center mb-6">
                        <h2 class="text-3xl font-bold text-gray-900 mb-2 animate-fadeInUp delay-400">Iniciar Sesión</h2>
                        <p class="text-gray-500 animate-fadeInUp delay-500">Bienvenido de nuevo. Por favor, ingrese sus credenciales.</p>
                    </div>

                    <?php if (isset($_GET['error'])): ?>
                        <div class="bg-red-50 border-l-4 border-red-400 text-red-700 p-4 mb-6 rounded-lg" role="alert">
                            <div class="flex">
                                <div class="py-1"><i data-feather="alert-circle" class="h-5 w-5 text-red-500 mr-3"></i></div>
                                <div>
                                    <p class="font-bold">Error de autenticación</p>
                                    <p class="text-sm">
                                        <?php 
                                        switch($_GET['error']) {
                                            case 'invalid': echo 'El usuario o la contraseña son incorrectos.'; break;
                                            case 'inactive': echo 'Su cuenta está inactiva. Contacte al administrador.'; break;
                                            default: echo 'Por favor, verifique sus credenciales.';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form action="auth/login.php" method="POST" class="space-y-6">
                        <?php echo csrf_field(); ?>
                        <div class="animate-fadeInUp delay-500">
                            <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">Usuario</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i data-feather="user" class="w-5 h-5 text-gray-400"></i>
                                </div>
                                <input type="text" id="username" name="username" required 
                                       class="w-full pl-10 pr-3 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out hover:border-gray-300">
                            </div>
                        </div>

                        <div class="animate-fadeInUp delay-600">
                            <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">Contraseña</label>
                             <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i data-feather="lock" class="w-5 h-5 text-gray-400"></i>
                                </div>
                                <input type="password" id="password" name="password" required 
                                       class="w-full pl-10 pr-3 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all duration-300 ease-in-out hover:border-gray-300">
                            </div>
                        </div>

                        <div class="animate-fadeInUp delay-700">
                            <button type="submit" 
                                    class="w-full bg-gradient-to-r from-rh-red via-rh-red-dark to-rh-red text-white font-bold py-4 px-6 rounded-2xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 hover:scale-[1.02] transition-all duration-300 ease-in-out flex items-center justify-center group">
                                <i data-feather="log-in" class="w-5 h-5 mr-2 group-hover:rotate-12 transition-transform duration-300"></i>
                                <span>Iniciar Sesión</span>
                            </button>
                        </div>
                    </form>

                    <div class="mt-6 space-y-3 text-center animate-fadeInUp delay-800">
                        <a href="auth/forgot_password.php"
                           class="inline-flex items-center justify-center w-full bg-gray-50 hover:bg-gray-100 text-gray-700 hover:text-rh-red font-medium py-3 px-6 rounded-xl border-2 border-gray-200 hover:border-rh-red shadow-sm hover:shadow-md transform hover:-translate-y-0.5 transition-all duration-200 group">
                            <i data-feather="help-circle" class="w-5 h-5 mr-2 group-hover:scale-110 transition-transform duration-200"></i>
                            <span>¿Olvidaste tu contraseña?</span>
                        </a>
                    </div>

                    <div class="mt-6 text-center animate-fadeInUp delay-900">
                        <p class="text-sm text-gray-600 mb-3">¿No tienes una cuenta?</p>
                        <a href="auth/register.php"
                           class="inline-flex items-center justify-center w-full bg-white text-rh-red font-semibold py-3 px-6 rounded-2xl border-2 border-rh-red hover:bg-rh-red hover:text-white shadow-md hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 ease-in-out group">
                            <i data-feather="user-plus" class="w-5 h-5 mr-2 group-hover:scale-110 transition-transform duration-300"></i>
                            <span>Registrarse</span>
                        </a>
                    </div>
                </div>

                <div class="mt-8 text-center animate-fadeInUp delay-900">
                
                </div>
            </div>
        </div>
    </div>

    <!-- ===== INICIO: MODAL PARA EL EASTER EGG ===== -->
    <div id="konami-modal" class="hidden fixed inset-0 bg-black/70 backdrop-blur-sm z-50 flex items-center justify-center p-4 opacity-0">
        <div id="konami-modal-content" class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-sm text-center transform scale-95">
            <h3 class="text-2xl font-bold text-rh-red mb-4">como llegaste aqui?</h3>
            <img src="joke.jpeg" alt="Konami Easter Egg" class="rounded-lg mx-auto shadow-lg mb-6">
            <button id="konami-close-btn" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-3 px-4 rounded-lg transition-colors">
                Cerrar
            </button>
        </div>
    </div>
    <!-- ===== FIN: MODAL PARA EL EASTER EGG ===== -->

    <script>
        feather.replace();

        // ===== INICIO: LÓGICA DEL CÓDIGO KONAMI =====
        const konamiCode = [
            'ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 
            'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 
            'b', 'a'
        ];
        let konamiIndex = 0;
        const konamiAudio = new Audio('jokeaudio.mp3'); // Crea el objeto de audio

        window.addEventListener('keydown', (event) => {
            if (event.key.toLowerCase() === konamiCode[konamiIndex].toLowerCase()) {
                konamiIndex++;
                if (konamiIndex === konamiCode.length) {
                    showKonamiModal();
                    konamiIndex = 0; 
                }
            } else {
                konamiIndex = 0;
            }
        });

        const konamiModal = document.getElementById('konami-modal');
        const konamiModalContent = document.getElementById('konami-modal-content');
        const closeBtn = document.getElementById('konami-close-btn');

        function showKonamiModal() {
            konamiAudio.play(); // Reproduce el sonido
            konamiModal.classList.remove('hidden');
            setTimeout(() => {
                konamiModal.classList.remove('opacity-0');
                konamiModalContent.classList.remove('scale-95');
            }, 10);
        }

        function hideKonamiModal() {
            konamiModal.classList.add('opacity-0');
            konamiModalContent.classList.add('scale-95');
            setTimeout(() => {
                konamiModal.classList.add('hidden');
            }, 300);
        }

        closeBtn.addEventListener('click', hideKonamiModal);
        konamiModal.addEventListener('click', (event) => {
            if (event.target === konamiModal) {
                hideKonamiModal();
            }
        });
        // ===== FIN: LÓGICA DEL CÓDIGO KONAMI =====
    </script>
</body>
</html>
