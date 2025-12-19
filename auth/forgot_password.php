<?php
require_once __DIR__ . '/../config/init.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - Sistema RH</title>
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <script src="../assets/js/feather.min.js"></script>
</head>
<body class="bg-gradient-to-br from-gray-50 via-gray-100 to-gray-200 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-2xl shadow-2xl p-8 animate-fadeInUp">
            <div class="text-center mb-8">
                <div class="bg-gradient-to-r from-rh-red to-rh-red-dark w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg">
                    <i data-feather="lock" class="w-8 h-8 text-white"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Recuperar Contraseña</h1>
                <p class="text-gray-600">Ingresa tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña</p>
            </div>

            <?php if (isset($_GET['error'])): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 flex items-start animate-fadeInUp">
                    <i data-feather="alert-circle" class="w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <?php
                        switch($_GET['error']) {
                            case 'user_not_found':
                                echo 'No se encontró ninguna cuenta con ese correo electrónico';
                                break;
                            case 'email_failed':
                                echo 'Error al enviar el correo. Por favor, intenta de nuevo';
                                break;
                            default:
                                echo 'Ocurrió un error. Por favor, intenta de nuevo';
                        }
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6 flex items-start animate-fadeInUp">
                    <i data-feather="check-circle" class="w-5 h-5 mr-3 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <strong class="block mb-1">¡Correo enviado!</strong>
                        Revisa tu bandeja de entrada. Te hemos enviado un enlace para restablecer tu contraseña.
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="process_forgot_password.php" class="space-y-6">
                <?php echo csrf_field(); ?>

                <div>
                    <label for="email" class="block text-sm font-semibold text-gray-700 mb-2 flex items-center">
                        <i data-feather="mail" class="w-4 h-4 mr-2 text-rh-red"></i>
                        Correo Electrónico
                    </label>
                    <input type="email"
                           id="email"
                           name="email"
                           required
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:outline-none focus:border-rh-red focus:ring-4 focus:ring-rh-light transition-all"
                           placeholder="tu-correo@ejemplo.com">
                </div>

                <div>
                    <button type="submit"
                            class="w-full bg-gradient-to-r from-rh-red via-rh-red-dark to-rh-red text-white font-bold py-4 px-6 rounded-2xl shadow-lg hover:shadow-2xl transform hover:-translate-y-1 hover:scale-[1.02] transition-all duration-300 ease-in-out flex items-center justify-center group">
                        <i data-feather="send" class="w-5 h-5 mr-2 group-hover:translate-x-1 transition-transform duration-300"></i>
                        <span>Enviar Enlace de Recuperación</span>
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center space-y-3">
                <a href="../index.php"
                   class="inline-flex items-center text-sm text-gray-600 hover:text-rh-red transition-colors duration-200 group">
                    <i data-feather="arrow-left" class="w-4 h-4 mr-2 group-hover:-translate-x-1 transition-transform duration-200"></i>
                    Volver al inicio de sesión
                </a>
            </div>
        </div>

        <div class="mt-6 text-center text-sm text-gray-600 bg-white/50 backdrop-blur-sm rounded-xl p-4">
            <div class="flex items-center justify-center">
                <i data-feather="info" class="w-4 h-4 mr-2 text-gray-400"></i>
                <p>¿Necesitas ayuda? Contacta al administrador del sistema</p>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>