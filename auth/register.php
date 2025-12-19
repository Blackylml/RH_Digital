<?php
require_once __DIR__ . '/../config/init.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Sistema RH</title>
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/tailwind.css">
    <script src="../assets/js/feather.min.js"></script>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-md mx-auto bg-white rounded-lg shadow-lg p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-rh-red mb-2">Registro</h1>
            <p class="text-gray-600">Sistema de Recursos Humanos</p>
        </div>

        <?php if (isset($_GET['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php 
                switch($_GET['error']) {
                    case 'employee_not_found':
                        echo 'Número de ficha no encontrado';
                        break;
                    case 'username_taken':
                        echo 'El nombre de usuario ya está en uso';
                        break;
                    case 'passwords_dont_match':
                        echo 'Las contraseñas no coinciden';
                        break;
                    case 'email_taken':
                        echo 'El email ya está registrado';
                        break;
                    default:
                        echo 'Error en el registro';
                }
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                Usuario registrado exitosamente. <a href="../index.php" class="underline">Iniciar sesión</a>
            </div>
        <?php endif; ?>

        <form action="process_register.php" method="POST" class="space-y-6">
            <?php echo csrf_field(); ?>
            <div>
                <label for="num_ficha" class="block text-sm font-medium text-gray-700 mb-2">Número de Ficha</label>
                <input type="text" id="num_ficha" name="num_ficha" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-rh-red focus:border-transparent"
                       onblur="loadEmployeeData()">
            </div>

            <div>
                <label for="nombre" class="block text-sm font-medium text-gray-700 mb-2">Nombre Completo</label>
                <input type="text" id="nombre" name="nombre" readonly 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
            </div>

            <div>
                <label for="puesto" class="block text-sm font-medium text-gray-700 mb-2">Puesto</label>
                <input type="text" id="puesto" name="puesto" readonly 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100">
            </div>

            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2">Nombre de Usuario</label>
                <input type="text" id="username" name="username" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-rh-red focus:border-transparent">
                <div id="username_suggestions" class="mt-2 text-sm text-gray-600"></div>
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                <input type="email" id="email" name="email" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-rh-red focus:border-transparent">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2">Contraseña</label>
                <input type="password" id="password" name="password" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-rh-red focus:border-transparent">
            </div>

            <div>
                <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirmar Contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-rh-red focus:border-transparent">
            </div>

            <button type="submit" 
                    class="w-full bg-rh-red hover:bg-rh-red-dark text-white font-medium py-2 px-4 rounded-md transition duration-200">
                Registrarse
            </button>
        </form>

        <div class="mt-6 text-center">
            <a href="../index.php" class="text-rh-red hover:text-rh-red-dark text-sm">
                ¿Ya tienes cuenta? Inicia sesión
            </a>
        </div>
    </div>

    <script>
    function loadEmployeeData() {
        const numFicha = document.getElementById('num_ficha').value;
        if (numFicha) {
            fetch('get_employee.php?num_ficha=' + encodeURIComponent(numFicha))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('nombre').value = data.nombre;
                        document.getElementById('puesto').value = data.puesto;
                        generateUsernameSuggestions(data.nombre);
                    } else {
                        document.getElementById('nombre').value = '';
                        document.getElementById('puesto').value = '';
                        document.getElementById('username_suggestions').innerHTML = '';
                    }
                });
        }
    }

    function generateUsernameSuggestions(fullName) {
        const names = fullName.toLowerCase().split(' ');
        const suggestions = [];
        
        if (names.length >= 2) {
            suggestions.push(names[0] + names[1]);
            suggestions.push(names[0] + '.' + names[1]);
            suggestions.push(names[0].charAt(0) + names[1]);
            suggestions.push(names[0] + names[1].charAt(0));
        }
        
        if (suggestions.length > 0) {
            document.getElementById('username_suggestions').innerHTML = 
                'Sugerencias: ' + suggestions.join(', ');
        }
    }
    </script>
</body>
</html>