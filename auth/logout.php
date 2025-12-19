<?php
require_once __DIR__ . '/../config/init.php';
require_once __DIR__ . '/../config/paths.php';

// Destruir sesión de forma segura
SecurityManager::destroySession();

// Variables para la página
$page_title = "Sesión Cerrada - Sistema RH";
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
        .logout-bg {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
        }
        .check-animation {
            animation: checkmark 0.6s ease-in-out;
        }
        @keyframes checkmark {
            from { transform: scale(0); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    </style>
    
    <meta http-equiv="refresh" content="5;url=<?php echo rhUrl('index.php'); ?>">
</head>
<body class="logout-bg min-h-screen flex items-center justify-center p-4">
    
    <div class="w-full max-w-md text-center">
        <!-- Ícono de éxito -->
        <div class="inline-block bg-white/20 backdrop-blur-sm p-8 rounded-full mb-6 check-animation">
            <i data-feather="check-circle" class="w-16 h-16 text-white"></i>
        </div>
        
        <!-- Mensaje principal -->
        <h1 class="text-3xl font-bold text-white mb-4">Sesión Cerrada</h1>
        <p class="text-white/90 text-lg mb-8">Tu sesión ha sido cerrada de forma segura</p>
        
        <!-- Información de seguridad -->
        <div class="bg-white/10 backdrop-blur-sm rounded-2xl p-6 mb-8">
            <div class="space-y-3 text-white/80 text-sm">
                <div class="flex items-center justify-center space-x-2">
                    <i data-feather="shield-check" class="w-4 h-4"></i>
                    <span>Sesión destruida completamente</span>
                </div>
                <div class="flex items-center justify-center space-x-2">
                    <i data-feather="trash-2" class="w-4 h-4"></i>
                    <span>Cookies eliminadas</span>
                </div>
                <div class="flex items-center justify-center space-x-2">
                    <i data-feather="lock" class="w-4 h-4"></i>
                    <span>Datos temporales limpiados</span>
                </div>
            </div>
        </div>
        
        <!-- Contador de redirección -->
        <div class="bg-white rounded-2xl shadow-2xl p-6 mb-6">
            <p class="text-gray-600 mb-4">Serás redirigido al login en:</p>
            <div class="text-4xl font-bold text-rh-red" id="countdown">5</div>
            <p class="text-sm text-gray-500 mt-2">segundos</p>
        </div>
        
        <!-- Botones de acción -->
        <div class="space-y-3">
            <a href="<?php echo rhUrl('index.php'); ?>" 
               class="w-full bg-white hover:bg-gray-50 text-rh-red font-bold py-4 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:-translate-y-1 transition-all duration-300 inline-block">
                <i data-feather="log-in" class="w-5 h-5 inline mr-2"></i>
                Iniciar Sesión Nuevamente
            </a>
            
            <a href="<?php echo rhUrl('index.php'); ?>" 
               class="w-full bg-white/20 backdrop-blur-sm hover:bg-white/30 text-white font-semibold py-3 px-6 rounded-xl transition-all duration-300 inline-block">
                <i data-feather="home" class="w-5 h-5 inline mr-2"></i>
                Página Principal
            </a>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-white/60 text-sm">
            <p>🔒 Logout seguro completado</p>
            <p class="mt-1">Sistema RH - <?php echo date('Y'); ?></p>
        </div>
    </div>
    
    <script>
        feather.replace();
        
        // Contador regresivo
        let countdown = 5;
        const countdownElement = document.getElementById('countdown');
        
        const timer = setInterval(function() {
            countdown--;
            countdownElement.textContent = countdown;
            
            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = '<?php echo rhUrl('index.php'); ?>';
            }
        }, 1000);
        
        // Limpiar localStorage y sessionStorage por seguridad adicional
        try {
            localStorage.clear();
            sessionStorage.clear();
        } catch (e) {
            // Ignorar errores si no hay soporte
        }
    </script>
</body>
</html>